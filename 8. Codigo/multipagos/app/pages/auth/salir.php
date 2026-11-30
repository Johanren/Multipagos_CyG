<?php
// Cerrar sesión solo por POST con token CSRF (evita cierres forzados por enlaces ajenos).
if (!is_post()) {
    redirect(url('inicio'));
}
if (Csrf::verificar() === 'csrf') {
    abort(403, 'La solicitud no pudo validarse. Recargue la página e intente de nuevo.', 'Formulario vencido');
}
Auth::salir();
Session::start('app');
flash('exito', 'Sesión cerrada correctamente.');
redirect(url('login'));
