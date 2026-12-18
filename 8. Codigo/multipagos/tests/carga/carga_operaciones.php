<?php
/**
 * Carga de OPERACIONES (Sprint 2) con sesiones reales (DEV/UAT).
 *
 *   php tests/carga/carga_operaciones.php [--sesiones=20] [--operaciones=600] [--url=...]
 *
 * Cada sesión hace lo que hace una caja: abre el formulario (GET, toma sus
 * tokens), registra (POST) y repite: transacciones financieras, otros servicios
 * y ventas de artículos sobre los mismos 3 productos (contención real por el
 * stock). Al final verifica en la base que cada registro confirmado existe, que
 * el stock de los artículos cuadra con lo vendido y que no hubo errores.
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require dirname(__DIR__) . '/lib/Cliente.php';

$o = getopt('', ['sesiones:', 'operaciones:', 'url:']);
$N = isset($o['sesiones']) ? (int) $o['sesiones'] : 20;
$TOTAL = isset($o['operaciones']) ? (int) $o['operaciones'] : 600;
$BASE = isset($o['url']) ? $o['url'] : 'http://localhost/harol_soft/8.%20Codigo/multipagos';

exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(dirname(__DIR__) . '/qa_usuarios.php'));
$Q = json_decode(file_get_contents(APP_ROOT . '/storage/qa_credenciales.json'), true);

// Artículos de carga (categoría QAP) con stock suficiente para no agotarse
$cat = (int) Db::val("SELECT id FROM categorias WHERE codigo = 'QAP'");
if (!$cat) {
    $cat = Db::insert("INSERT INTO categorias (codigo, nombre, descripcion) VALUES ('QAP', 'Pruebas QA', 'Productos de las pruebas automáticas (no vender)')");
}
$idAdmin = (int) Db::val("SELECT id FROM usuarios WHERE usuario = 'qa_admin'");
$prods = [];
for ($i = 1; $i <= 3; $i++) {
    $prods[] = Db::tx(function () use ($cat, $i, $idAdmin) {
        $sku = Catalogo::siguienteSku($cat);
        return Db::insert('INSERT INTO productos (sku, nombre, categoria_id, costo, precio, stock_inicial, stock_actual, stock_minimo, creado_por)
            VALUES (?, ?, ?, 2000, 5000, 100000, 100000, 1, ?)', [$sku, 'Carga ' . $sku . ' ' . date('His'), $cat, $idAdmin]);
    });
}
$servicio = (int) Db::val("SELECT id FROM servicios WHERE tipo = 'Papelería' AND estado = 1 AND precio_unitario > 0 ORDER BY id LIMIT 1");
$tipos = array_column(Db::all("SELECT id FROM tipos_transaccion WHERE estado = 1 AND regla <> 'manual'"), 'id');
// Plataformas sin palabra clave: admiten cualquier tipo (las demás solo los tipos con su palabra)
$plats = array_column(Db::all("SELECT id FROM plataformas WHERE estado = 1 AND palabra_clave = ''"), 'id');
$antes = Db::one('SELECT (SELECT COUNT(*) FROM transacciones) t, (SELECT COUNT(*) FROM ventas_servicios) o, (SELECT COUNT(*) FROM ventas) v');

// Sesiones: cajeros y administradores
$sesiones = [];
for ($i = 0; $i < $N; $i++) {
    $u = $i % 4 === 0 ? 'qa_admin' : 'qa_cajero';
    $c = new Cliente($BASE);
    $c->ingresar($u, $Q[$u]);
    if ($c->estado !== 200) {
        fwrite(STDERR, "No se pudo abrir la sesión $i\n");
        exit(1);
    }
    $sesiones[] = ['cookie' => 'MPCYG_APP=' . $c->cookie('MPCYG_APP'), 'fase' => 'get', 'op' => null, 'tokens' => null];
}

$operaciones = [
    'transaccion' => 'servicios/transacciones',
    'otro'        => 'servicios/otros',
    'venta'       => 'productos/ventas',
];
$datosDe = function ($op) use ($tipos, $plats, $prods, $servicio) {
    switch ($op) {
        case 'transaccion': return ['tipo_id' => $tipos[array_rand($tipos)], 'plataforma_id' => $plats[array_rand($plats)], 'valor' => (string) random_int(1000, 1000000)];
        case 'otro':        return ['servicio_id' => (string) $servicio, 'cantidad' => (string) random_int(1, 20)];
        default:            return ['producto_id' => (string) $prods[array_rand($prods)], 'cantidad' => (string) random_int(1, 3)];
    }
};

$mh = curl_multi_init();
$activos = [];
$lat = ['get' => [], 'transaccion' => [], 'otro' => [], 'venta' => []];
$ok = ['transaccion' => 0, 'otro' => 0, 'venta' => 0];
$vendidas = 0;
$errores = [];
$registros = 0;
$lanzar = function ($idx) use (&$sesiones, $BASE, $operaciones, $datosDe, &$registros, $TOTAL) {
    $s = &$sesiones[$idx];
    if ($s['fase'] === 'get') {
        $s['op'] = array_rand($operaciones);
        $ch = curl_init($BASE . '/index.php?r=' . $operaciones[$s['op']]);
        curl_setopt_array($ch, [CURLOPT_HTTPHEADER => ['Cookie: ' . $s['cookie']]]);
    } else {
        $registros++;
        $s['datos'] = $datosDe($s['op']) + ['confirmar_duplicado' => '1'];
        $ch = curl_init($BASE . '/index.php?r=' . $operaciones[$s['op']]);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($s['tokens'] + $s['datos']),
            CURLOPT_HTTPHEADER => ['Cookie: ' . $s['cookie'], 'X-Modal: 1']]);
    }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_USERAGENT => 'PruebasIntegracion/1.0', CURLOPT_TIMEOUT => 30, CURLOPT_FOLLOWLOCATION => false]);
    return [$ch, $idx, microtime(true)];
};

$t0 = microtime(true);
foreach (array_keys($sesiones) as $i) {
    $r = $lanzar($i);
    curl_multi_add_handle($mh, $r[0]);
    $activos[(int) $r[0]] = $r;
}
do {
    curl_multi_exec($mh, $corriendo);
    while ($info = curl_multi_info_read($mh)) {
        $ch = $info['handle'];
        list(, $idx, $inicio) = $activos[(int) $ch];
        $ms = (microtime(true) - $inicio) * 1000;
        $codigo = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $cuerpo = curl_multi_getcontent($ch);
        $s = &$sesiones[$idx];
        if ($s['fase'] === 'get') {
            $lat['get'][] = $ms;
            $pos = strpos($cuerpo, 'data-operacion');
            if ($codigo === 200 && $pos !== false && preg_match('/name="_csrf" value="([a-f0-9]+)".*?name="_nonce" value="([a-f0-9]+)"/s', substr($cuerpo, $pos), $m)) {
                $s['tokens'] = ['_csrf' => $m[1], '_nonce' => $m[2]];
                $s['fase'] = 'post';
            } else {
                $errores[] = "GET {$s['op']}: $codigo";
            }
        } else {
            $lat[$s['op']][] = $ms;
            $j = json_decode($cuerpo, true);
            if ($codigo === 200 && is_array($j) && !empty($j['ok'])) {
                $ok[$s['op']]++;
                if ($s['op'] === 'venta') {
                    $vendidas += (int) $s['datos']['cantidad'];
                }
            } else {
                $errores[] = "POST {$s['op']}: $codigo " . mb_substr(strip_tags((string) $cuerpo), 0, 80);
            }
            $s['fase'] = 'get';
        }
        unset($s);
        curl_multi_remove_handle($mh, $ch);
        unset($activos[(int) $ch]);
        curl_close($ch);
        if ($registros < $TOTAL || $sesiones[$idx]['fase'] === 'post') {
            $r = $lanzar($idx);
            curl_multi_add_handle($mh, $r[0]);
            $activos[(int) $r[0]] = $r;
        }
    }
    if ($corriendo) {
        curl_multi_select($mh, 0.05);
    }
} while ($corriendo || $activos);
$dur = microtime(true) - $t0;

// Verificación en la base de datos
$despues = Db::one('SELECT (SELECT COUNT(*) FROM transacciones) t, (SELECT COUNT(*) FROM ventas_servicios) o, (SELECT COUNT(*) FROM ventas) v');
$stockFinal = (int) Db::val('SELECT SUM(stock_actual) FROM productos WHERE id IN (' . implode(',', $prods) . ')');
$vendidasBd = (int) Db::val('SELECT COALESCE(SUM(cantidad), 0) FROM ventas WHERE producto_id IN (' . implode(',', $prods) . ')');
$sinSalida = (int) Db::val('SELECT COUNT(*) FROM ventas v LEFT JOIN movimientos m ON m.venta_id = v.id WHERE m.id IS NULL AND v.producto_id IN (' . implode(',', $prods) . ')');

$p = function (array $v, $q) { sort($v); return $v ? $v[(int) min(count($v) - 1, floor(count($v) * $q))] : 0; };
$todas = array_merge($lat['transaccion'], $lat['otro'], $lat['venta']);
printf("\nCARGA DE OPERACIONES · %d sesiones registrando a la vez · %d registros (%d formularios abiertos)\n", $N, count($todas), count($lat['get']));
printf("Duración: %.1f s · Rendimiento: %.1f registros/s\n", $dur, count($todas) / $dur);
printf("%-26s %6s %8s %8s %8s\n", 'Operación', 'n', 'p50 ms', 'p95 ms', 'máx ms');
foreach ($lat as $k => $v) {
    printf("%-26s %6d %8.0f %8.0f %8.0f\n", $k === 'get' ? 'abrir formulario (GET)' : 'registrar ' . $k, count($v), $p($v, .5), $p($v, .95), $v ? max($v) : 0);
}
printf("Confirmados → transacciones: %d · otros servicios: %d · ventas: %d (%d unidades)\n", $ok['transaccion'], $ok['otro'], $ok['venta'], $vendidas);
printf("En base de datos → transacciones: +%d · otros servicios: +%d · ventas: +%d (%d unidades) · ventas sin salida de inventario: %d\n",
    $despues['t'] - $antes['t'], $despues['o'] - $antes['o'], $despues['v'] - $antes['v'], $vendidasBd, $sinSalida);
printf("Stock de los 3 artículos: inicial 300.000 − vendidas %d = %d (en base: %d)\n", $vendidas, 300000 - $vendidas, $stockFinal);
printf("Errores: %d\n", count($errores));
if ($errores) {
    echo "Primeros errores:\n  " . implode("\n  ", array_slice(array_unique($errores), 0, 10)) . "\n";
}
$cumple = !$errores && $despues['t'] - $antes['t'] === $ok['transaccion'] && $despues['o'] - $antes['o'] === $ok['otro']
    && $despues['v'] - $antes['v'] === $ok['venta'] && $vendidasBd === $vendidas && $stockFinal === 300000 - $vendidas && $sinSalida === 0
    && $p($todas, .95) < 3000;
echo "\n" . ($cumple ? 'CUMPLE' : 'NO CUMPLE') . ": 0 errores, cada registro confirmado está en la base, el stock cuadra con lo vendido y p95 < 3 s\n";
exit($cumple ? 0 : 1);
