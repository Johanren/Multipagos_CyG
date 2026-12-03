<?php
/**
 * Histórico de arqueos (8.4): total, estado de conciliación y detalle por concepto.
 * Los arqueos guardados no se modifican; si hubo un error se registra un nuevo arqueo.
 */
const RUTA_ARH = 'arqueo/historico';
$accion = get('a', 'lista');

if ($accion === 'ver') {
    $a = Db::one('SELECT a.*, us.nombre usuario FROM arqueos a JOIN usuarios us ON us.id = a.usuario_id WHERE a.id = ?', [get_int('id')]);
    if (!$a) {
        abort(404, 'El arqueo solicitado no existe.');
    }
    view('arqueo/ver', [
        'tituloPagina' => 'Arqueo N.º ' . $a['id'], 'subtitulo' => 'Arqueo de caja · ' . date('d/m/Y H:i:s', strtotime($a['creado_en'])),
        'a' => $a, 'detalle' => Db::all('SELECT * FROM arqueo_detalle WHERE arqueo_id = ? ORDER BY orden', [$a['id']]),
    ]);
    return;
}

list($desde, $hasta, $errF) = Operacion::rangoFechas(get('desde'), get('hasta'));
$f = ['desde' => $desde, 'hasta' => $hasta, 'estado' => in_array(get('estado'), ['cuadrado', 'diferencia'], true) ? get('estado') : ''];
$where = ['fecha BETWEEN ? AND ?'];
$params = [$desde, $hasta];
if ($f['estado'] !== '') { $where[] = 'estado = ?'; $params[] = $f['estado']; }
$base = 'FROM arqueos a WHERE ' . implode(' AND ', $where);
$bloque = Bloques::consultar('id, creado_en, ventas_dia, total, estado, diferencia, usuario_id', $base, $params,
    Orden::sql(['numero' => 'a.id', 'fecha' => 'a.creado_en', 'ventas' => 'a.ventas_dia', 'total' => 'a.total', 'estado' => 'a.estado',
        'diferencia' => 'a.diferencia', 'registro' => '(SELECT u.nombre FROM usuarios u WHERE u.id = a.usuario_id)'], 'a.fecha DESC, a.id DESC', 'a.id'),
    $accion === 'datos' ? Bloques::numero() : 0);
$usuarios = Operacion::mapa('usuarios', array_column($bloque['filas'], 'usuario_id'));
$bloque['filas'] = array_map(function ($a) use ($usuarios) {
    $ok = $a['estado'] === 'cuadrado';
    return ['d' => [
        ['t' => 'codigo', 'v' => (string) $a['id']],
        ['t' => 'texto', 'v' => date('d/m/Y H:i:s', strtotime($a['creado_en']))],
        ['t' => 'num', 'v' => money($a['ventas_dia'])],
        ['t' => 'num', 'v' => money($a['total']), 'b' => 1, 'c' => $ok ? 't-verde' : 't-rojo'],
        ['t' => 'chip', 'v' => $ok ? 'Cuadrado' : 'Con diferencia', 'c' => $ok ? 'verde' : 'rojo'],
        ['t' => 'num', 'v' => (int) $a['diferencia'] === 0 ? '—' : ((int) $a['diferencia'] > 0 ? '+' : '−') . money(abs((int) $a['diferencia']))],
        ['t' => 'texto', 'v' => $usuarios[(int) $a['usuario_id']]['nombre']],
        ['t' => 'acciones', 'a' => [['u' => url(RUTA_ARH, ['a' => 'ver', 'id' => $a['id']]), 'i' => 'eye', 'l' => 'Ver detalle', 'm' => 'Detalle del arqueo']]],
    ]];
}, $bloque['filas']);
if ($accion === 'datos') {
    Bloques::responder($bloque);
}
$totales = Db::one("SELECT COUNT(*) n, COALESCE(SUM(estado = 'cuadrado'), 0) cuadrados, COALESCE(SUM(estado = 'diferencia'), 0) diferencias " . $base, $params);

view('arqueo/historico', [
    'tituloPagina' => 'Histórico de arqueos', 'subtitulo' => 'Arqueo de caja · Consulta por fecha y estado de conciliación',
    'bloque' => $bloque, 'filtros' => $f, 'errF' => $errF, 'totales' => $totales,
    'urlDatos' => url(RUTA_ARH, ['a' => 'datos'] + array_filter($f, 'strlen')),
]);
