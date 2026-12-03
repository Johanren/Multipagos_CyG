<?php
/**
 * Administración de usuarios de la operación.
 * Reglas: nadie se desactiva ni se quita el rol de administrador a sí mismo;
 * siempre debe quedar al menos un administrador activo.
 */
const RUTA_USR = 'seguridad/usuarios';
$accion = get('a', 'lista');
$yo = Auth::user();
$roles = Db::all('SELECT id, codigo, nombre, descripcion, es_admin FROM roles ORDER BY id');
$idsRoles = array_map('intval', array_column($roles, 'id'));

function usuario_o_404($id)
{
    $u = $id > 0 ? Db::one('SELECT u.*, r.nombre rol_nombre, r.es_admin FROM usuarios u JOIN roles r ON r.id = u.rol_id WHERE u.id = ?', [$id]) : null;
    if (!$u) {
        abort(404, 'El usuario solicitado no existe.');
    }
    return $u;
}

function admins_activos($exceptoId)
{
    return (int) Db::val('SELECT COUNT(*) FROM usuarios u JOIN roles r ON r.id = u.rol_id
        WHERE r.es_admin = 1 AND u.estado = 1 AND u.id <> ?', [$exceptoId]);
}

if ($accion === 'nuevo' || $accion === 'editar') {
    $editando = $accion === 'editar';
    Acl::exigir('seguridad', $editando ? 'editar' : 'crear');
    $id = get_int('id');
    $actual = $editando ? usuario_o_404($id) : null;
    $errores = [];
    $form = $actual ?: ['usuario' => '', 'nombre' => '', 'correo' => '', 'rol_id' => 2, 'estado' => 1];

    if (is_post()) {
        Csrf::exigir(url(RUTA_USR));
        $form = [
            'usuario' => $editando ? $actual['usuario'] : Auth::normalizarUsuario(post('usuario')),
            'nombre'  => post('nombre'),
            'correo'  => mb_strtolower(post('correo')),
            'rol_id'  => (int) post('rol_id', '0'),
            'estado'  => post('estado', '1') === '0' ? 0 : 1,
        ];
        $v = new Validator($form);
        $v->requerido('usuario', 'El usuario')
          ->patron('usuario', '/^[a-z0-9][a-z0-9._-]{2,39}$/', 'El usuario debe tener de 3 a 40 caracteres: letras minúsculas, números, punto, guion o guion bajo.')
          ->requerido('nombre', 'El nombre')->max('nombre', 100, 'El nombre')->min('nombre', 3, 'El nombre')
          ->max('correo', 120, 'El correo')->correo('correo', 'El correo');
        if (!in_array($form['rol_id'], $idsRoles, true)) {
            $v->error('rol_id', 'Seleccione un rol válido.');
        }
        $errores = $v->errores();
        if (!$editando && !isset($errores['usuario']) && Db::val('SELECT 1 FROM usuarios WHERE usuario = ?', [$form['usuario']])) {
            $errores['usuario'] = 'Este nombre de usuario ya está en uso.';
        }
        if ($editando && (int) $id === (int) $yo['id']) {
            if ($form['estado'] === 0) {
                $errores['estado'] = 'No puede desactivar su propio usuario.';
            }
            if ($form['rol_id'] !== (int) $actual['rol_id']) {
                $errores['rol_id'] = 'No puede cambiar su propio rol.';
            }
        }
        if ($editando && !$errores && (int) $actual['es_admin'] === 1) {
            $sigueAdmin = (int) Db::val('SELECT es_admin FROM roles WHERE id = ?', [$form['rol_id']]) === 1 && $form['estado'] === 1;
            if (!$sigueAdmin && admins_activos($id) === 0) {
                $errores['rol_id'] = 'Debe quedar al menos un administrador activo en el sistema.';
            }
        }

        if (!$errores) {
            if ($editando) {
                Db::exec('UPDATE usuarios SET nombre = ?, correo = ?, rol_id = ?, estado = ? WHERE id = ?',
                    [$form['nombre'], $form['correo'] ?: null, $form['rol_id'], $form['estado'], $id]);
                $cambios = Audit::diff($actual, $form + ['correo' => null], ['nombre', 'correo', 'rol_id', 'estado']);
                if ($cambios) {
                    Audit::log('editar', 'seguridad', 'usuario', $id, 'Usuario ' . $actual['usuario'], $cambios);
                }
                flash('exito', $cambios ? 'Usuario actualizado.' : 'No hubo cambios para guardar.');
            } else {
                $temporal = Auth::claveTemporal();
                $id = Db::insert('INSERT INTO usuarios (usuario, nombre, correo, password_hash, rol_id, estado, debe_cambiar_clave) VALUES (?, ?, ?, ?, ?, ?, 1)',
                    [$form['usuario'], $form['nombre'], $form['correo'] ?: null, Auth::hash($temporal), $form['rol_id'], $form['estado']]);
                Audit::log('crear', 'seguridad', 'usuario', $id, 'Usuario ' . $form['usuario'],
                    ['usuario' => $form['usuario'], 'nombre' => $form['nombre'], 'rol_id' => $form['rol_id'], 'estado' => $form['estado']]);
                $_SESSION['_clave_temporal'] = ['id' => $id, 'clave' => $temporal];
                flash('exito', 'Usuario creado. Entréguele la contraseña temporal de forma segura.');
            }
            terminar_formulario(url(RUTA_USR, ['a' => 'ver', 'id' => $id]));
        }
    }
    view('seguridad/usuario_form', [
        'tituloPagina' => $editando ? 'Editar usuario' : 'Nuevo usuario', 'subtitulo' => 'Seguridad · Usuarios',
        'form' => $form, 'errores' => $errores, 'editando' => $editando, 'actual' => $actual, 'roles' => $roles, 'yo' => $yo,
    ]);
    return;
}

if (in_array($accion, ['restablecer', 'desbloquear', 'estado'], true) && is_post()) {
    Acl::exigir('seguridad', 'editar');
    Csrf::exigir(url(RUTA_USR));
    $obj = usuario_o_404((int) post('id'));
    $volver = url(RUTA_USR, ['a' => 'ver', 'id' => $obj['id']]);

    if ($accion === 'restablecer') {
        $temporal = Auth::claveTemporal();
        Db::exec('UPDATE usuarios SET password_hash = ?, debe_cambiar_clave = 1, intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = ?',
            [Auth::hash($temporal), $obj['id']]);
        Audit::log('clave_restablecida', 'seguridad', 'usuario', $obj['id'], 'Contraseña restablecida para ' . $obj['usuario']);
        $_SESSION['_clave_temporal'] = ['id' => (int) $obj['id'], 'clave' => $temporal];
        flash('exito', 'Se generó una nueva contraseña temporal. El usuario deberá cambiarla al ingresar.');
    } elseif ($accion === 'desbloquear') {
        Db::exec('UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = ?', [$obj['id']]);
        Audit::log('desbloquear', 'seguridad', 'usuario', $obj['id'], 'Cuenta desbloqueada: ' . $obj['usuario']);
        flash('exito', 'Cuenta desbloqueada.');
    } else {
        $nuevo = (int) $obj['estado'] === 1 ? 0 : 1;
        if ((int) $obj['id'] === (int) $yo['id']) {
            flash('error', 'No puede desactivar su propio usuario.');
            terminar_formulario($volver);
        }
        if ($nuevo === 0 && (int) $obj['es_admin'] === 1 && admins_activos($obj['id']) === 0) {
            flash('error', 'Debe quedar al menos un administrador activo en el sistema.');
            terminar_formulario($volver);
        }
        Db::exec('UPDATE usuarios SET estado = ? WHERE id = ?', [$nuevo, $obj['id']]);
        Audit::log($nuevo ? 'activar' : 'desactivar', 'seguridad', 'usuario', $obj['id'], 'Usuario ' . $obj['usuario'],
            ['estado' => ['antes' => $obj['estado'], 'despues' => $nuevo]]);
        flash('exito', 'Usuario ' . ($nuevo ? 'activado' : 'desactivado') . '.' . ($nuevo ? '' : ' Su sesión se cerrará en su próxima acción.'));
    }
    terminar_formulario($volver);
}

if ($accion === 'ver') {
    $obj = usuario_o_404(get_int('id'));
    $temporal = null;
    if (!empty($_SESSION['_clave_temporal']) && (int) $_SESSION['_clave_temporal']['id'] === (int) $obj['id']) {
        $temporal = $_SESSION['_clave_temporal']['clave'];
    }
    unset($_SESSION['_clave_temporal']); // Se muestra una sola vez
    $actividad = Db::all("SELECT accion, modulo, descripcion, ip, creado_en FROM bitacora
        WHERE ambito = 'app' AND usuario_id = ? ORDER BY id DESC LIMIT 12", [$obj['id']]);
    view('seguridad/usuario_ver', [
        'tituloPagina' => $obj['nombre'], 'subtitulo' => 'Seguridad · Usuario ' . $obj['usuario'],
        'obj' => $obj, 'temporal' => $temporal, 'actividad' => $actividad, 'yo' => $yo,
        'puedeEditar' => Acl::puede('seguridad', 'editar'),
    ]);
    return;
}

$f = [
    'q'      => mb_substr(get('q'), 0, 60),
    'rol'    => in_array(get_int('rol'), $idsRoles, true) ? get_int('rol') : '',
    'estado' => in_array(get('estado'), ['0', '1'], true) ? get('estado') : '',
];
$where = ['1 = 1'];
$params = [];
if ($f['q'] !== '') {
    $where[] = '(u.usuario LIKE ? OR u.nombre LIKE ? OR u.correo LIKE ?)';
    $params = array_merge($params, [Db::like($f['q']), Db::like($f['q']), Db::like($f['q'])]);
}
if ($f['rol'] !== '') {
    $where[] = 'u.rol_id = ?';
    $params[] = (int) $f['rol'];
}
if ($f['estado'] !== '') {
    $where[] = 'u.estado = ?';
    $params[] = (int) $f['estado'];
}
$pag = Db::paginar('u.id, u.usuario, u.nombre, u.correo, u.estado, u.ultimo_acceso, u.bloqueado_hasta, u.debe_cambiar_clave, r.nombre rol_nombre, r.codigo rol_codigo',
    'FROM usuarios u JOIN roles r ON r.id = u.rol_id WHERE ' . implode(' AND ', $where), $params,
    Orden::sql(['usuario' => 'u.nombre', 'rol' => 'r.nombre', 'acceso' => 'u.ultimo_acceso', 'situacion' => 'u.estado'], 'u.estado DESC, u.nombre', 'u.id'),
    get_int('p', 1), por_pagina(config('paginacion')));

view('seguridad/usuarios_lista', [
    'tituloPagina' => 'Usuarios', 'subtitulo' => 'Seguridad · Personas con acceso a la operación',
    'pag' => $pag, 'filtros' => $f, 'f' => array_filter($f, 'strlen') + Orden::params(), 'roles' => $roles, 'yo' => $yo,
    'puedeCrear' => Acl::puede('seguridad', 'crear'),
]);
