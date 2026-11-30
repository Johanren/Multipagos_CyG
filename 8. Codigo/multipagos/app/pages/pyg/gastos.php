<?php
/**
 * PYG · Registro de gastos (9.2; PD-07: captura semanal, consolidado mensual).
 * Registrar = permiso «crear» en PYG. Anular un gasto (con motivo) = «editar».
 * Los gastos no se borran: un gasto anulado queda en el historial y deja de sumar.
 */
const RUTA_GAS = 'pyg/gastos';
$accion = get('a', 'registro');
$u = Auth::user();
list($anio, $mes) = Consolidado::mesDe(get('mes', post('mes')));
$mesSel = sprintf('%04d-%02d', $anio, $mes);

if ($accion === 'anular' && is_post()) {
    Acl::exigir('pyg', 'editar');
    Csrf::exigir(url(RUTA_GAS, ['mes' => $mesSel]));
    $g = Db::one('SELECT * FROM gastos WHERE id = ?', [(int) post('id')]);
    if (!$g) {
        abort(404, 'El gasto no existe.');
    }
    $motivo = limpiar_texto(post('motivo'));
    if ($motivo === '' || largo($motivo) > 200) {
        flash('error', 'Escriba el motivo de la anulación (máximo 200 caracteres).');
    } elseif ((int) $g['estado'] === 0) {
        flash('aviso', 'Este gasto ya estaba anulado.');
    } else {
        Db::exec('UPDATE gastos SET estado = 0, anulado_por = ?, anulado_en = ?, motivo_anulacion = ? WHERE id = ? AND estado = 1',
            [$u['id'], ahora(), $motivo, $g['id']]);
        Audit::log('anular', 'pyg', 'gasto', $g['id'], 'Anuló gasto ' . Pyg::conceptos()[$g['concepto']] . ' por ' . money($g['valor']),
            ['estado' => ['antes' => 1, 'despues' => 0], 'motivo' => $motivo]);
        flash('exito', 'Gasto anulado. Ya no suma en el PYG del mes.');
    }
    terminar_formulario(url(RUTA_GAS, ['mes' => sprintf('%04d-%02d', $g['anio'], $g['mes'])]));
}

$puede = Acl::puede('pyg', 'crear');
$errores = [];
$esMesActual = $anio === (int) date('Y') && $mes === (int) date('n');
$form = ['semana' => $esMesActual ? Consolidado::semanaDe(date('j')) : 1, 'concepto' => '', 'valor' => '0', 'descripcion' => ''];

if (is_post()) {
    Acl::exigir('pyg', 'crear');
    Csrf::exigir(url(RUTA_GAS, ['mes' => $mesSel]));
    $form = ['semana' => (int) post('semana', '0'), 'concepto' => post('concepto'), 'valor' => post('valor'), 'descripcion' => post('descripcion')];
    if ($anio * 100 + $mes > (int) date('Y') * 100 + (int) date('n')) {
        $errores['mes'] = 'No se registran gastos de meses futuros.';
    }
    if ($form['semana'] < 1 || $form['semana'] > 4) {
        $errores['semana'] = 'Seleccione la semana.';
    }
    if (!array_key_exists($form['concepto'], Pyg::conceptos())) {
        $errores['concepto'] = 'Seleccione el concepto del gasto.';
    }
    $valor = parse_money($form['valor']);
    if ($valor === null || $valor > Pyg::MAX_VALOR) {
        $errores['valor'] = 'Valor entero en pesos, sin decimales ni negativos.';
    } elseif ($valor <= 0) {
        $errores['valor'] = 'Ingrese el valor del gasto.';
    }
    if ($form['concepto'] === 'otros' && trim($form['descripcion']) === '') {
        $errores['descripcion'] = 'Describa el gasto: es obligatorio para «Otros».';
    } elseif (largo($form['descripcion']) > 200) {
        $errores['descripcion'] = 'La descripción admite máximo 200 caracteres.';
    }
    if (!$errores) {
        $desc = $form['concepto'] === 'otros' ? $form['descripcion'] : '';
        $id = Db::insert('INSERT INTO gastos (anio, mes, semana, concepto, valor, descripcion, usuario_id, creado_en) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$anio, $mes, $form['semana'], $form['concepto'], $valor, $desc, $u['id'], ahora()]);
        Audit::log('registrar', 'pyg', 'gasto', $id, 'Gasto ' . Pyg::conceptos()[$form['concepto']] . ' · ' . ucfirst(Consolidado::nombreMes($mes))
            . ' semana ' . $form['semana'] . ' por ' . money($valor), ['valor' => $valor, 'descripcion' => $desc]);
        flash('exito', 'Gasto registrado: ' . Pyg::conceptos()[$form['concepto']] . ' por ' . money($valor) . ' (semana ' . $form['semana'] . ').');
        terminar_formulario(url(RUTA_GAS, ['mes' => $mesSel]));
    }
}

$gastos = Db::all('SELECT g.*, us.nombre usuario FROM gastos g JOIN usuarios us ON us.id = g.usuario_id WHERE g.anio = ? AND g.mes = ?
    ORDER BY g.estado DESC, g.semana, g.id DESC', [$anio, $mes]);
$meses = [];
for ($i = 0; $i < 12; $i++) {
    $t = strtotime(date('Y-m-01') . " -$i months");
    if ((int) date('Y', $t) < 2026) { break; }
    $meses[date('Y-m', $t)] = ucfirst(Consolidado::nombreMes(date('n', $t))) . ' ' . date('Y', $t);
}
view('pyg/gastos', [
    'tituloPagina' => 'PYG · Registro de gastos', 'subtitulo' => 'PYG · Captura semanal de gastos para el consolidado mensual',
    'form' => $form, 'errores' => $errores, 'gastos' => $gastos, 'meses' => $meses, 'mesSel' => $mesSel, 'anio' => $anio, 'mes' => $mes,
    'semanas' => Consolidado::semanas($anio, $mes), 'puede' => $puede, 'puedeAnular' => Acl::puede('pyg', 'editar'),
]);
