<?php
/**
 * Consola del propietario — controlador frontal.
 * Acceso separado de la operación: otra tabla de usuarios, otra cookie de
 * sesión, tiempos de sesión más cortos, bloqueo más estricto y lista
 * opcional de IP permitidas. Funciones: encender/apagar módulos y administrar los
 * ambientes DEV, QA y PROD (instalar/actualizar la base y restablecer). El ambiente
 * lo define la dirección: producción es la normal; QA, UAT y DEV llevan /qa, /uat o /dev.
 */
require dirname(__DIR__) . '/app/bootstrap.php';

enviar_encabezados_seguridad();
header('Content-Type: text/html; charset=UTF-8');

$metodo = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
if (!in_array($metodo, ['GET', 'POST', 'HEAD'], true)) {
    http_response_code(405);
    exit;
}

Session::start('consola');

// Lista de IP permitidas (si está configurada)
$permitidas = config('seguridad.consola.ips_permitidas', []);
if ($permitidas && !in_array(client_ip(), $permitidas, true)) {
    Audit::log('ip_no_permitida', 'consola', '', null, 'Intento de acceso a la consola desde IP no autorizada', [], 'consola');
    abort(403, 'Este equipo no está autorizado para acceder a la consola.');
}

$accion = get('a', 'modulos');
if (!in_array($accion, ['login', 'salir', 'clave', 'modulos', 'alternar', 'ambientes', 'ambiente'], true)) {
    abort(404, 'La dirección solicitada no existe.');
}

$vistaBase = ['hoja' => 'css/consola.css', 'claseCuerpo' => 'consola'];

// ------------------------------------------------------------------ login
if ($accion === 'login') {
    if (Auth::user('consola')) {
        redirect(consola_url());
    }
    $error = '';
    $usuario = '';
    if (is_post()) {
        $usuario = mb_substr(post('usuario'), 0, 40);
        $clave = isset($_POST['clave']) && is_string($_POST['clave']) ? $_POST['clave'] : '';
        if (Csrf::verificar() === 'csrf') {
            $error = 'La página estuvo abierta demasiado tiempo. Intente de nuevo.';
        } elseif ($usuario === '' || $clave === '') {
            $error = 'Ingrese usuario y contraseña.';
        } else {
            $res = Auth::intentar('consola', $usuario, $clave);
            if ($res['ok']) {
                redirect(consola_url(Auth::user('consola')['debe_cambiar_clave'] ? 'clave' : ''));
            }
            $error = $res['error'];
            usleep(random_int(400000, 900000));
        }
    }
    view('consola/login', $vistaBase + ['error' => $error, 'usuario' => $usuario, 'avisos' => flashes(), 'tituloPagina' => 'Consola'], 'layout_simple');
    exit;
}

// A partir de aquí todo requiere sesión de consola
$yo = Auth::user('consola');
if (!$yo) {
    if (!empty($_SESSION['_motivo_cierre'])) {
        $motivos = ['inactividad' => 'La sesión de la consola se cerró por inactividad.', 'ambiente' => 'El sistema cambió de ambiente: ingrese de nuevo con su usuario de consola.'];
        flash('aviso', isset($motivos[$_SESSION['_motivo_cierre']]) ? $motivos[$_SESSION['_motivo_cierre']] : 'La sesión de la consola se cerró por seguridad.');
        unset($_SESSION['_motivo_cierre']);
    }
    redirect(consola_url('login'));
}

if ($accion === 'salir') {
    if (is_post() && Csrf::verificar() !== 'csrf') {
        Auth::salir();
        Session::start('consola');
        flash('exito', 'Sesión de consola cerrada.');
    }
    redirect(consola_url('login'));
}

if ((int) $yo['debe_cambiar_clave'] === 1 && $accion !== 'clave') {
    redirect(consola_url('clave'));
}

