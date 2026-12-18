<?php
/**
 * Paramétrica de plataformas del registro de transacciones (ciclo de pruebas 1 del Sprint 2, 14/12/2026).
 * Cada plataforma tiene una palabra clave: en el registro de transacciones, al elegir la plataforma,
 * el select de tipos solo muestra los que contienen esa palabra (p. ej. PUNTORED). Sin palabra clave
 * se muestran todos los tipos. Las plataformas no se eliminan: se activan o desactivan.
 */
const RUTA_PLA = 'parametrizacion/plataformas';
$accion = get('a', 'lista');
$campos = ['nombre', 'palabra_clave', 'orden', 'estado'];

function plataforma_o_404($id)
{
    $p = $id > 0 ? Db::one('SELECT * FROM plataformas WHERE id = ?', [$id]) : null;
    if (!$p) {
        abort(404, 'La plataforma solicitada no existe.');
    }
    return $p;
}

if ($accion === 'nuevo' || $accion === 'editar') {
    $editando = $accion === 'editar';
    Acl::exigir('parametrizacion', $editando ? 'editar' : 'crear');
    $id = get_int('id');
    $actual = $editando ? plataforma_o_404($id) : null;
    $errores = [];
    $form = $actual ?: ['nombre' => '', 'palabra_clave' => '', 'orden' => (int) Db::val('SELECT COALESCE(MAX(orden), 0) + 10 FROM plataformas'), 'estado' => 1];

    if (is_post()) {
        Csrf::exigir(url(RUTA_PLA));
        $form = [
            'nombre'        => post('nombre'),
            'palabra_clave' => Plataformas::normalizarClaves(post('palabra_clave')),
            'orden'         => trim(post('orden', '0')),
            'estado'        => post('estado', '1') === '0' ? 0 : 1,
        ];
        $v = new Validator($form);
        $v->requerido('nombre', 'El nombre')->max('nombre', 40, 'El nombre')->max('palabra_clave', 100, 'La palabra clave');
        $errores = $v->errores();
        if (!ctype_digit($form['orden']) || (int) $form['orden'] > 32000) {
            $errores['orden'] = 'El orden es un número entero entre 0 y 32.000.';
        }
        if (!isset($errores['nombre']) && Db::val('SELECT 1 FROM plataformas WHERE nombre = ? AND id <> ?', [$form['nombre'], $editando ? $id : 0])) {
            $errores['nombre'] = 'Ya existe una plataforma con este nombre.';
        }
        if (!$errores) {
            $datos = ['nombre' => $form['nombre'], 'palabra_clave' => $form['palabra_clave'], 'orden' => (int) $form['orden'], 'estado' => $form['estado']];
            if ($editando) {
                Db::exec('UPDATE plataformas SET nombre = ?, palabra_clave = ?, orden = ?, estado = ? WHERE id = ?',
                    [$datos['nombre'], $datos['palabra_clave'], $datos['orden'], $datos['estado'], $id]);
                $cambios = Audit::diff($actual, $datos, $campos);
                if ($cambios) {
                    Audit::log('editar', 'parametrizacion', 'plataforma', $id, 'Plataforma ' . $datos['nombre'], $cambios);
                }
                flash('exito', $cambios ? 'Plataforma actualizada.' : 'No hubo cambios para guardar.');
            } else {
                $id = Db::insert('INSERT INTO plataformas (nombre, palabra_clave, orden, estado) VALUES (?, ?, ?, ?)',
                    [$datos['nombre'], $datos['palabra_clave'], $datos['orden'], $datos['estado']]);
                Audit::log('crear', 'parametrizacion', 'plataforma', $id, 'Plataforma ' . $datos['nombre'], $datos);
                flash('exito', 'Plataforma «' . $datos['nombre'] . '» creada.');
            }
            terminar_formulario(url(RUTA_PLA), true);
        }
    }
    $tipos = Db::all('SELECT nombre FROM tipos_transaccion WHERE estado = 1 ORDER BY orden, nombre');
    $todas = Plataformas::todasLasClaves(Db::all('SELECT palabra_clave FROM plataformas WHERE estado = 1'));
    view('parametrizacion/plataforma_form', [
        'tituloPagina' => $editando ? 'Editar plataforma' : 'Nueva plataforma', 'subtitulo' => 'Parametrización · Plataformas',
        'form' => $form, 'errores' => $errores, 'editando' => $editando, 'actual' => $actual,
        'coinciden' => Plataformas::tiposDe($form['palabra_clave'], $tipos, $todas),
        'historial' => $editando ? historial_registro('plataforma', $id) : [],
    ]);
    return;
}

