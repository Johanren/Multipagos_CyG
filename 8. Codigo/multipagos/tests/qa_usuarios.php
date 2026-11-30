<?php
/**
 * Prepara cuentas de QA en la base configurada (DEV/UAT — nunca en PROD).
 *   php tests/qa_usuarios.php              crea/renueva qa_admin, qa_cajero, qa_auditor, qa_dueno
 *   php tests/qa_usuarios.php --desactivar desactiva las cuentas QA al terminar
 * Las contraseñas (aleatorias en cada corrida) quedan en storage/qa_credenciales.json,
 * carpeta bloqueada para la web.
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';

if (config('app.entorno') === 'prod') {
    fwrite(STDERR, "Las cuentas QA no se pueden crear en producción.\n");
    exit(1);
}
$archivo = APP_ROOT . '/storage/qa_credenciales.json';

if (in_array('--desactivar', $argv, true)) {
    Db::exec("UPDATE usuarios SET estado = 0 WHERE usuario LIKE 'qa\\_%'");
    Db::exec("UPDATE consola_usuarios SET estado = 0 WHERE usuario LIKE 'qa\\_%'");
    @unlink($archivo);
    echo "Cuentas QA desactivadas.\n";
    exit(0);
}

$cuentas = [
    'qa_admin'   => ['usuarios', 1, 'QA Administradora'],
    'qa_cajero'  => ['usuarios', 2, 'QA Cajero'],
    'qa_auditor' => ['usuarios', 3, 'QA Auditoría'],
    'qa_bloqueo' => ['usuarios', 2, 'QA Bloqueo'],
    'qa_dueno'   => ['consola_usuarios', null, 'QA Propietario'],
];
$creds = [];
foreach ($cuentas as $usuario => $c) {
    list($tabla, $rol, $nombre) = $c;
    $clave = Auth::claveTemporal(18);
    $hash = Auth::hash($clave);
    $id = Db::val("SELECT id FROM $tabla WHERE usuario = ?", [$usuario]);
    if ($id) {
        Db::exec("UPDATE $tabla SET password_hash = ?, estado = 1, debe_cambiar_clave = 0, intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = ?", [$hash, $id]);
        if ($rol) {
            Db::exec('UPDATE usuarios SET rol_id = ? WHERE id = ?', [$rol, $id]);
        }
    } elseif ($rol) {
        Db::exec('INSERT INTO usuarios (usuario, nombre, password_hash, rol_id, debe_cambiar_clave) VALUES (?, ?, ?, ?, 0)', [$usuario, $nombre, $hash, $rol]);
    } else {
        Db::exec('INSERT INTO consola_usuarios (usuario, nombre, password_hash, debe_cambiar_clave) VALUES (?, ?, ?, 0)', [$usuario, $nombre, $hash]);
    }
    $creds[$usuario] = $clave;
}
// Limpia intentos fallidos del equipo local para que las pruebas no se bloqueen entre corridas
Db::exec("DELETE FROM login_intentos WHERE ip IN ('127.0.0.1', '::1')");
Db::exec('UPDATE modulos SET habilitado = 1');
file_put_contents($archivo, json_encode($creds, JSON_PRETTY_PRINT), LOCK_EX);
echo "Cuentas QA listas (" . implode(', ', array_keys($creds)) . "). Credenciales en storage/qa_credenciales.json\n";
