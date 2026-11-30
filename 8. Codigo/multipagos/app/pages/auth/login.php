<?php
if (Auth::user()) {
    redirect(url('inicio'));
}

$error = '';
$usuario = '';

if (is_post()) {
    $r = Csrf::verificar();
    $usuario = mb_substr(post('usuario'), 0, 40);
    $clave = isset($_POST['clave']) && is_string($_POST['clave']) ? $_POST['clave'] : '';
    if ($r === 'csrf') {
        $error = 'La página estuvo abierta demasiado tiempo. Intente de nuevo.';
    } elseif ($usuario === '' || $clave === '') {
        $error = 'Ingrese usuario y contraseña.';
    } else {
        $res = Auth::intentar('app', $usuario, $clave);
        if ($res['ok']) {
            redirect(url(Auth::user()['debe_cambiar_clave'] ? 'clave' : 'inicio'));
        }
        $error = $res['error'];
        // Pausa progresiva: frena ataques automatizados sin afectar al usuario normal.
        usleep(random_int(250000, 600000));
    }
}

view('auth/login', ['error' => $error, 'usuario' => $usuario, 'avisos' => flashes(), 'tituloPagina' => 'Ingresar'],
    'layout_simple');
