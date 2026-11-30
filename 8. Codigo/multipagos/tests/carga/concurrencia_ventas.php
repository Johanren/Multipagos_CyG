<?php
/**
 * Concurrencia real del inventario (RN-INV-01, RN-INV-02): varios procesos
 * venden el MISMO artículo al mismo tiempo mientras otros registran entradas.
 * Verifica que el stock nunca quede negativo, que no se venda más de lo que
 * había y que el kárdex cuadre registro a registro.
 *
 *   php tests/carga/concurrencia_ventas.php [--vendedores=16] [--intentos=10] [--stock=50] [--entradas=4]
 * Usa la base de pruebas multipagos_cyg_test (la crea tests/unitarias.php).
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__, 2) . '/app/bootstrap.php';
$GLOBALS['APP_CONFIG']['db']['nombre'] = 'multipagos_cyg_test';

$o = getopt('', ['vendedores:', 'intentos:', 'stock:', 'entradas:', 'trabajador:', 'producto:', 'usuario:', 'modo:']);
if (isset($o['trabajador'])) {
    $ok = 0;
    $rechazos = 0;
    $errores = 0;
    for ($i = 0; $i < (int) $o['intentos']; $i++) {
        for ($intento = 0; $intento < 5; $intento++) {
            try {
                if ($o['modo'] === 'venta') {
                    Inventario::vender((int) $o['producto'], 1, (int) $o['usuario']);
                } else {
                    Db::tx(function () use ($o) {
                        Inventario::mover(['tipo' => 'recepcion', 'producto_id' => (int) $o['producto'], 'cantidad' => 1, 'usuario_id' => (int) $o['usuario']]);
                    });
                }
                $ok++;
                break;
            } catch (InventarioError $ex) {
                $rechazos++;   // sin existencias: comportamiento esperado
                break;
            } catch (PDOException $ex) {
                if (!in_array($ex->errorInfo[1], [1205, 1213], true)) {   // espera o interbloqueo: se reintenta
                    $errores++;
                    fwrite(STDERR, $ex->getMessage() . "\n");
                    break;
                }
            }
        }
    }
    echo json_encode(['ok' => $ok, 'rechazos' => $rechazos, 'errores' => $errores]);
    exit($errores ? 1 : 0);
}

$V = isset($o['vendedores']) ? (int) $o['vendedores'] : 16;
$K = isset($o['intentos']) ? (int) $o['intentos'] : 10;
$STOCK = isset($o['stock']) ? (int) $o['stock'] : 50;
$E = isset($o['entradas']) ? (int) $o['entradas'] : 4;
$KE = 5;

$cat = (int) Db::val("SELECT id FROM categorias WHERE codigo = 'LLA'");
$usuario = (int) Db::val("SELECT id FROM usuarios WHERE usuario = 'concurrencia_caja'");
if (!$usuario) {
    $usuario = Db::insert("INSERT INTO usuarios (usuario, nombre, password_hash, rol_id, debe_cambiar_clave) VALUES ('concurrencia_caja', 'Caja concurrente', 'x', 2, 0)");
}
$sku = 'CCV-' . date('His');
$prod = Db::insert('INSERT INTO productos (sku, nombre, categoria_id, costo, precio, stock_inicial, stock_actual, stock_minimo) VALUES (?, ?, ?, 3000, 6000, ?, ?, 5)',
    [$sku, 'Artículo concurrente ' . $sku, $cat, $STOCK, $STOCK]);

$procs = [];
$t = microtime(true);
$lanzar = function ($modo, $n, $k) use (&$procs, $prod, $usuario) {
    for ($w = 1; $w <= $n; $w++) {
        $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . " --trabajador=$w --modo=$modo --intentos=$k --producto=$prod --usuario=$usuario";
        $p = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, null, ['bypass_shell' => true]);
        $procs[] = [$modo, $p, $pipes];
    }
};
$lanzar('venta', $V, $K);
$lanzar('entrada', $E, $KE);
$res = ['venta' => ['ok' => 0, 'rechazos' => 0, 'errores' => 0], 'entrada' => ['ok' => 0, 'rechazos' => 0, 'errores' => 0]];
$fallos = 0;
foreach ($procs as $x) {
    list($modo, $p, $pipes) = $x;
    $salida = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    $fallos += proc_close($p) !== 0 ? 1 : 0;
    $j = json_decode($salida, true);
    if (!$j) { $fallos++; fwrite(STDERR, $err); continue; }
    foreach ($j as $k => $v) { $res[$modo][$k] += $v; }
}
$dur = microtime(true) - $t;

$final = (int) Db::val('SELECT stock_actual FROM productos WHERE id = ?', [$prod]);
$ventas = (int) Db::val('SELECT COUNT(*) FROM ventas WHERE producto_id = ?', [$prod]);
$movVenta = (int) Db::val("SELECT COUNT(*) FROM movimientos WHERE producto_id = ? AND tipo = 'venta' AND venta_id IS NOT NULL", [$prod]);
$movEntrada = (int) Db::val("SELECT COUNT(*) FROM movimientos WHERE producto_id = ? AND tipo = 'recepcion'", [$prod]);
$minimo = (int) Db::val('SELECT MIN(stock_nuevo) FROM movimientos WHERE producto_id = ?', [$prod]);
$saldo = $STOCK;
$cadena = true;
foreach (Db::all('SELECT stock_anterior, stock_nuevo, sentido, cantidad FROM movimientos WHERE producto_id = ? ORDER BY id', [$prod]) as $m) {
    if ((int) $m['stock_anterior'] !== $saldo || (int) $m['stock_nuevo'] !== $saldo + (int) $m['sentido'] * (int) $m['cantidad']) {
        $cadena = false;
    }
    $saldo = (int) $m['stock_nuevo'];
}

printf("\nCONCURRENCIA DE INVENTARIO · %d cajas vendiendo el mismo artículo (%d intentos c/u) + %d procesos registrando entradas (%d c/u) · %.1f s\n",
    $V, $K, $E, $KE, $dur);
printf("Stock inicial: %d · intentos de venta: %d · ventas confirmadas: %d · rechazadas por falta de stock: %d\n",
    $STOCK, $V * $K, $res['venta']['ok'], $res['venta']['rechazos']);
printf("Entradas confirmadas: %d de %d · stock final: %d (esperado %d) · stock mínimo alcanzado: %d\n",
    $res['entrada']['ok'], $E * $KE, $final, $STOCK + $res['entrada']['ok'] - $res['venta']['ok'], $minimo);
printf("Ventas en base: %d · salidas de venta: %d · entradas en base: %d · kárdex encadenado: %s · errores técnicos: %d\n",
    $ventas, $movVenta, $movEntrada, $cadena ? 'sí' : 'NO', $res['venta']['errores'] + $res['entrada']['errores'] + $fallos);

$ok = !$fallos && $res['venta']['errores'] === 0 && $res['entrada']['errores'] === 0
    && $final === $STOCK + $res['entrada']['ok'] - $res['venta']['ok']
    && $final >= 0 && $minimo >= 0
    && $ventas === $res['venta']['ok'] && $movVenta === $ventas && $movEntrada === $res['entrada']['ok']
    && $res['venta']['ok'] + $res['venta']['rechazos'] === $V * $K
    && $res['venta']['ok'] <= $STOCK + $res['entrada']['ok']
    && $cadena && $saldo === $final;
echo ($ok ? 'CUMPLE' : 'NO CUMPLE') . ": nunca hay stock negativo, no se vende más de lo disponible, cada venta tiene su salida y el kárdex cuadra\n";
exit($ok ? 0 : 1);
