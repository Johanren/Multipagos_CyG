<?php
/**
 * Paramétrica de conceptos del arqueo de caja (solicitud del 25/11/2026): crear,
 * editar y activar/desactivar los conceptos que aparecen en el arqueo diario (no se eliminan).
 * «Valor total Ventas del día» no está aquí: lo calcula el sistema y siempre va primero.
 * Los arqueos ya guardados conservan el nombre y el valor de cada concepto, así que
 * editar o desactivar un concepto no altera el histórico.
 */
const RUTA_CAQ = 'parametrizacion/conceptos';
const GRUPOS_ARQUEO = ['Plataformas', 'Billetes', 'Monedas', 'Otros'];
$accion = get('a', 'lista');
$campos = ['nombre', 'grupo', 'orden', 'estado'];

function concepto_arqueo_o_404($id)
{
    $c = $id > 0 ? Db::one('SELECT * FROM conceptos_arqueo WHERE id = ?', [$id]) : null;
    if (!$c) {
        abort(404, 'El concepto de arqueo solicitado no existe.');
    }
    return $c;
}

if ($accion === 'nuevo' || $accion === 'editar') {
    $editando = $accion === 'editar';
    Acl::exigir('parametrizacion', $editando ? 'editar' : 'crear');
    $id = get_int('id');
    $actual = $editando ? concepto_arqueo_o_404($id) : null;
    $errores = [];
    $form = $actual ?: ['nombre' => '', 'grupo' => 'Otros', 'orden' => (int) Db::val('SELECT COALESCE(MAX(orden), 0) + 10 FROM conceptos_arqueo'), 'estado' => 1];

    if (is_post()) {
        Csrf::exigir(url(RUTA_CAQ));
        $form = [
            'nombre' => post('nombre'),
            'grupo'  => post('grupo', 'Otros'),
            'orden'  => trim(post('orden', '0')),
            'estado' => post('estado', '1') === '0' ? 0 : 1,
        ];
        $v = new Validator($form);
        $v->requerido('nombre', 'El nombre')->max('nombre', 200, 'El nombre')->en('grupo', GRUPOS_ARQUEO, 'El grupo');
        $errores = $v->errores();
        if (!ctype_digit($form['orden']) || (int) $form['orden'] > 32000) {
            $errores['orden'] = 'El orden es un número entero entre 0 y 32.000.';
        }
        if (!isset($errores['nombre']) && (Db::val('SELECT 1 FROM conceptos_arqueo WHERE nombre = ? AND id <> ?', [$form['nombre'], $editando ? $id : 0])
            || mb_strtolower($form['nombre'], 'UTF-8') === mb_strtolower(Arqueo::VENTAS_DIA, 'UTF-8'))) {
            $errores['nombre'] = 'Ya existe un concepto de arqueo con este nombre.';
        }
        if (!$errores) {
            $form['orden'] = (int) $form['orden'];
            if ($editando) {
                Db::exec('UPDATE conceptos_arqueo SET nombre = ?, grupo = ?, orden = ?, estado = ? WHERE id = ?',
                    [$form['nombre'], $form['grupo'], $form['orden'], $form['estado'], $id]);
                $cambios = Audit::diff($actual, $form, $campos);
                if ($cambios) {
                    Audit::log('editar', 'parametrizacion', 'concepto_arqueo', $id, 'Concepto de arqueo ' . $form['nombre'], $cambios);
                }
                flash('exito', $cambios ? 'Concepto actualizado. Los arqueos ya guardados no cambian.' : 'No hubo cambios para guardar.');
            } else {
                $u = Auth::user();
                $id = Db::tx(function () use ($form, $u) {
                    $id = Db::insert('INSERT INTO conceptos_arqueo (codigo, nombre, grupo, orden, estado, creado_por) VALUES (?, ?, ?, ?, ?, ?)',
                        ['tmp_' . bin2hex(random_bytes(6)), $form['nombre'], $form['grupo'], $form['orden'], $form['estado'], $u['id']]);
                    Db::exec('UPDATE conceptos_arqueo SET codigo = ? WHERE id = ?', ['c' . $id, $id]);
                    return $id;
                });
                Audit::log('crear', 'parametrizacion', 'concepto_arqueo', $id, 'Concepto de arqueo ' . $form['nombre'], $form);
                flash('exito', 'Concepto «' . $form['nombre'] . '» creado. Ya aparece en el arqueo de caja.');
            }
            terminar_formulario(url(RUTA_CAQ), true);
        }
    }
    view('parametrizacion/concepto_arqueo_form', [
        'tituloPagina' => $editando ? 'Editar concepto de arqueo' : 'Nuevo concepto de arqueo', 'subtitulo' => 'Parametrización · Conceptos de arqueo de caja',
        'form' => $form, 'errores' => $errores, 'editando' => $editando, 'actual' => $actual, 'grupos' => GRUPOS_ARQUEO,
        'historial' => $editando ? historial_registro('concepto_arqueo', $id) : [],
    ]);
    return;
}