// ------------------------------------------------------------------ cambio de clave
if ($accion === 'clave') {
    $errores = [];
    if (is_post()) {
        Csrf::exigir(consola_url('clave'));
        $actual = isset($_POST['actual']) && is_string($_POST['actual']) ? $_POST['actual'] : '';
        $nueva = isset($_POST['nueva']) && is_string($_POST['nueva']) ? $_POST['nueva'] : '';
        $confirma = isset($_POST['confirma']) && is_string($_POST['confirma']) ? $_POST['confirma'] : '';
        if (!Auth::verificarClaveActual('consola', $yo['id'], $actual)) {
            $errores['actual'] = 'La contraseña actual no es correcta.';
            Audit::log('clave_fallida', 'consola', 'usuario', $yo['id'], 'Intento de cambio de contraseña con clave actual errada', [], 'consola');
        }
        $politica = Auth::validarClave($nueva, $yo['usuario'], 'consola');
        if ($politica) {
            $errores['nueva'] = implode(' ', $politica);
        } elseif (hash_equals($actual, $nueva)) {
            $errores['nueva'] = 'La nueva contraseña debe ser distinta de la actual.';
        }
        if (!isset($errores['nueva']) && !hash_equals($nueva, $confirma)) {
            $errores['confirma'] = 'La confirmación no coincide.';
        }
        if (!$errores) {
            Auth::cambiarClave('consola', $yo['id'], $nueva);
            Audit::log('clave_cambiada', 'consola', 'usuario', $yo['id'], 'Cambio de contraseña de la consola', [], 'consola');
            flash('exito', 'Contraseña de la consola actualizada.');
            redirect(consola_url());
        }
    }
    view('auth/clave', $vistaBase + ['errores' => $errores, 'forzado' => true, 'avisos' => flashes(), 'tituloPagina' => 'Contraseña de consola',
        'minimo' => config('seguridad.consola.clave_min'), 'accionForm' => consola_url('clave'), 'accionSalir' => consola_url('salir'),
        'ambitoClave' => 'consola'], 'layout_simple');
    exit;
}

// ------------------------------------------------------------------ encender / apagar módulo
if ($accion === 'alternar') {
    if (!is_post()) {
        redirect(consola_url());
    }
    Csrf::exigir(consola_url());
    $codigo = post('modulo');
    $m = Acl::modulo($codigo);
    if (!$m) {
        abort(404, 'Módulo no encontrado.');
    }
    if ((int) $m['fijo'] === 1) {
        flash('error', 'El módulo «' . $m['nombre'] . '» es esencial y no se puede apagar.');
        terminar_formulario(consola_url());
    }
    $nuevo = (int) $m['habilitado'] === 1 ? 0 : 1;
    Db::exec('UPDATE modulos SET habilitado = ?, actualizado_por = ?, actualizado_en = NOW() WHERE codigo = ?',
        [$nuevo, $yo['nombre'], $codigo]);
    Audit::log($nuevo ? 'modulo_encendido' : 'modulo_apagado', $codigo, 'modulo', $codigo,
        'Módulo «' . $m['nombre'] . '» ' . ($nuevo ? 'encendido' : 'apagado'), ['habilitado' => ['antes' => (int) $m['habilitado'], 'despues' => $nuevo]], 'consola');
    flash($nuevo ? 'exito' : 'aviso', 'Módulo «' . $m['nombre'] . '» ' . ($nuevo ? 'encendido. Ya está disponible para los usuarios con permiso.' : 'apagado. Nadie en la operación puede acceder a él.'));
    terminar_formulario(consola_url());
}

