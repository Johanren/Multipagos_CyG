<?php
/**
 * Siembra un volumen alto de datos para medir rendimiento (solo DEV/UAT).
 *
 *   php tests/carga/sembrar_volumen.php [--productos=5000] [--bitacora=300000] [--usuarios=300] [--operaciones=0]
 *
 * --operaciones=N  (Sprint 2) N transacciones financieras, N/4 registros de otros
 *                  servicios y N/4 ventas con su salida de inventario, repartidas en
 *                  los últimos 365 días, a nombre del usuario sintético «vol.operador».
 *
 * Equivale a varios años de operación del local. Después de medir, reinstale
 * la base con: php instalar.php --reiniciar
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__, 2) . '/app/bootstrap.php';
if (config('app.entorno') === 'prod') {
    fwrite(STDERR, "No se permite sembrar datos de volumen en producción.\n");
    exit(1);
}
$o = getopt('', ['productos:', 'bitacora:', 'usuarios:', 'operaciones:']);
$NO = isset($o['operaciones']) ? (int) $o['operaciones'] : 0;
$NP = isset($o['productos']) ? (int) $o['productos'] : 5000;
$NB = isset($o['bitacora']) ? (int) $o['bitacora'] : 300000;
$NU = isset($o['usuarios']) ? (int) $o['usuarios'] : 300;
$t = microtime(true);

Db::exec("INSERT IGNORE INTO categorias (codigo, nombre, descripcion) VALUES ('VOL', 'Volumen QA', 'Datos sintéticos de carga')");
$cat = (int) Db::val("SELECT id FROM categorias WHERE codigo = 'VOL'");
$cats = array_map('intval', array_column(Db::all('SELECT id FROM categorias'), 'id'));
$inicio = (int) Db::val("SELECT COALESCE(MAX(CAST(SUBSTRING(sku, 5) AS UNSIGNED)), 0) FROM productos WHERE sku LIKE 'VOL-%'");
$palabras = ['Llavero', 'Mug', 'Gorra', 'Vela', 'Caimán', 'Moña', 'Taza', 'Sticker', 'Pulsera', 'Botón'];
$adj = ['rojo', 'azul', 'dorado', 'clásico', 'premium', 'mini', 'grande', 'personalizado', 'navideño', 'tricolor'];

// Productos en lotes de 500
for ($i = 0; $i < $NP; $i += 500) {
    $vals = [];
    $params = [];
    for ($j = $i; $j < min($NP, $i + 500); $j++) {
        $n = $inicio + $j + 1;
        $costo = random_int(1, 40) * 500;
        $vals[] = '(?, ?, ?, ?, ?, ?, ?, ?, ?)';
        array_push($params, sprintf('VOL-%05d', $n), $palabras[$n % 10] . ' ' . $adj[($n / 10) % 10] . ' #' . $n, $cat,
            $costo, $costo * 2, $st = random_int(0, 60), $st, random_int(0, 10), random_int(0, 9) ? 1 : 0);
    }
    Db::exec('INSERT INTO productos (sku, nombre, categoria_id, costo, precio, stock_inicial, stock_actual, stock_minimo, estado) VALUES ' . implode(',', $vals), $params);
}
echo "Productos: +$NP\n";

// Usuarios
$hash = Auth::hash(Auth::claveTemporal(18)); // misma clave inutilizable para todos
for ($i = 0; $i < $NU; $i += 100) {
    $vals = [];
    $params = [];
    for ($j = $i; $j < min($NU, $i + 100); $j++) {
        $vals[] = '(?, ?, ?, ?, ?, 0)';
        array_push($params, 'vol.usuario' . $j . '.' . random_int(1000, 9999), 'Usuario de volumen ' . $j, $hash, random_int(2, 3), random_int(0, 5) ? 1 : 0);
    }
    Db::exec('INSERT INTO usuarios (usuario, nombre, password_hash, rol_id, estado, debe_cambiar_clave) VALUES ' . implode(',', $vals), $params);
}
echo "Usuarios: +$NU\n";

// Bitácora en lotes de 2.000, repartida en los últimos 180 días
$acciones = ['login', 'logout', 'crear', 'editar', 'editar', 'login_fallido', 'activar', 'desactivar', 'acceso_denegado'];
$modulos = ['seguridad', 'parametrizacion', 'parametrizacion', 'inicio'];
$ahora = time();
for ($i = 0; $i < $NB; $i += 2000) {
    $vals = [];
    $params = [];
    for ($j = $i; $j < min($NB, $i + 2000); $j++) {
        $a = $acciones[array_rand($acciones)];
        $vals[] = "('app', ?, ?, ?, ?, 'producto', ?, ?, ?, ?, 'Volumen/1.0', ?)";
        array_push($params, random_int(1, 300), 'Usuario de volumen ' . random_int(1, 300), $a, $modulos[array_rand($modulos)],
            (string) random_int(1, 5000), 'Registro sintético ' . $j,
            $a === 'editar' ? json_encode(['precio' => ['antes' => random_int(1, 50) * 1000, 'despues' => random_int(1, 50) * 1000]]) : null,
            '192.168.' . random_int(0, 3) . '.' . random_int(2, 250), date('Y-m-d H:i:s', $ahora - random_int(0, 180 * 86400)));
    }
    Db::exec('INSERT INTO bitacora (ambito, usuario_id, usuario_nombre, accion, modulo, entidad, entidad_id, descripcion, detalle, ip, user_agent, creado_en) VALUES '
        . implode(',', $vals), $params);
}
echo "Bitácora: +$NB\n";
// Operaciones del Sprint 2 (volumen histórico para medir consultas y totales)
if ($NO > 0) {
    $op = (int) Db::val("SELECT id FROM usuarios WHERE usuario = 'vol.operador'");
    if (!$op) {
        $op = Db::insert("INSERT INTO usuarios (usuario, nombre, password_hash, rol_id, estado, debe_cambiar_clave) VALUES ('vol.operador', 'Operador de volumen', ?, 2, 0, 0)", [$hash]);
    }
    $tipos = array_map('intval', array_column(Db::all('SELECT id FROM tipos_transaccion'), 'id'));
    $plats = array_map('intval', array_column(Db::all('SELECT id FROM plataformas'), 'id'));
    $servs = Db::all("SELECT id, precio_unitario FROM servicios WHERE tipo = 'Papelería' AND precio_unitario > 0");
    $prods = Db::all("SELECT id, precio, costo FROM productos WHERE sku LIKE 'VOL-%' LIMIT 2000");
    $fecha = function () use ($ahora) { return date('Y-m-d H:i:s', $ahora - random_int(86400, 365 * 86400)); };
    for ($i = 0; $i < $NO; $i += 2000) {
        $vals = [];
        $params = [];
        for ($j = $i; $j < min($NO, $i + 2000); $j++) {
            $v = random_int(1, 100) <= 70 ? random_int(10, 400) * 1000 : random_int(1, 1000) * 1000;
            $f = $fecha();
            $vals[] = '(?, ?, ?, ?, ?, ?, ?)';
            array_push($params, substr($f, 0, 10), $f, $tipos[array_rand($tipos)], $plats[array_rand($plats)], $v, Tarifa::servicio($v), $op);
        }
        Db::exec('INSERT INTO transacciones (fecha, creado_en, tipo_id, plataforma_id, valor_transaccion, valor_servicio, usuario_id) VALUES ' . implode(',', $vals), $params);
    }
    $n4 = intdiv($NO, 4);
    for ($i = 0; $i < $n4 && $servs; $i += 2000) {
        $vals = [];
        $params = [];
        for ($j = $i; $j < min($n4, $i + 2000); $j++) {
            $s = $servs[array_rand($servs)];
            $c = random_int(1, 30);
            $f = $fecha();
            $vals[] = '(?, ?, ?, ?, ?, ?, ?)';
            array_push($params, substr($f, 0, 10), $f, $s['id'], $c, $s['precio_unitario'], $c * $s['precio_unitario'], $op);
        }
        Db::exec('INSERT INTO ventas_servicios (fecha, creado_en, servicio_id, cantidad, valor_unitario, valor_total, usuario_id) VALUES ' . implode(',', $vals), $params);
    }
    // Ventas históricas con su salida (saldos sintéticos: no afectan el stock actual)
    for ($i = 0; $i < $n4 && $prods; $i += 1000) {
        $lote = [];
        for ($j = $i; $j < min($n4, $i + 1000); $j++) {
            $p = $prods[array_rand($prods)];
            $lote[] = [$p, random_int(1, 3), $fecha()];
        }
        $vals = [];
        $params = [];
        foreach ($lote as $x) {
            $vals[] = '(?, ?, ?, ?, ?, ?, ?, ?)';
            array_push($params, substr($x[2], 0, 10), $x[2], $x[0]['id'], $x[1], $x[0]['precio'], $x[0]['costo'], $x[1] * $x[0]['precio'], $op);
        }
        Db::exec('INSERT INTO ventas (fecha, creado_en, producto_id, cantidad, valor_unitario, costo_unitario, valor_total, usuario_id) VALUES ' . implode(',', $vals), $params);
        $primero = (int) Db::pdo()->lastInsertId();
        $vals = [];
        $params = [];
        foreach ($lote as $k => $x) {
            $vals[] = "(?, ?, ?, 'venta', -1, ?, 100, ?, ?, ?, ?, ?, ?)";
            array_push($params, substr($x[2], 0, 10), $x[2], $x[0]['id'], $x[1], 100 - $x[1], $x[0]['costo'], $x[0]['precio'],
                $x[1] * $x[0]['precio'], $primero + $k, $op);
        }
        Db::exec('INSERT INTO movimientos (fecha, creado_en, producto_id, tipo, sentido, cantidad, stock_anterior, stock_nuevo, costo_unitario,
            precio_unitario, total, venta_id, usuario_id) VALUES ' . implode(',', $vals), $params);
    }
    echo "Operaciones Sprint 2: +$NO transacciones, +$n4 otros servicios, +$n4 ventas con salida
";
    // Sprint 3: un arqueo diario con sus 17 conceptos y los gastos semanales del último año
    $conceptos = Arqueo::conceptos();
    for ($d = 365; $d >= 1; $d--) {
        $f = date('Y-m-d', $ahora - $d * 86400);
        $total = random_int(1, 10) <= 8 ? random_int(26000000, 26001000) : random_int(25000000, 27000000);
        $aid = Db::insert('INSERT INTO arqueos (fecha, creado_en, ventas_dia, total, meta, tolerancia, estado, diferencia, usuario_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$f, $f . ' 20:00:00', 300000, $total, Arqueo::META, Arqueo::TOLERANCIA, Arqueo::estado($total), Arqueo::diferencia($total), $op]);
        $vals = [];
        $params = [];
        $resto = $total - 300000;
        $i = 0;
        foreach ($conceptos as $cod => $etq) {
            $i++;
            $v = $cod === 'ventas_dia' ? 300000 : ($cod === 'puntored' ? $resto : 0);
            $vals[] = '(?, ?, ?, ?, ?, ?)';
            array_push($params, $aid, $i, $cod, $etq, $v, '');
        }
        Db::exec('INSERT INTO arqueo_detalle (arqueo_id, orden, codigo, concepto, valor, observacion) VALUES ' . implode(',', $vals), $params);
    }
    $vals = [];
    $params = [];
    for ($m = 11; $m >= 0; $m--) {
        $tm = strtotime(date('Y-m-01') . " -$m months");
        foreach (array_keys(Pyg::conceptos()) as $k => $con) {
            for ($sem = 1; $sem <= 4; $sem++) {
                $vals[] = '(?, ?, ?, ?, ?, ?, ?, ?)';
                array_push($params, (int) date('Y', $tm), (int) date('n', $tm), $sem, $con, random_int(5, 200) * 1000, $con === 'otros' ? 'Gasto de volumen' : '', $op, date('Y-m-d H:i:s', $tm));
            }
        }
    }
    Db::exec('INSERT INTO gastos (anio, mes, semana, concepto, valor, descripcion, usuario_id, creado_en) VALUES ' . implode(',', $vals), $params);
    echo "Operaciones Sprint 3: +365 arqueos con su detalle, +" . count($vals) . " gastos semanales
";
    Db::exec('ANALYZE TABLE transacciones, ventas_servicios, ventas, movimientos');
}
Db::exec('ANALYZE TABLE productos, usuarios, bitacora');

printf("Totales → productos: %s · usuarios: %s · bitácora: %s (%.1f s)\n",
    numero(Db::val('SELECT COUNT(*) FROM productos')), numero(Db::val('SELECT COUNT(*) FROM usuarios')),
    numero(Db::val('SELECT COUNT(*) FROM bitacora')), microtime(true) - $t);