if ($accion === 'estado' && is_post()) {
    Acl::exigir('parametrizacion', 'editar');
    Csrf::exigir(url(RUTA_PLA));
    $p = plataforma_o_404((int) post('id'));
    $nuevo = (int) $p['estado'] === 1 ? 0 : 1;
    Db::exec('UPDATE plataformas SET estado = ? WHERE id = ?', [$nuevo, $p['id']]);
    Audit::log($nuevo ? 'activar' : 'desactivar', 'parametrizacion', 'plataforma', $p['id'], 'Plataforma ' . $p['nombre'],
        ['estado' => ['antes' => $p['estado'], 'despues' => $nuevo]]);
    flash('exito', 'Plataforma «' . $p['nombre'] . '» ' . ($nuevo ? 'activada: ya aparece en el registro de transacciones.' : 'desactivada: ya no aparece en el registro de transacciones.'));
    terminar_formulario(url(RUTA_PLA));
}

// --------------------------------------------------------------------- listado
$f = [
    'q'      => mb_substr(get('q'), 0, 40),
    'estado' => in_array(get('estado'), ['0', '1'], true) ? get('estado') : '',
];
$where = ['1 = 1'];
$params = [];
if ($f['q'] !== '') { $where[] = '(p.nombre LIKE ? OR p.palabra_clave LIKE ?)'; $params[] = Db::like($f['q']); $params[] = Db::like($f['q']); }
if ($f['estado'] !== '') { $where[] = 'p.estado = ?'; $params[] = (int) $f['estado']; }
$pag = Db::paginar('p.*, (SELECT COUNT(*) FROM transacciones x WHERE x.plataforma_id = p.id) usos',
    'FROM plataformas p WHERE ' . implode(' AND ', $where), $params,
    Orden::sql(['orden' => 'p.orden', 'plataforma' => 'p.nombre', 'clave' => 'p.palabra_clave', 'usos' => 'usos', 'estado' => 'p.estado'], 'p.estado DESC, p.orden, p.nombre', 'p.id'),
    get_int('p', 1), por_pagina());
$tipos = Db::all('SELECT nombre FROM tipos_transaccion WHERE estado = 1');
$todas = Plataformas::todasLasClaves(Db::all('SELECT palabra_clave FROM plataformas WHERE estado = 1'));
$pag['filas'] = array_map(function ($p) use ($tipos, $todas) {
    $p['n_tipos'] = count(Plataformas::tiposDe($p['palabra_clave'], $tipos, $todas));
    return $p;
}, $pag['filas']);
$resumen = Db::one('SELECT COUNT(*) total, COALESCE(SUM(estado = 1), 0) activas FROM plataformas');
view('parametrizacion/plataformas_lista', [
    'tituloPagina' => 'Plataformas', 'subtitulo' => 'Parametrización · Plataformas del registro de transacciones',
    'pag' => $pag, 'filtros' => $f, 'f' => array_filter($f, 'strlen') + Orden::params(), 'resumen' => $resumen, 'totalTipos' => count($tipos),
    'puedeCrear' => Acl::puede('parametrizacion', 'crear'), 'puedeEditar' => Acl::puede('parametrizacion', 'editar'),
]);
