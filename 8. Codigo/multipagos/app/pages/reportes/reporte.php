<?php
/**
 * Módulo de reportes (sección 7): una pantalla por submenú (Ventas, Utilidad,
 * Rotación, Inventario, Movimientos) con sus reportes RF-REP en pestañas.
 * Exportación a Excel XLSX (PD-11 v1.2) con los mismos datos de la pantalla.
 */
/** @var array $def */
$grupo = $def['grupo'];
$catalogo = Reportes::catalogo();
$delGrupo = array_keys(array_filter($catalogo, function ($c) use ($grupo) { return $c[2] === $grupo; }));
$id = in_array(get('rep'), $delGrupo, true) ? get('rep') : $delGrupo[0];
list($f, $errF) = Reportes::filtros($id, $_GET);
$r = Reportes::generar($id, $f);
$u = Auth::user();
$generado = date('d/m/Y H:i:s');

if (get('exportar') === 'xlsx') {
    $titulo = [$r['codigo'] . ' · ' . $r['titulo'] . ' · Multipagos C&G', Reportes::describirFiltros($f),
        'Generado el ' . $generado . ' por ' . $u['nombre']];
    $x = new Xlsx();
    if ($r['resumen']) {
        $x->hoja('Resumen', ['Indicador' => 'texto', 'Valor' => 'dinero'], array_map(function ($s) {
            return [$s[0], $s[2] === 'dinero' ? $s[1] : (string) ($s[2] === 'porcentaje' ? $s[1] . ' %' : numero($s[1]))];
        }, $r['resumen']), $titulo);
    }
    foreach ($r['secciones'] as $s) {
        $x->hoja($s['titulo'], $s['columnas'], $s['filas'], $titulo, isset($s['total']) ? $s['total'] : null);
    }
    foreach ($r['detalle'] as $d) {
        $x->hoja($d['nombre'], $d['columnas'], $d['filas'], $titulo);
    }
    Audit::log('exportar', 'reportes', 'reporte', $r['codigo'], 'Exportó a Excel ' . $r['codigo'] . ' · ' . $r['titulo'], ['filtros' => $f]);
    $x->descargar(strtolower(str_replace('RF-REP-', 'reporte_', $r['codigo'])) . '_' . date('Ymd_His') . '.xlsx');
}

view('reportes/reporte', [
    'tituloPagina' => 'Reportes · ' . Reportes::grupos()[$grupo], 'subtitulo' => $r['codigo'] . ' · ' . $r['titulo'],
    'grupo' => $grupo, 'delGrupo' => $delGrupo, 'catalogo' => $catalogo, 'id' => $id, 'r' => $r, 'f' => $f, 'errF' => $errF,
    'generado' => $generado, 'filtrosTxt' => Reportes::describirFiltros($f),
    'tipos' => Db::all('SELECT id, nombre FROM tipos_transaccion ORDER BY orden, nombre'),
    'plataformas' => Db::all('SELECT id, nombre FROM plataformas ORDER BY orden'),
    'servicios' => Db::all("SELECT id, nombre FROM servicios WHERE tipo IN ('Papelería', 'Otro') ORDER BY nombre"),
    'categorias' => Db::all('SELECT id, nombre FROM categorias ORDER BY nombre'),
]);
