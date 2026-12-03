<?php
/**
 * Existencias por categoría y producto (RN-INV-07), valorizadas a costo de
 * adquisición (RN-INV-08) y con alertas de reposición (RN-INV-04).
 */
const RUTA_EXI = 'inventario/existencias';
$accion = get('a', 'lista');
$f = [
    'categoria' => implode(',', ids_csv(get('categoria'))),
    'estado'    => in_array(get('estado', '1'), ['0', '1', 'todos'], true) ? get('estado', '1') : '1',
    'reponer'   => get('reponer') === '1' ? '1' : '',
];
$q = mb_substr(get('q'), 0, 100);
$where = ['1 = 1'];
$params = [];
if ($q !== '') {
    $where[] = '(p.nombre LIKE ? OR p.sku LIKE ?)';
    array_push($params, Db::like($q), Db::like($q));
}
if ($f['categoria'] !== '') { $where[] = sql_en('p.categoria_id', ids_csv($f['categoria']), $params); }
if ($f['estado'] !== 'todos') { $where[] = 'p.estado = ?'; $params[] = (int) $f['estado']; }
if ($f['reponer'] === '1') { $where[] = 'p.stock_actual <= p.stock_minimo'; }
$base = 'FROM productos p JOIN categorias c ON c.id = p.categoria_id WHERE ' . implode(' AND ', $where);

$bloque = Bloques::consultar('p.id, p.sku, p.nombre, p.costo, p.stock_actual, p.stock_minimo, p.estado, c.nombre categoria',
    $base, $params, Orden::sql(['codigo' => 'p.sku', 'producto' => 'p.nombre', 'categoria' => 'c.nombre', 'stock' => 'p.stock_actual',
        'minimo' => 'p.stock_minimo', 'costo' => 'p.costo', 'valor' => '(p.stock_actual * p.costo)', 'estado' => 'p.estado'], 'c.nombre, p.nombre', 'p.id'),
    $accion === 'datos' ? Bloques::numero() : 0);
$bloque['filas'] = array_map(function ($p) {
    list($tono, $txt) = estado_stock($p['stock_actual'], $p['stock_minimo']);
    return ['c' => (int) $p['estado'] ? '' : 'fila-off', 'd' => [
        ['t' => 'codigo', 'v' => $p['sku']],
        ['t' => 'fuerte', 'v' => $p['nombre']],
        ['t' => 'texto', 'v' => $p['categoria']],
        ['t' => 'num', 'v' => numero($p['stock_actual']), 'c' => 't-' . $tono, 'b' => 1],
        ['t' => 'num', 'v' => numero($p['stock_minimo'])],
        ['t' => 'num', 'v' => money($p['costo'])],
        ['t' => 'num', 'v' => money((int) $p['stock_actual'] * (int) $p['costo'])],
        (int) $p['estado'] ? ['t' => 'chip', 'v' => $txt, 'c' => $tono] : ['t' => 'estado', 'v' => 'Inactivo'],
        ['t' => 'acciones', 'a' => [['u' => url('inventario/movimientos', ['producto' => $p['id']]), 'i' => 'eye', 'l' => 'Ver kárdex (movimientos)']]],
    ]];
}, $bloque['filas']);
if ($accion === 'datos') {
    Bloques::responder($bloque);
}

$totales = Db::one('SELECT COUNT(*) productos, COALESCE(SUM(p.stock_actual), 0) unidades, COALESCE(SUM(p.stock_actual * p.costo), 0) valor,
    COALESCE(SUM(p.estado = 1 AND p.stock_actual <= p.stock_minimo), 0) reponer ' . $base, $params);
$porCategoria = Db::all('SELECT c.id, c.codigo, c.nombre, COUNT(p.id) productos, COALESCE(SUM(p.stock_actual), 0) unidades,
        COALESCE(SUM(p.stock_actual * p.costo), 0) valor, COALESCE(SUM(p.stock_actual <= p.stock_minimo), 0) reponer
    FROM categorias c JOIN productos p ON p.categoria_id = c.id AND p.estado = 1 GROUP BY c.id ORDER BY c.nombre');
$filtros = array_filter($f + ['q' => $q], 'strlen');

view('inventario/existencias', [
    'tituloPagina' => 'Existencias', 'subtitulo' => 'Inventario · Stock por categoría y producto, valorizado a costo',
    'bloque' => $bloque, 'filtros' => $f, 'q' => $q, 'totales' => $totales, 'porCategoria' => $porCategoria,
    'urlDatos' => url(RUTA_EXI, ['a' => 'datos'] + $filtros), 'hayFiltro' => $q !== '' || $f['categoria'] !== '' || $f['estado'] !== '1' || $f['reponer'] !== '',
    'categorias' => Db::all('SELECT id, nombre FROM categorias ORDER BY nombre'),
    'puedeEntrada' => Acl::puede('inventario', 'crear'), 'puedeSalida' => Acl::puede('inventario', 'editar'),
]);
