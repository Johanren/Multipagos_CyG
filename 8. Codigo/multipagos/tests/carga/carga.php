<?php
/**
 * Prueba de carga concurrente con sesiones reales (DEV/UAT).
 *
 *   php tests/carga/carga.php [--usuarios=30] [--solicitudes=1500] [--url=...]
 *
 * Abre N sesiones autenticadas independientes (como N cajeros/administradores
 * trabajando a la vez) y lanza solicitudes simultáneas a las pantallas del
 * Sprints 1, 2 y 3 (historiales y reportes de un año con volumen, PYG, arqueos y Excel). Reporta rendimiento,
 * latencias p50/p95/p99 y errores.
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require dirname(__DIR__) . '/lib/Cliente.php';

$o = getopt('', ['usuarios:', 'solicitudes:', 'url:']);
$N = isset($o['usuarios']) ? (int) $o['usuarios'] : 30;
$TOTAL = isset($o['solicitudes']) ? (int) $o['solicitudes'] : 1500;
$BASE = isset($o['url']) ? $o['url'] : 'http://localhost/harol_soft/8.%20Codigo/multipagos/dev';

exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(dirname(__DIR__) . '/qa_usuarios.php'));
$Q = json_decode(file_get_contents(APP_ROOT . '/storage/qa_credenciales.json'), true);

// 1) Sesiones independientes (mezcla de roles)
$roles = ['qa_admin', 'qa_cajero', 'qa_auditor'];
$sesiones = [];
$tLogin = microtime(true);
for ($i = 0; $i < $N; $i++) {
    $u = $roles[$i % 3];
    $c = new Cliente($BASE);
    $c->ingresar($u, $Q[$u]);
    if ($c->estado !== 200 || strpos($c->cuerpo, 'Panel principal') === false) {
        fwrite(STDERR, "No se pudo abrir la sesión $i ($u)\n");
        exit(1);
    }
    $sesiones[] = ['rol' => $u, 'cookie' => 'MPCYG_APP=' . $c->cookie('MPCYG_APP')];
}
$tLogin = microtime(true) - $tLogin;

// Categoría con más productos (la de volumen) y un producto existente: los ids se buscan, no se suponen.
$catVolumen = (int) Db::val('SELECT categoria_id FROM productos GROUP BY categoria_id ORDER BY COUNT(*) DESC LIMIT 1');
$prodId = (int) Db::val('SELECT MIN(id) FROM productos');

$haceUnAno = date('Y-m-d', strtotime('-365 days'));
// 2) Mezcla de pantallas según el rol
$pantallas = [
    'qa_admin'   => ['index.php?r=inicio', 'index.php?r=parametrizacion/productos', 'index.php?r=parametrizacion/productos&nombre=llavero',
                     'index.php?r=parametrizacion/servicios', 'index.php?r=parametrizacion/categorias', 'index.php?r=seguridad/bitacora',
                     'index.php?r=seguridad/usuarios', 'index.php?r=parametrizacion/productos&a=ver&id=' . $prodId, 'index.php?r=parametrizacion/productos&a=datos&bloque=7',
                     'index.php?r=parametrizacion/productos&a=datos&bloque=0&q=gorra', 'index.php?r=parametrizacion/categorias&a=ver&id=' . $catVolumen],
    'qa_cajero'  => ['index.php?r=inicio', 'index.php?r=parametrizacion/productos', 'index.php?r=parametrizacion/productos&reponer=1',
                     'index.php?r=parametrizacion/servicios&tipo=Papeler%C3%ADa', 'index.php?r=parametrizacion/productos&a=datos&bloque=3',
                     // Sprint 2: pantallas de operación diaria
                     'index.php?r=servicios/transacciones', 'index.php?r=servicios/otros', 'index.php?r=productos/ventas',
                     'index.php?r=inventario/existencias', 'index.php?r=inventario/entradas'],
    'qa_auditor' => ['index.php?r=inicio', 'index.php?r=seguridad/bitacora', 'index.php?r=seguridad/bitacora&accion=login',
                     'index.php?r=parametrizacion/productos',
                     // Sprint 2: historiales de un año completo (consultas pesadas con volumen)
                     'index.php?r=servicios/transacciones&a=historial&desde=' . $haceUnAno, 'index.php?r=productos/ventas&a=historial&desde=' . $haceUnAno,
                     'index.php?r=servicios/otros&a=historial&desde=' . $haceUnAno, 'index.php?r=inventario/movimientos&desde=' . $haceUnAno,
                     'index.php?r=servicios/transacciones&a=datos&bloque=40&desde=' . $haceUnAno, 'index.php?r=inventario/existencias&a=datos&bloque=5',
                     // Sprint 3: reportes de un año, valorizado, PYG y arqueos
                     'index.php?r=reportes/ventas&rep=servicios&desde=' . $haceUnAno, 'index.php?r=reportes/ventas&rep=articulos&desde=' . $haceUnAno,
                     'index.php?r=reportes/utilidad&rep=utilidad_neta', 'index.php?r=reportes/utilidad&rep=utilidad_bruta&desde=' . $haceUnAno,
                     'index.php?r=reportes/rotacion&rep=top_servicios&desde=' . $haceUnAno, 'index.php?r=reportes/rotacion&rep=top_productos&desde=' . $haceUnAno,
                     'index.php?r=reportes/inventario&rep=valorizado&corte=' . date('Y-m-d', strtotime('-90 days')), 'index.php?r=reportes/inventario&rep=reponer',
                     'index.php?r=reportes/movimientos&rep=movimientos&agrupar=semana&desde=' . $haceUnAno, 'index.php?r=pyg/consolidado',
                     'index.php?r=arqueo/historico&desde=' . $haceUnAno, 'index.php?r=reportes/utilidad&rep=utilidad_neta&exportar=xlsx'],
];

$mh = curl_multi_init();
$activos = [];
$lat = [];
$porRuta = [];
$errores = [];
$enviadas = 0;
$hechas = 0;
$nuevo = function ($idx) use ($BASE, $sesiones, $pantallas, &$enviadas) {
    $s = $sesiones[$idx];
    $lista = $pantallas[$s['rol']];
    $ruta = $lista[array_rand($lista)];
    $ch = curl_init($BASE . '/' . $ruta);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['Cookie: ' . $s['cookie']],
        CURLOPT_USERAGENT => 'PruebasIntegracion/1.0', CURLOPT_TIMEOUT => 30, CURLOPT_FOLLOWLOCATION => false]);
    $enviadas++;
    return [$ch, $idx, preg_replace('/&(nombre|p|id|tipo|accion|reponer|bloque|q|desde|corte|agrupar)=.*/', '', $ruta), microtime(true)];
};

