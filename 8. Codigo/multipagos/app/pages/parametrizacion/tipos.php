<?php
/**
 * Paramétrica de tipos de transacción (conceptos de venta de servicios financieros)
 * con su regla de cobro del valor del servicio. Solicitud de El Contratante del 25/11/2026:
 *   - Recargas de celular, recargas de apuestas y «Transacción familiar»: $0
 *   - Giros a Venezuela: 8 % del valor de la transacción
 *   - SOAT: el usuario digita el valor mientras se define el nuevo proveedor
 *   - «Recarga Tu Llave» y «Transacciones Efecty»: creados inactivos hasta su aprobación
 */
const RUTA_TIP = 'parametrizacion/tipos';
$accion = get('a', 'lista');
$campos = ['nombre', 'regla', 'porcentaje', 'orden', 'estado'];

function tipo_o_404($id)
{
    $t = $id > 0 ? Db::one('SELECT * FROM tipos_transaccion WHERE id = ?', [$id]) : null;
    if (!$t) {
        abort(404, 'El tipo de transacción solicitado no existe.');
    }
    return $t;
}

if ($accion === 'nuevo' || $accion === 'editar') {
    $editando = $accion === 'editar';
    Acl::exigir('parametrizacion', $editando ? 'editar' : 'crear');
    $id = get_int('id');
    $actual = $editando ? tipo_o_404($id) : null;
    $errores = [];
    $form = $actual ?: ['nombre' => '', 'regla' => 'rangos', 'porcentaje' => '0', 'orden' => (int) Db::val('SELECT COALESCE(MAX(orden), 0) + 10 FROM tipos_transaccion'), 'estado' => 1];
    $form['porcentaje'] = rtrim(rtrim(str_replace('.', ',', (string) $form['porcentaje']), '0'), ',') ?: '0';

    if (is_post()) {
        Csrf::exigir(url(RUTA_TIP));
        $form = [
            'nombre'     => post('nombre'),
            'regla'      => post('regla', 'rangos'),
            'porcentaje' => trim(post('porcentaje', '0')),
            'orden'      => trim(post('orden', '0')),
            'estado'     => post('estado', '1') === '0' ? 0 : 1,
        ];
        $v = new Validator($form);
        $v->requerido('nombre', 'El nombre')->max('nombre', 60, 'El nombre')
          ->en('regla', array_keys(Tarifa::REGLAS), 'La regla de cobro');
        $errores = $v->errores();
        $pct = 0.0;
        if ($form['regla'] === 'porcentaje') {
            if (!preg_match('/^\d{1,2}([.,]\d{1,2})?$/', $form['porcentaje']) || ($pct = (float) str_replace(',', '.', $form['porcentaje'])) <= 0 || $pct > 50) {
                $errores['porcentaje'] = 'Digite un porcentaje mayor a 0 y hasta 50, con máximo dos decimales (ej. 8 o 2,5).';
            }
        }
        if (!ctype_digit($form['orden']) || (int) $form['orden'] > 32000) {
            $errores['orden'] = 'El orden es un número entero entre 0 y 32.000.';
        }
        if (!isset($errores['nombre']) && Db::val('SELECT 1 FROM tipos_transaccion WHERE nombre = ? AND id <> ?', [$form['nombre'], $editando ? $id : 0])) {
            $errores['nombre'] = 'Ya existe un tipo de transacción con este nombre.';
        }
        if (!$errores) {
            $datos = ['nombre' => $form['nombre'], 'regla' => $form['regla'], 'porcentaje' => $form['regla'] === 'porcentaje' ? round($pct, 2) : 0,
                'orden' => (int) $form['orden'], 'estado' => $form['estado']];
            if ($editando) {
                Db::exec('UPDATE tipos_transaccion SET nombre = ?, regla = ?, porcentaje = ?, orden = ?, estado = ? WHERE id = ?',
                    [$datos['nombre'], $datos['regla'], $datos['porcentaje'], $datos['orden'], $datos['estado'], $id]);
                $antes = $actual;
                $antes['porcentaje'] = (float) $antes['porcentaje'];
                $cambios = Audit::diff($antes, $datos, $campos);
                if ($cambios) {
                    Audit::log('editar', 'parametrizacion', 'tipo_transaccion', $id, 'Tipo de transacción ' . $datos['nombre'], $cambios);
                }
                flash('exito', $cambios ? 'Tipo de transacción actualizado. La regla aplica a las transacciones nuevas; las ya registradas no cambian.' : 'No hubo cambios para guardar.');
            } else {
                $id = Db::insert('INSERT INTO tipos_transaccion (nombre, regla, porcentaje, orden, estado) VALUES (?, ?, ?, ?, ?)',
                    [$datos['nombre'], $datos['regla'], $datos['porcentaje'], $datos['orden'], $datos['estado']]);
                Audit::log('crear', 'parametrizacion', 'tipo_transaccion', $id, 'Tipo de transacción ' . $datos['nombre'], $datos);
                flash('exito', 'Tipo de transacción «' . $datos['nombre'] . '» creado.');
            }
            terminar_formulario(url(RUTA_TIP), true);
        }
    }
    view('parametrizacion/tipo_form', [
        'tituloPagina' => $editando ? 'Editar tipo de transacción' : 'Nuevo tipo de transacción', 'subtitulo' => 'Parametrización · Tipos de transacción',
        'form' => $form, 'errores' => $errores, 'editando' => $editando, 'actual' => $actual,
        'historial' => $editando ? historial_registro('tipo_transaccion', $id) : [],
    ]);
    return;
}