// ------------------------------------------------------------------ ambientes (DEV / QA / PROD)
if ($accion === 'ambiente') {
    if (!is_post()) {
        redirect(consola_url('ambientes'));
    }
    Csrf::exigir(consola_url('ambientes'));
    $op = post('op');
    $cod = post('ambiente');
    if (!Ambientes::existe($cod) || !in_array($op, ['instalar', 'restablecer'], true)) {
        abort(404, 'Operación no válida.');
    }
    $amb = Ambientes::lista()[$cod];
    $volver = consola_url('ambientes');
    try {
        if ($op === 'instalar') {
            $e = Ambientes::estado($cod);
            $r = Ambientes::instalar($cod);
            $txt = ($e['instalada'] ? 'Base actualizada' : 'Ambiente instalado') . ': ' . $amb['etiqueta'] . ' (' . $amb['db'] . ') · '
                . $r['scripts'] . ' scripts, ' . $r['sentencias'] . ' sentencias';
            if ($r['copiados']['usuarios'] || $r['copiados']['consola']) {
                $txt .= ' · cuentas copiadas: ' . $r['copiados']['usuarios'] . ' de la operación y ' . $r['copiados']['consola'] . ' de la consola (mismas contraseñas)';
            }
            Audit::log($e['instalada'] ? 'ambiente_actualizado' : 'ambiente_instalado', 'consola', 'ambiente', $cod, $txt, $r, 'consola');
            flash('exito', $txt . '.');
        } else {
            // Restablecer: pide escribir el código del ambiente y la contraseña de la consola
            $clave = isset($_POST['clave']) && is_string($_POST['clave']) ? $_POST['clave'] : '';
            if (mb_strtoupper(trim(post('confirmar_codigo')), 'UTF-8') !== $amb['corto']) {
                flash('error', 'Para restablecer escriba exactamente «' . $amb['corto'] . '» en la confirmación. No se borró nada.');
            } elseif (!Auth::verificarClaveActual('consola', $yo['id'], $clave)) {
                Audit::log('clave_fallida', 'consola', 'ambiente', $cod, 'Restablecer ' . $amb['etiqueta'] . ': contraseña de consola errada', [], 'consola');
                flash('error', 'La contraseña de la consola no es correcta. No se borró nada.');
            } else {
                $r = Ambientes::restablecer($cod);
                $txt = 'Ambiente ' . $amb['etiqueta'] . ' restablecido: ' . numero($r['registros']) . ' registros borrados en ' . $r['tablas']
                    . ' tablas; se conservaron los usuarios. Respaldo previo: storage/respaldos/' . basename($r['respaldo']);
                Audit::log('ambiente_restablecido', 'consola', 'ambiente', $cod, $txt, ['registros' => $r['registros'], 'tablas' => $r['tablas'],
                    'respaldo' => basename($r['respaldo'])], 'consola');
                flash('exito', $txt . '.');
            }
        }
    } catch (Throwable $ex) {
        app_log('error', 'Consola · ambiente ' . $cod . ' · ' . $op . ': ' . $ex->getMessage());
        flash('error', $ex instanceof RuntimeException ? $ex->getMessage() : 'No se pudo completar la operación en ' . $amb['etiqueta'] . '. Revise el registro de errores.');
    }
    terminar_formulario($volver);
}

if ($accion === 'ambientes') {
    $estados = [];
    foreach (Ambientes::lista() as $k => $a) {
        $estados[$k] = Ambientes::estado($k);
    }
    view('consola/ambientes', $vistaBase + [
        'tituloPagina' => 'Ambientes y base de datos', 'yo' => $yo, 'ambientes' => Ambientes::lista(), 'estados' => $estados,
        'activo' => Ambientes::activo(), 'scripts' => Ambientes::scripts(), 'avisos' => flashes(),
    ], 'layout_simple');
    exit;
}

// ------------------------------------------------------------------ panel de módulos
Acl::reset();
$historial = Db::all("SELECT accion, usuario_nombre, descripcion, ip, creado_en FROM bitacora
    WHERE ambito = 'consola' ORDER BY id DESC LIMIT 15");
$usuariosApp = Db::one('SELECT COUNT(*) total, SUM(estado = 1) activos FROM usuarios');
view('consola/modulos', $vistaBase + [
    'tituloPagina' => 'Consola de módulos', 'yo' => $yo, 'modulos' => Acl::modulos(), 'historial' => $historial,
    'usuariosApp' => $usuariosApp, 'avisos' => flashes(),
    'previo' => isset($_SESSION['acceso_previo']) ? $_SESSION['acceso_previo'] : null,
], 'layout_simple');
