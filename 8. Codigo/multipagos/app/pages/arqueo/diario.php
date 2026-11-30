<?php
/**
 * Arqueo de caja diario (8.1 a 8.4; CA-14, CA-19, CA-20).
 * Cajero y administrador registran (permiso «crear» en Arqueo, 2.2 v1.2).
 */
const RUTA_ARQ = 'arqueo/diario';
$u = Auth::user();
$hoy = Operacion::hoy();
$puede = Acl::puede('arqueo', 'crear');
$errores = [];
$form = ['valor' => [], 'obs' => [], 'extra' => []];

if (is_post()) {
    Acl::exigir('arqueo', 'crear');
    Csrf::exigir(url(RUTA_ARQ));
    $valores = isset($_POST['valor']) && is_array($_POST['valor']) ? array_map('strval', array_filter($_POST['valor'], 'is_string')) : [];
    $obs = isset($_POST['obs']) && is_array($_POST['obs']) ? array_map('strval', array_filter($_POST['obs'], 'is_string')) : [];
    $extras = [];
    if (isset($_POST['extra']) && is_array($_POST['extra'])) {
        foreach (array_slice($_POST['extra'], 0, 30, true) as $i => $x) {
            if (is_array($x)) {
                $extras[(int) $i] = array_map(function ($v) { return is_string($v) ? $v : ''; }, $x + ['concepto' => '', 'valor' => '', 'observacion' => '']);
            }
        }
    }
    unset($valores['ventas_dia']);   // calculado por el sistema (RN-GEN-01)
    $form = ['valor' => $valores, 'obs' => $obs, 'extra' => $extras];
    $r = Arqueo::guardar($valores, $obs, $extras, $u['id']);
    if ($r['errores']) {
        $errores = $r['errores'];
    } else {
        Audit::log('arqueo', 'arqueo', 'arqueo', $r['id'], 'Arqueo N.º ' . $r['id'] . ' por ' . money($r['total']) . ' · '
            . ($r['estado'] === 'cuadrado' ? 'cuadrado' : 'con diferencia'), ['total' => $r['total'], 'estado' => $r['estado'],
            'diferencia' => Arqueo::diferencia($r['total']), 'ventas_dia' => $r['ventas']['total']]);
        flash($r['estado'] === 'cuadrado' ? 'exito' : 'error', 'Arqueo N.º ' . $r['id'] . ' guardado por ' . money($r['total']) . '. ' . Arqueo::mensaje($r['total']));
        terminar_formulario(url('arqueo/historico', ['a' => 'ver', 'id' => $r['id']]));
    }
}

$ventas = Consolidado::ventasEntre($hoy, $hoy);
$deHoy = Db::all('SELECT a.id, a.creado_en, a.total, a.estado, us.nombre usuario FROM arqueos a JOIN usuarios us ON us.id = a.usuario_id
    WHERE a.fecha = ? ORDER BY a.id DESC LIMIT 10', [$hoy]);

view('arqueo/diario', [
    'tituloPagina' => 'Arqueo de caja', 'subtitulo' => 'Arqueo diario · Captura de valores por concepto y conciliación',
    'form' => $form, 'errores' => $errores, 'ventas' => $ventas, 'deHoy' => $deHoy, 'puede' => $puede,
]);