// Solo se activa o desactiva: los tipos de transacción no se eliminan (solicitud del 30/11/2026)
if ($accion === 'estado' && is_post()) {
    Acl::exigir('parametrizacion', 'editar');
    Csrf::exigir(url(RUTA_TIP));
    $t = tipo_o_404((int) post('id'));
    $nuevo = (int) $t['estado'] === 1 ? 0 : 1;
    Db::exec('UPDATE tipos_transaccion SET estado = ? WHERE id = ?', [$nuevo, $t['id']]);
    Audit::log($nuevo ? 'activar' : 'desactivar', 'parametrizacion', 'tipo_transaccion', $t['id'], 'Tipo de transacción ' . $t['nombre'],
        ['estado' => ['antes' => $t['estado'], 'despues' => $nuevo]]);
    flash('exito', 'Tipo «' . $t['nombre'] . '» ' . ($nuevo ? 'activado: ya aparece en el registro de transacciones.' : 'desactivado: ya no aparece en el registro de transacciones.'));
    terminar_formulario(url(RUTA_TIP));
}

// --------------------------------------------------------------------- listado con filtros y paginación
$f = [
    'q'      => mb_substr(get('q'), 0, 60),
    'regla'  => implode(',', valores_csv(get('regla'), array_keys(Tarifa::REGLAS))),
    'estado' => in_array(get('estado'), ['0', '1'], true) ? get('estado') : '',
];
$where = ['1 = 1'];
$params = [];
if ($f['q'] !== '') { $where[] = 't.nombre LIKE ?'; $params[] = Db::like($f['q']); }
if ($f['regla'] !== '') { $where[] = sql_en_texto('t.regla', explode(',', $f['regla']), $params); }
if ($f['estado'] !== '') { $where[] = 't.estado = ?'; $params[] = (int) $f['estado']; }
$pag = Db::paginar('t.*, (SELECT COUNT(*) FROM transacciones x WHERE x.tipo_id = t.id) usos',
    'FROM tipos_transaccion t WHERE ' . implode(' AND ', $where), $params,
    Orden::sql(['orden' => 't.orden', 'tipo' => 't.nombre', 'regla' => 't.regla', 'usos' => 'usos', 'estado' => 't.estado'], 't.estado DESC, t.orden, t.nombre', 't.id'),
    get_int('p', 1), por_pagina(config('paginacion')));
$resumen = Db::one("SELECT COUNT(*) total, COALESCE(SUM(estado = 1), 0) activos, COALESCE(SUM(regla <> 'rangos'), 0) propia FROM tipos_transaccion");
view('parametrizacion/tipos_lista', [
    'tituloPagina' => 'Tipos de transacción', 'subtitulo' => 'Parametrización · Conceptos de venta de servicios financieros y su regla de cobro',
    'pag' => $pag, 'filtros' => $f, 'f' => array_filter($f, 'strlen') + Orden::params(), 'resumen' => $resumen,
    'puedeCrear' => Acl::puede('parametrizacion', 'crear'), 'puedeEditar' => Acl::puede('parametrizacion', 'editar'),
]);
