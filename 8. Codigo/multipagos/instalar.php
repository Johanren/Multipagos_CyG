<?php
/**
 * Instalador de Multipagos C&G (solo línea de comandos).
 *
 *   php instalar.php                 Crea/actualiza la base y las cuentas iniciales
 *   php instalar.php --db=otra_bd    Usa otra base de datos (p. ej. pruebas)
 *   php instalar.php --reiniciar     BORRA la base y la crea de nuevo (pide confirmación)
 *   php instalar.php --si            No pedir confirmación (uso en pruebas automatizadas)
 *
 * Ejecuta los scripts de la carpeta bd/ en orden y genera
 * contraseñas aleatorias para:
 *   - admin    (administrador de la operación)
 *   - dueno    (consola del propietario: encender/apagar módulos)
 * Las contraseñas se guardan en storage/credenciales_iniciales.txt (bloqueado
 * para la web). Léalo, guárdelo en lugar seguro y BÓRRELO.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/app/bootstrap.php';

$opts = getopt('', ['db:', 'reiniciar', 'si', 'silencioso']);
$dbNombre = isset($opts['db']) ? $opts['db'] : config('db.nombre');
$silencioso = isset($opts['silencioso']);
if (!preg_match('/^[a-z0-9_]{1,64}$/', $dbNombre)) {
    fwrite(STDERR, "Nombre de base de datos inválido.\n");
    exit(1);
}
$decir = function ($t) use ($silencioso) { if (!$silencioso) { echo $t, PHP_EOL; } };

$c = config('db');
$pdo = new PDO(sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $c['host'], $c['port']), $c['usuario'], $c['clave'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

if (isset($opts['reiniciar'])) {
    if (!isset($opts['si'])) {
        echo "Se BORRARÁ la base '$dbNombre' con todos sus datos. Escriba el nombre de la base para confirmar: ";
        if (trim(fgets(STDIN)) !== $dbNombre) {
            echo "Cancelado.\n";
            exit(1);
        }
    }
    $pdo->exec('DROP DATABASE IF EXISTS `' . $dbNombre . '`');
    $decir("Base '$dbNombre' eliminada.");
}

require __DIR__ . '/app/lib/sql.php';

$dir = config('sql_dir');
$archivos = glob($dir . DIRECTORY_SEPARATOR . '[0-9][0-9]_*.sql');
sort($archivos);
if (!$archivos) {
    fwrite(STDERR, "No se encontraron scripts SQL en: $dir\n");
    exit(1);
}
foreach ($archivos as $archivo) {
    $sql = file_get_contents($archivo);
    if ($dbNombre !== 'multipagos_cyg') {
        $sql = str_replace('multipagos_cyg', $dbNombre, $sql);
    }
    $n = 0;
    foreach (dividir_sql($sql) as $s) {
        $pdo->exec($s);
        $n++;
    }
    $decir('✔ ' . basename($archivo) . " ($n sentencias)");
}

$pdo->exec('USE `' . $dbNombre . '`');
$credenciales = [];
$crear = function ($tabla, $usuario, $nombre, $extra) use ($pdo, &$credenciales) {
    $st = $pdo->prepare("SELECT id FROM $tabla WHERE usuario = ?");
    $st->execute([$usuario]);
    if ($st->fetchColumn()) {
        return false;
    }
    $clave = Auth::claveTemporal($tabla === 'consola_usuarios' ? 18 : 14);
    $cols = 'usuario, nombre, password_hash, debe_cambiar_clave' . ($extra ? ', rol_id' : '');
    $vals = '?, ?, ?, 1' . ($extra ? ', ?' : '');
    $params = [$usuario, $nombre, Auth::hash($clave)];
    if ($extra) {
        $params[] = $extra;
    }
    $pdo->prepare("INSERT INTO $tabla ($cols) VALUES ($vals)")->execute($params);
    $credenciales[] = [$tabla === 'consola_usuarios' ? 'Consola del propietario' : 'Operación (Administrador)', $usuario, $clave];
    return true;
};
$crear('usuarios', 'admin', 'Administrador', 1);
$crear('consola_usuarios', 'dueno', 'Propietario', null);

if ($credenciales) {
    $txt = "MULTIPAGOS C&G — CREDENCIALES INICIALES (" . date('Y-m-d H:i') . ", base: $dbNombre)\n"
        . "Ambas contraseñas son temporales: el sistema pedirá cambiarlas en el primer ingreso.\n"
        . "Guarde estos datos en un lugar seguro y BORRE este archivo.\n\n";
    foreach ($credenciales as $cr) {
        $txt .= str_pad($cr[0], 28) . "usuario: {$cr[1]}    contraseña: {$cr[2]}\n";
    }
    $txt .= "\nOperación:  /8. Codigo/multipagos/\nConsola:    /8. Codigo/multipagos/consola/\n";
    $destino = APP_ROOT . '/storage/credenciales_iniciales' . ($dbNombre !== 'multipagos_cyg' ? '_' . $dbNombre : '') . '.txt';
    file_put_contents($destino, $txt, LOCK_EX);
    @chmod($destino, 0600);
    $decir("\nCuentas iniciales creadas. Credenciales en: storage/" . basename($destino));
} else {
    $decir("\nLas cuentas iniciales ya existían; no se modificaron.");
}
$decir('Instalación completa.');
