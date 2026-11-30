<?php
/**
 * Multipagos C&G — controlador frontal de la operación.
 */
require __DIR__ . '/app/bootstrap.php';

enviar_encabezados_seguridad();
header('Content-Type: text/html; charset=UTF-8');

$metodo = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
if (!in_array($metodo, ['GET', 'POST', 'HEAD'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');
    exit;
}

Session::start('app');

$rutas = require __DIR__ . '/app/routes.php';
$ruta = isset($_GET['r']) && is_string($_GET['r']) ? $_GET['r'] : '';
if ($ruta === '') {
    $ruta = Auth::user() ? 'inicio' : 'login';
}
if (!preg_match('#^[a-z/]{1,40}$#', $ruta) || !isset($rutas[$ruta])) {
    abort(404, 'La dirección solicitada no existe.');
}
$def = $rutas[$ruta];

if (empty($def['publica'])) {
    $usuario = Auth::user();
    if (!$usuario) {
        if (!empty($_SESSION['_motivo_cierre'])) {
            $motivos = ['inactividad' => 'Su sesión se cerró por inactividad.', 'expirada' => 'Su sesión alcanzó el tiempo máximo y se cerró.',
                'huella' => 'Su sesión se cerró por seguridad (cambio de navegador).',
                'ambiente' => 'Su sesión se cerró porque el sistema cambió de ambiente. Ingrese de nuevo.'];
            flash('aviso', isset($motivos[$_SESSION['_motivo_cierre']]) ? $motivos[$_SESSION['_motivo_cierre']] : 'Su sesión se cerró.');
            unset($_SESSION['_motivo_cierre']);
        }
        redirect(url('login'));
    }
    // Contraseña temporal: obligatorio cambiarla antes de continuar.
    if ((int) $usuario['debe_cambiar_clave'] === 1 && !in_array($ruta, ['clave', 'salir'], true)) {
        redirect(url('clave'));
    }
    if (!empty($def['modulo'])) {
        Acl::exigir($def['modulo'], 'ver');
    }
}

$GLOBALS['RUTA_ACTUAL'] = $ruta;
require __DIR__ . '/app/pages/' . $def['archivo'];
