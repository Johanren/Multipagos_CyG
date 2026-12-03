<?php
/**
 * Bitácora de auditoría: consulta de solo lectura (no se puede editar ni borrar).
 */
$valFecha = function ($v) {
    $d = DateTime::createFromFormat('Y-m-d', $v);
    return $d && $d->format('Y-m-d') === $v ? $v : '';
};
$f = [
    'desde'   => $valFecha(get('desde')) ?: date('Y-m-d', strtotime('-7 days')),
    'hasta'   => $valFecha(get('hasta')) ?: date('Y-m-d'),
    'usuario' => get_int('usuario') ?: '',
    'modulo'  => array_key_exists(get('modulo'), Acl::modulos()) ? get('modulo') : '',
    'accion'  => preg_match('/^[a-z_]{1,40}$/', get('accion')) ? get('accion') : '',
    'q'       => mb_substr(get('q'), 0, 80),
];
if ($f['desde'] > $f['hasta']) {
    list($f['desde'], $f['hasta']) = [$f['hasta'], $f['desde']];
}
$where = ["ambito = 'app'", 'creado_en >= ?', 'creado_en < ?'];
$params = [$f['desde'] . ' 00:00:00', date('Y-m-d', strtotime($f['hasta'] . ' +1 day')) . ' 00:00:00'];
if ($f['usuario'] !== '') {
    $where[] = 'usuario_id = ?';
    $params[] = (int) $f['usuario'];
}
if ($f['modulo'] !== '') {
    $where[] = 'modulo = ?';
    $params[] = $f['modulo'];
}
if ($f['accion'] !== '') {
    $where[] = 'accion = ?';
    $params[] = $f['accion'];
}
if ($f['q'] !== '') {
    $where[] = '(descripcion LIKE ? OR usuario_nombre LIKE ? OR ip LIKE ?)';
    array_push($params, Db::like($f['q']), Db::like($f['q']), Db::like($f['q']));
}
$pag = Db::paginar('*', 'FROM bitacora WHERE ' . implode(' AND ', $where), $params,
    Orden::sql(['fecha' => 'id', 'usuario' => 'usuario_nombre', 'accion' => 'accion', 'ip' => 'ip'], 'id DESC', 'id'), get_int('p', 1), por_pagina(25));

$alertasSeg = (int) Db::val("SELECT COUNT(*) FROM bitacora WHERE ambito = 'app'
    AND accion IN ('login_fallido','cuenta_bloqueada','login_bloqueado_ip','acceso_denegado','csrf_rechazado')
    AND creado_en >= ?", [date('Y-m-d H:i:s', time() - 86400)]);

view('seguridad/bitacora', [
    'tituloPagina' => 'Bitácora de auditoría', 'subtitulo' => 'Seguridad · Registro inmutable de operaciones',
    'pag' => $pag, 'filtros' => $f, 'f' => array_filter($f, 'strlen') + Orden::params(), 'alertasSeg' => $alertasSeg,
    'usuarios' => Db::all('SELECT id, nombre, usuario FROM usuarios ORDER BY nombre'),
    'acciones' => acciones_bitacora(),
    'modulos' => Acl::modulos(),
]);