// Solo se activa o desactiva: los conceptos no se eliminan (solicitud del 30/11/2026)
if ($accion === 'estado' && is_post()) {
    Acl::exigir('parametrizacion', 'editar');
    Csrf::exigir(url(RUTA_CAQ));
    $c = concepto_arqueo_o_404((int) post('id'));
    $nuevo = (int) $c['estado'] === 1 ? 0 : 1;
    Db::exec('UPDATE conceptos_arqueo SET estado = ? WHERE id = ?', [$nuevo, $c['id']]);
    Audit::log($nuevo ? 'activar' : 'desactivar', 'parametrizacion', 'concepto_arqueo', $c['id'], 'Concepto de arqueo ' . $c['nombre'],
        ['estado' => ['antes' => $c['estado'], 'despues' => $nuevo]]);
    flash('exito', 'Concepto «' . $c['nombre'] . '» ' . ($nuevo ? 'activado.' : 'desactivado: ya no aparece en el arqueo.'));
    terminar_formulario(url(RUTA_CAQ));
}

// --------------------------------------------------------------------- listado con filtros y paginación
$f = [
    'q'      => mb_substr(get('q'), 0, 100),
    'grupo'  => implode(',', valores_csv(get('grupo'), GRUPOS_ARQUEO)),
    'estado' => in_array(get('estado'), ['0', '1'], true) ? get('estado') : '',
];
$where = ['1 = 1'];
$params = [];
if ($f['q'] !== '') { $where[] = 'c.nombre LIKE ?'; $params[] = Db::like($f['q']); }
if ($f['grupo'] !== '') { $where[] = sql_en_texto('c.grupo', explode(',', $f['grupo']), $params); }
if ($f['estado'] !== '') { $where[] = 'c.estado = ?'; $params[] = (int) $f['estado']; }
$pag = Db::paginar('c.*, (SELECT COUNT(*) FROM arqueo_detalle d WHERE d.codigo = c.codigo) usos',
    'FROM conceptos_arqueo c WHERE ' . implode(' AND ', $where), $params,
    Orden::sql(['orden' => 'c.orden', 'concepto' => 'c.nombre', 'usos' => 'usos', 'estado' => 'c.estado'],
        "c.estado DESC, FIELD(c.grupo, 'Plataformas', 'Billetes', 'Monedas', 'Otros'), c.orden, c.nombre", 'c.id'),
    get_int('p', 1), por_pagina(config('paginacion')));
$resumen = Db::one('SELECT COUNT(*) total, COALESCE(SUM(estado = 1), 0) activos FROM conceptos_arqueo');
view('parametrizacion/conceptos_arqueo_lista', [
    'tituloPagina' => 'Conceptos de arqueo', 'subtitulo' => 'Parametrización · Conceptos del arqueo de caja diario',
    'pag' => $pag, 'filtros' => $f, 'f' => array_filter($f, 'strlen') + Orden::params(), 'resumen' => $resumen, 'grupos' => GRUPOS_ARQUEO,
    'puedeCrear' => Acl::puede('parametrizacion', 'crear'), 'puedeEditar' => Acl::puede('parametrizacion', 'editar'),
]);
