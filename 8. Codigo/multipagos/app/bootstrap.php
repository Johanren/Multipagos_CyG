<?php
/**
 * Arranque común para la operación, la consola, el instalador y las pruebas.
 */
define('APP_ROOT', dirname(__DIR__));

$GLOBALS['APP_CONFIG'] = require __DIR__ . '/config.php';

require __DIR__ . '/lib/helpers.php';
require __DIR__ . '/lib/Db.php';
require __DIR__ . '/lib/Orden.php';
require __DIR__ . '/lib/Exportar.php';
require __DIR__ . '/lib/Plataformas.php';
require __DIR__ . '/lib/Anulacion.php';
require __DIR__ . '/lib/Ambientes.php';
require __DIR__ . '/lib/Session.php';
require __DIR__ . '/lib/Csrf.php';
require __DIR__ . '/lib/Auth.php';
require __DIR__ . '/lib/Audit.php';
require __DIR__ . '/lib/Acl.php';
require __DIR__ . '/lib/Validator.php';
require __DIR__ . '/lib/Catalogo.php';
require __DIR__ . '/lib/Bloques.php';
require __DIR__ . '/lib/Tarifa.php';
require __DIR__ . '/lib/Inventario.php';
require __DIR__ . '/lib/Operacion.php';
require __DIR__ . '/lib/Consolidado.php';
require __DIR__ . '/lib/Arqueo.php';
require __DIR__ . '/lib/Pyg.php';
require __DIR__ . '/lib/Reportes.php';
require __DIR__ . '/lib/Xlsx.php';

date_default_timezone_set(config('app.zona', 'America/Bogota'));
// Ambiente activo (DEV / QA / PROD) elegido desde la consola: define la base de datos
Ambientes::aplicar();
mb_internal_encoding('UTF-8');

$esDev = config('app.entorno') === 'dev';
error_reporting(E_ALL);
ini_set('display_errors', (PHP_SAPI === 'cli' || $esDev) ? '1' : '0');
ini_set('log_errors', '1');
ini_set('expose_php', '0');

set_error_handler(function ($nivel, $mensaje, $archivo, $linea) {
    if (!(error_reporting() & $nivel)) {
        return false;
    }
    throw new ErrorException($mensaje, 0, $nivel, $archivo, $linea);
});

if (PHP_SAPI !== 'cli') {
    set_exception_handler(function ($ex) {
        $ref = strtoupper(bin2hex(random_bytes(4)));
        app_log('error', '[' . $ref . '] ' . get_class($ex) . ': ' . $ex->getMessage(),
            ['archivo' => $ex->getFile() . ':' . $ex->getLine(), 'ruta' => isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '']);
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        // Ambiente sin instalar (sus tablas aún no existen): se explica cómo instalarlo
        if ($ex instanceof PDOException && $ex->getCode() === '42S02') {
            http_response_code(503);
            $amb = Ambientes::lista()[Ambientes::activo()];
            try {
                view('error', ['codigo' => 503, 'titulo' => 'Ambiente sin instalar', 'tituloPagina' => 'Ambiente sin instalar',
                    'mensaje' => 'El ambiente «' . $amb['etiqueta'] . '» todavía no está instalado en la base de datos. Instálelo desde la consola '
                        . 'del propietario en otro ambiente (por ejemplo ' . Ambientes::url('dev') . '/consola/ → Ambientes y base de datos → Instalar ambiente).'], 'layout_simple');
            } catch (Throwable $t) {
                echo 'Ambiente sin instalar.';
            }
            return;
        }
        http_response_code(500);
        // DEV y QA muestran el detalle técnico para diagnosticar; UAT y producción nunca
        $detalle = in_array(config('app.entorno'), ['dev', 'qa'], true)
            ? ' Detalle (' . Ambientes::lista()[Ambientes::activo()]['corto'] . '): ' . $ex->getMessage() . ' · ' . str_replace('\\', '/', substr($ex->getFile(), strlen(APP_ROOT) + 1)) . ':' . $ex->getLine()
            : '';
        try {
            view('error', ['codigo' => 500, 'titulo' => 'Algo salió mal', 'tituloPagina' => 'Error',
                'mensaje' => 'Ocurrió un error inesperado. Referencia: ' . $ref . '.' . $detalle], 'layout_simple');
        } catch (Throwable $t) {
            echo 'Error interno. Referencia: ' . e($ref);
        }
    });
}

/** Encabezados de seguridad para todas las respuestas HTML. */
function enviar_encabezados_seguridad()
{
    header_remove('X-Powered-By');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' https://fonts.googleapis.com; "
        . "font-src 'self' https://fonts.gstatic.com; img-src 'self' data:; connect-src 'self'; form-action 'self'; "
        . "frame-ancestors 'none'; base-uri 'none'; object-src 'none'");
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    header('Cross-Origin-Opener-Policy: same-origin');
    header('Cache-Control: no-store, no-cache, must-revalidate, private');
    header('Pragma: no-cache');
    header('X-Robots-Tag: noindex, nofollow');
    if (es_https()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}