$t0 = microtime(true);
for ($i = 0; $i < $N && $enviadas < $TOTAL; $i++) {
    $r = $nuevo($i);
    curl_multi_add_handle($mh, $r[0]);
    $activos[(int) $r[0]] = $r;
}
do {
    curl_multi_exec($mh, $corriendo);
    while ($info = curl_multi_info_read($mh)) {
        $ch = $info['handle'];
        list(, $idx, $ruta, $inicio) = $activos[(int) $ch];
        $ms = (microtime(true) - $inicio) * 1000;
        $codigo = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $cuerpo = curl_multi_getcontent($ch);
        $lat[] = $ms;
        $porRuta[$ruta][] = $ms;
        if ($codigo !== 200 || strpos($cuerpo, 'Algo salió mal') !== false || strpos($cuerpo, 'SQLSTATE') !== false) {
            $errores[] = "$codigo $ruta";
        }
        $hechas++;
        curl_multi_remove_handle($mh, $ch);
        unset($activos[(int) $ch]);
        curl_close($ch);
        if ($enviadas < $TOTAL) {
            $r = $nuevo($idx); // la misma sesión sigue trabajando
            curl_multi_add_handle($mh, $r[0]);
            $activos[(int) $r[0]] = $r;
        }
    }
    if ($corriendo) {
        curl_multi_select($mh, 0.05);
    }
} while ($corriendo || $activos);
$dur = microtime(true) - $t0;

$p = function (array $v, $q) { sort($v); return $v ? $v[(int) min(count($v) - 1, floor(count($v) * $q))] : 0; };
printf("\nPRUEBA DE CARGA · %d sesiones simultáneas · %d solicitudes\n", $N, $hechas);
printf("Apertura de %d sesiones: %.1f s (%.0f ms por ingreso, incluye Argon2id)\n", $N, $tLogin, $tLogin * 1000 / $N);
printf("Duración: %.1f s · Rendimiento: %.1f solicitudes/s\n", $dur, $hechas / $dur);
printf("Latencia total  p50 %4.0f ms · p95 %4.0f ms · p99 %4.0f ms · máx %4.0f ms\n", $p($lat, .5), $p($lat, .95), $p($lat, .99), max($lat));
printf("Errores: %d (%.2f %%)\n\n", count($errores), count($errores) * 100 / max(1, $hechas));
printf("%-48s %6s %8s %8s\n", 'Pantalla', 'n', 'p50 ms', 'p95 ms');
ksort($porRuta);
foreach ($porRuta as $r => $v) {
    printf("%-48s %6d %8.0f %8.0f\n", $r, count($v), $p($v, .5), $p($v, .95));
}
if ($errores) {
    echo "\nPrimeros errores:\n  " . implode("\n  ", array_slice(array_count_values($errores) ? array_keys(array_count_values($errores)) : [], 0, 10)) . "\n";
}
$ok = !$errores && $p($lat, .95) < 3000;
echo "\n" . ($ok ? 'CUMPLE' : 'NO CUMPLE') . " el requisito no funcional: p95 < 3 s y 0 errores\n";
exit($ok ? 0 : 1);
