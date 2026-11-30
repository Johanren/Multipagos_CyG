<?php
$u = Auth::user();
$forzado = (int) $u['debe_cambiar_clave'] === 1;
$errores = [];

if (is_post()) {
    Csrf::exigir(url('clave'));
    $actual = isset($_POST['actual']) && is_string($_POST['actual']) ? $_POST['actual'] : '';
    $nueva = isset($_POST['nueva']) && is_string($_POST['nueva']) ? $_POST['nueva'] : '';
    $confirma = isset($_POST['confirma']) && is_string($_POST['confirma']) ? $_POST['confirma'] : '';

    if (!Auth::verificarClaveActual('app', $u['id'], $actual)) {
        $errores['actual'] = 'La contraseña actual no es correcta.';
        Audit::log('clave_fallida', 'seguridad', 'usuario', $u['id'], 'Intento de cambio de contraseña con clave actual errada');
    }
    $politica = Auth::validarClave($nueva, $u['usuario'], 'app');
    if ($politica) {
        $errores['nueva'] = implode(' ', $politica);
    } elseif (hash_equals($actual, $nueva)) {
        $errores['nueva'] = 'La nueva contraseña debe ser distinta de la actual.';
    }
    if (!isset($errores['nueva']) && !hash_equals($nueva, $confirma)) {
        $errores['confirma'] = 'La confirmación no coincide.';
    }

    if (!$errores) {
        Auth::cambiarClave('app', $u['id'], $nueva);
        Audit::log('clave_cambiada', 'seguridad', 'usuario', $u['id'], 'El usuario cambió su contraseña');
        flash('exito', 'Contraseña actualizada. Úsela desde su próximo ingreso.');
        redirect(url('inicio'));
    }
}

$vista = ['errores' => $errores, 'forzado' => $forzado, 'tituloPagina' => 'Cambiar contraseña',
    'subtitulo' => 'Seguridad de su cuenta', 'minimo' => config('seguridad.app.clave_min')];
if ($forzado) {
    view('auth/clave', $vista + ['avisos' => flashes()], 'layout_simple');
} else {
    view('auth/clave', $vista + ['avisos' => []]);
}
