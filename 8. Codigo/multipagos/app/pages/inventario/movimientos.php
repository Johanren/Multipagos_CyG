<?php
/**
 * Historial de entradas y salidas (RN-INV-06) y kárdex por producto.
 */
const RUTA_MOV = 'inventario/movimientos';
$accion = get('a', 'lista');
$tipos = [];
foreach (Inventario::tipos() as $k => $t) {
    $tipos[$k] = $t[0];
}
$productoId = get_int('producto');
$producto = $productoId > 0 ? Db::one('SELECT p.*, c.nombre categoria FROM productos p JOIN categorias c ON c.id = p.categoria_id WHERE p.id = ?', [$productoId]) : null;
if ($productoId > 0 && !$producto) {
    abort(404, 'El producto solicitado no existe.');
}
// En el kárdex de un producto, por defecto se ve todo su historial.
if ($producto && get('desde') === '') {
    $desde = substr((string) Db::val('SELECT MIN(fecha) FROM movimientos WHERE producto_id = ?', [$productoId]) ?: date('Y-m-d'), 0, 10);
    list($desde, $hasta, $errF) = Operacion::rangoFechas($desde, get('hasta'));
} else {
    list($desde, $hasta, $errF) = Operacion::rangoFechas(get('desde'), get('hasta'));
}
$f = [
    'desde' => $desde, 'hasta' => $hasta,
    'tipo' => array_key_exists(get('tipo'), $tipos) ? get('tipo') : (in_array(get('tipo'), ['entradas', 'salidas'], true) ? get('tipo') : ''),
    'categoria' => implode(',', ids_csv(get('categoria'))), 'q' => mb_substr(get('q'), 0, 100), 'producto' => $producto ? (string) $productoId : '',
];
$where = ['m.fecha BETWEEN ? AND ?'];
$params = [$desde, $hasta];
if ($f['tipo'] === 'entradas') { $where[] = 'm.sentido > 0'; }
elseif ($f['tipo'] === 'salidas') { $where[] = 'm.sentido < 0'; }
elseif ($f['tipo'] !== '') { $where[] = 'm.tipo = ?'; $params[] = $f['tipo']; }
if ($producto) { $where[] = 'm.producto_id = ?'; $params[] = $productoId; }
if ($f['categoria'] !== '') { $where[] = 'm.producto_id IN (SELECT id FROM productos WHERE ' . sql_en('categoria_id', ids_csv($f['categoria']), $params) . ')'; }
if ($f['q'] !== '') { $where[] = 'm.producto_id IN (SELECT id FROM productos WHERE nombre LIKE ? OR sku LIKE ?)'; array_push($params, Db::like($f['q']), Db::like($f['q'])); }
$base = 'FROM movimientos m WHERE ' . implode(' AND ', $where);

$bloque = Bloques::consultar('m.id, m.creado_en, m.tipo, m.sentido, m.cantidad, m.stock_anterior, m.stock_nuevo, m.total, m.observacion,
        m.venta_id, m.producto_id, m.usuario_id', $base, $params,
        Orden::sql(['numero' => 'm.id', 'fecha' => 'm.creado_en', 'tipo' => 'm.tipo', 'producto' => '(SELECT p.nombre FROM productos p WHERE p.id = m.producto_id)',
            'cantidad' => 'm.cantidad', 'stock' => 'm.stock_nuevo', 'valor' => 'm.total', 'observacion' => 'm.observacion', 'registro' => '(SELECT u.nombre FROM usuarios u WHERE u.id = m.usuario_id)'],
            $producto ? 'm.id DESC' : 'm.fecha DESC, m.id DESC', 'm.id'), $accion === 'datos' ? Bloques::numero() : 0);
$prods = Operacion::mapa('productos', array_column($bloque['filas'], 'producto_id'), 'id, sku, nombre');
$usuarios = Operacion::mapa('usuarios', array_column($bloque['filas'], 'usuario_id'));
$bloque['filas'] = array_map(function ($m) use ($prods, $usuarios) {
    $m += ['sku' => $prods[(int) $m['producto_id']]['sku'], 'nombre' => $prods[(int) $m['producto_id']]['nombre'],
        'usuario' => $usuarios[(int) $m['usuario_id']]['nombre']];
    $entra = (int) $m['sentido'] > 0;
    return ['d' => [
        ['t' => 'codigo', 'v' => (string) $m['id']],
        ['t' => 'texto', 'v' => date('d/m/Y H:i', strtotime($m['creado_en']))],
        ['t' => 'chip', 'v' => Inventario::etiqueta($m['tipo']), 'c' => $entra ? 'verde' : 'rojo'],
        ['t' => 'fuerte', 'v' => $m['sku'] . ' · ' . $m['nombre']],
        ['t' => 'num', 'v' => ($entra ? '+' : '−') . numero($m['cantidad']), 'b' => 1, 'c' => $entra ? 't-verde' : 't-rojo'],
        ['t' => 'num', 'v' => numero($m['stock_anterior']) . ' → ' . numero($m['stock_nuevo'])],
        ['t' => 'num', 'v' => money($m['total'])],
        ['t' => 'texto', 'v' => $m['observacion']],
        ['t' => 'texto', 'v' => $m['usuario']],
    ]];
}, $bloque['filas']);
if ($accion === 'datos') {
    Bloques::responder($bloque);
}
$totales = Db::one('SELECT COUNT(*) n, COALESCE(SUM(CASE WHEN m.sentido > 0 THEN m.cantidad END), 0) entran,
    COALESCE(SUM(CASE WHEN m.sentido < 0 THEN m.cantidad END), 0) salen ' . $base, $params);

view('inventario/movimientos', [
    'tituloPagina' => $producto ? 'Kárdex · ' . $producto['nombre'] : 'Movimientos de inventario',
    'subtitulo' => $producto ? 'Inventario · Historial de entradas y salidas del producto ' . $producto['sku'] : 'Inventario · Historial de entradas y salidas',
    'bloque' => $bloque, 'filtros' => $f, 'errF' => $errF, 'totales' => $totales, 'tipos' => $tipos, 'producto' => $producto,
    'categorias' => Db::all('SELECT id, nombre FROM categorias ORDER BY nombre'),
    'urlDatos' => url(RUTA_MOV, ['a' => 'datos'] + array_filter($f, 'strlen')),
]);
