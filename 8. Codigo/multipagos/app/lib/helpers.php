<?php
/**
 * Funciones de apoyo generales.
 */

function config($clave, $defecto = null)
{
    $valor = $GLOBALS['APP_CONFIG'];
    foreach (explode('.', $clave) as $parte) {
        if (!is_array($valor) || !array_key_exists($parte, $valor)) {
            return $defecto;
        }
        $valor = $valor[$parte];
    }
    return $valor;
}

/** Escapa texto para HTML (usar SIEMPRE al imprimir datos). */
function e($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URL base de la aplicación (ruta codificada, sin barra final). */
/** Dirección base de la aplicación en el ambiente de esta solicitud (…/multipagos, …/multipagos/qa o …/multipagos/dev). */
function base_url()
{
    return Ambientes::url();
}

function url($ruta = '', array $params = [])
{
    if ($ruta !== '') {
        $params = ['r' => $ruta] + $params;
    }
    $qs = $params ? '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986) : '';
    return base_url() . '/index.php' . $qs;
}

function consola_url($accion = '', array $params = [])
{
    if ($accion !== '') {
        $params = ['a' => $accion] + $params;
    }
    $qs = $params ? '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986) : '';
    return base_url() . '/consola/index.php' . $qs;
}

function asset($ruta)
{
    $archivo = APP_ROOT . '/assets/' . $ruta;
    $v = is_file($archivo) ? filemtime($archivo) : 1;
    // Los recursos estáticos se sirven desde la carpeta real (son los mismos en los tres ambientes)
    return Ambientes::baseReal() . '/assets/' . $ruta . '?v=' . $v;
}

/** ¿La solicitud viene de un formulario en ventana modal? (solo afecta la presentación) */
function es_modal()
{
    return isset($_SERVER['HTTP_X_MODAL']) && $_SERVER['HTTP_X_MODAL'] === '1';
}

/**
 * Termina un formulario guardado con éxito: en modal responde JSON con los
 * avisos; en página completa redirige (patrón POST-redirect-GET).
 */
/**
 * Termina un formulario guardado. En la ventana emergente responde JSON: con $quedarse la ventana
 * se cierra y la pantalla de fondo se actualiza en el mismo lugar (se ve el cambio sin cambiar de
 * página); si no, la ventana abre $destino. Sin ventana, redirige a $destino.
 */
function terminar_formulario($destino, $quedarse = false)
{
    if (es_modal()) {
        header('Content-Type: application/json; charset=UTF-8');
        // $quedarse: al editar, la ventana sigue abierta en el mismo formulario, ya con los datos
        // guardados y el historial actualizado; al crear, la ventana se cierra y la lista se refresca.
        $r = ['ok' => true, 'avisos' => flashes(), 'destino' => $quedarse ? null : $destino];
        if ($quedarse && get('a') === 'editar' && get_int('id', 0) > 0) {
            $r['destino'] = url(get('r'), ['a' => 'editar', 'id' => get_int('id', 0)]);
            $r['quedarse'] = true;
        }
        echo json_encode($r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    redirect($destino);
}

function redirect($destino)
{
    header('Location: ' . $destino, true, 303);
    exit;
}

function is_post()
{
    return isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST';
}

/** Lee un valor de texto de POST, recortado y sin caracteres de control. */
function post($clave, $defecto = '')
{
    if (!isset($_POST[$clave]) || is_array($_POST[$clave])) {
        return $defecto;
    }
    return limpiar_texto($_POST[$clave]);
}

function get($clave, $defecto = '')
{
    if (!isset($_GET[$clave]) || is_array($_GET[$clave])) {
        return $defecto;
    }
    return limpiar_texto($_GET[$clave]);
}

function get_int($clave, $defecto = 0)
{
    $v = get($clave, '');
    return ctype_digit($v) && strlen($v) <= 10 ? (int) $v : $defecto;
}

function limpiar_texto($valor)
{
    $valor = (string) $valor;
    if (!mb_check_encoding($valor, 'UTF-8')) {
        return '';
    }
    // Quita caracteres de control (excepto salto de línea y tabulación)
    $valor = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $valor);
    return trim($valor);
}

function largo($texto)
{
    return mb_strlen((string) $texto, 'UTF-8');
}

/** Formato COP: $1.234.567 */
function money($valor)
{
    $valor = (int) $valor;
    return ($valor < 0 ? '-$' : '$') . number_format(abs($valor), 0, ',', '.');
}

function numero($valor)
{
    return number_format((int) $valor, 0, ',', '.');
}

/**
 * Convierte "$1.234.567" o "1234567" a entero. Devuelve null si el texto
 * contiene algo distinto de dígitos, puntos, espacios o el signo $.
 */
function parse_money($texto)
{
    $texto = trim((string) $texto);
    if ($texto === '') {
        return 0;
    }
    if (!preg_match('/^\$?\s*[0-9][0-9.\s]*$/', $texto)) {
        return null;
    }
    $digitos = preg_replace('/\D/', '', $texto);
    if ($digitos === '' || strlen($digitos) > 10) {
        return null;
    }
    $n = (int) $digitos;
    return $n > 2000000000 ? null : $n;
}

/** Entero no negativo desde texto; null si no es válido. */
function parse_entero($texto, $max = 1000000)
{
    $texto = trim((string) $texto);
    if ($texto === '') {
        return 0;
    }
    if (!ctype_digit($texto) || strlen($texto) > 9) {
        return null;
    }
    $n = (int) $texto;
    return $n > $max ? null : $n;
}

function ahora()
{
    return date('Y-m-d H:i:s');
}

function fecha_corta($fecha)
{
    if (!$fecha) {
        return '—';
    }
    return date('d/m/Y H:i', strtotime($fecha));
}

function fecha_larga($ts = null)
{
    $ts = $ts ?: time();
    $dias = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
    $meses = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto',
        'septiembre', 'octubre', 'noviembre', 'diciembre'];
    return $dias[(int) date('w', $ts)] . ', ' . date('j', $ts) . ' de ' . $meses[(int) date('n', $ts)] . ' de ' . date('Y', $ts);
}

function flash($tipo, $mensaje)
{
    $_SESSION['_flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

function flashes()
{
    $f = isset($_SESSION['_flash']) ? $_SESSION['_flash'] : [];
    unset($_SESSION['_flash']);
    return $f;
}

function iniciales($nombre)
{
    $partes = preg_split('/\s+/', trim((string) $nombre));
    $ini = '';
    foreach (array_slice($partes, 0, 2) as $p) {
        $ini .= mb_strtoupper(mb_substr($p, 0, 1, 'UTF-8'), 'UTF-8');
    }
    return $ini ?: '?';
}

/** IP del cliente; solo confía en X-Forwarded-For si viene de un proxy configurado. */
function client_ip()
{
    $remota = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
    $proxies = config('seguridad.proxies_confiables', []);
    if ($proxies && in_array($remota, $proxies, true) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $lista = array_map('trim', explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']));
        $ip = $lista[0];
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
    }
    return filter_var($remota, FILTER_VALIDATE_IP) ? $remota : '0.0.0.0';
}

function user_agent()
{
    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
    return mb_substr(limpiar_texto($ua), 0, 255, 'UTF-8');
}

function es_https()
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
        || config('seguridad.forzar_https');
}

/** Renderiza una vista dentro del layout indicado. */
function view($vista, array $datos = [], $layout = 'layout')
{
    if (es_modal() && $layout !== null) {
        $layout = null;
    }
    extract($datos, EXTR_SKIP);
    ob_start();
    require APP_ROOT . '/app/views/' . $vista . '.php';
    $contenido = ob_get_clean();
    if ($layout !== null) {
        // ?exportar=xlsx en un listado con botón de Excel: se descarga en lugar de mostrarse
        Exportar::responder($contenido, isset($tituloPagina) ? $tituloPagina : '', isset($subtitulo) ? $subtitulo : '');
    }
    if ($layout === null) {
        echo $contenido;
        return;
    }
    require APP_ROOT . '/app/views/' . $layout . '.php';
}

function abort($codigo, $mensaje = '', $titulo = null)
{
    http_response_code($codigo);
    $titulos = [403 => 'Acceso restringido', 404 => 'Página no encontrada',
        423 => 'Módulo apagado', 429 => 'Demasiadas solicitudes', 500 => 'Error interno'];
    if ($titulo === null) {
        $titulo = isset($titulos[$codigo]) ? $titulos[$codigo] : 'Error';
    }
    $consola = Session::ambito() === 'consola';
    $logueado = !$consola && session_status() === PHP_SESSION_ACTIVE && Auth::user() !== null
        && empty(Auth::user()['debe_cambiar_clave']);
    view('error', ['codigo' => $codigo, 'titulo' => $titulo, 'mensaje' => $mensaje, 'tituloPagina' => $titulo,
        'enLayout' => $logueado, 'volver' => $consola ? consola_url() : url(),
        'hoja' => $consola ? 'css/consola.css' : 'css/app.css', 'claseCuerpo' => $consola ? 'consola simple' : 'simple'],
        $logueado ? 'layout' : 'layout_simple');
    exit;
}

/** Ícono SVG en línea (trazos estilo línea). */
function icon($nombre, $clase = 'ico')
{
    static $p = [
        'home'    => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20h14V9.5"/><path d="M10 20v-6h4v6"/>',
        'sliders' => '<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>',
        'wallet'  => '<path d="M3 7a2 2 0 0 1 2-2h12v4"/><path d="M3 7v11a2 2 0 0 0 2 2h15V9H5a2 2 0 0 1-2-2Z"/><circle cx="16" cy="14.5" r="1.2"/>',
        'bag'     => '<path d="M5 8h14l-1 12H6L5 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
        'boxes'   => '<path d="M3 8l9-5 9 5-9 5-9-5Z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/>',
        'chart'   => '<path d="M4 20V4"/><path d="M4 20h16"/><path d="M8 16v-5M12 16V8M16 16v-3"/>',
        'cash'    => '<rect x="2.5" y="6" width="19" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 9v.01M18 15v.01"/>',
        'scale'   => '<path d="M12 4v16M7 20h10"/><path d="M5 8h14"/><path d="M5 8l-3 6a3 3 0 0 0 6 0L5 8ZM19 8l-3 6a3 3 0 0 0 6 0l-3-6Z"/>',
        'shield'  => '<path d="M12 3 4 6v6c0 4.5 3.4 8.3 8 9 4.6-.7 8-4.5 8-9V6l-8-3Z"/><path d="m9 12 2 2 4-4"/>',
        'users'   => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/>',
        'key'     => '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M17 6l2 2M15 8l2 2"/>',
        'list'    => '<path d="M9 6h11M9 12h11M9 18h11"/><path d="M4 6h.01M4 12h.01M4 18h.01"/>',
        'tag'     => '<path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9-9-9Z"/><circle cx="8" cy="8" r="1.5"/>',
        'plus'    => '<path d="M12 5v14M5 12h14"/>',
        'edit'    => '<path d="M4 20h4L19 9l-4-4L4 16v4Z"/><path d="m13.5 6.5 4 4"/>',
        'eye'     => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'search'  => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'logout'  => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 17l-5-5 5-5M5 12h11"/>',
        'alert'   => '<path d="M12 3 2 20h20L12 3Z"/><path d="M12 10v4M12 17h.01"/>',
        'check'   => '<path d="m5 12 5 5L20 7"/>',
        'x'       => '<path d="M6 6l12 12M18 6 6 18"/>',
        'ban'     => '<circle cx="12" cy="12" r="9"/><path d="M5.7 5.7l12.6 12.6"/>',
        'power'   => '<path d="M12 3v9"/><path d="M6.3 6.3a8 8 0 1 0 11.4 0"/>',
        'lock'    => '<rect x="4.5" y="10.5" width="15" height="10" rx="2"/><path d="M8 10.5V7a4 4 0 0 1 8 0v3.5"/>',
        'unlock'  => '<rect x="4.5" y="10.5" width="15" height="10" rx="2"/><path d="M8 10.5V7a4 4 0 0 1 7.7-1.5"/>',
        'clock'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'menu'    => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'arrow'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'back'    => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        'refresh' => '<path d="M20 11a8 8 0 0 0-14.6-4.5L4 8"/><path d="M4 4v4h4"/><path d="M4 13a8 8 0 0 0 14.6 4.5L20 16"/><path d="M20 20v-4h-4"/>',
        'copy'    => '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V5a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h3"/>',
        'grid'    => '<rect x="4" y="4" width="7" height="7" rx="1"/><rect x="13" y="4" width="7" height="7" rx="1"/><rect x="4" y="13" width="7" height="7" rx="1"/><rect x="13" y="13" width="7" height="7" rx="1"/>',
        'printer' => '<path d="M7 9V3h10v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M7 14h10v7H7z"/>',
        'filter'  => '<path d="M3 5h18l-7 8v6l-4 2v-8L3 5Z"/>',
    ];
    $d = isset($p[$nombre]) ? $p[$nombre] : $p['grid'];
    return '<svg class="' . e($clase) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $d . '</svg>';
}

/** Escribe en el log de la aplicación (storage/logs). */
function app_log($nivel, $mensaje, array $contexto = [])
{
    $dir = APP_ROOT . '/storage/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $linea = '[' . date('Y-m-d H:i:s') . '] ' . strtoupper($nivel) . ' ' . $mensaje
        . ($contexto ? ' ' . json_encode($contexto, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '') . PHP_EOL;
    @file_put_contents($dir . '/app-' . date('Y-m-d') . '.log', $linea, FILE_APPEND | LOCK_EX);
}

/** Catálogo de acciones de la bitácora (código => etiqueta). */
function acciones_bitacora()
{
    return accion_etiqueta(null);
}

/** Etiqueta legible para las acciones de la bitácora. */
function accion_etiqueta($accion)
{
    static $m = [
        'login' => 'Inicio de sesión', 'logout' => 'Cierre de sesión', 'login_fallido' => 'Acceso fallido',
        'login_inactivo' => 'Acceso de usuario inactivo', 'login_bloqueado_ip' => 'IP bloqueada',
        'cuenta_bloqueada' => 'Cuenta bloqueada', 'clave_cambiada' => 'Cambio de contraseña',
        'clave_fallida' => 'Cambio de contraseña fallido', 'clave_restablecida' => 'Contraseña restablecida',
        'crear' => 'Creación', 'editar' => 'Edición', 'activar' => 'Activación', 'desactivar' => 'Desactivación',
        'desbloquear' => 'Desbloqueo', 'permisos' => 'Cambio de permisos', 'acceso_denegado' => 'Acceso denegado',
        'csrf_rechazado' => 'Solicitud rechazada', 'modulo_encendido' => 'Módulo encendido',
        'modulo_apagado' => 'Módulo apagado', 'ip_no_permitida' => 'IP no permitida',
        'ambiente_instalado' => 'Ambiente instalado', 'ambiente_actualizado' => 'Base de datos actualizada',
        'ambiente_activado' => 'Cambio de ambiente', 'ambiente_restablecido' => 'Ambiente restablecido',
        'registrar' => 'Registro de servicio', 'venta' => 'Venta de artículo', 'entrada' => 'Entrada de inventario',
        'salida' => 'Salida / ajuste de inventario', 'duplicado_confirmado' => 'Duplicado confirmado',
        'arqueo' => 'Arqueo de caja', 'exportar' => 'Exportación a Excel', 'anular' => 'Anulación', 'eliminar' => 'Eliminación',
    ];
    if ($accion === null) {
        return $m;
    }
    return isset($m[$accion]) ? $m[$accion] : ucfirst(str_replace('_', ' ', $accion));
}

/** Tono visual de la acción (para la bitácora). */
function accion_tono($accion)
{
    if (in_array($accion, ['login_fallido', 'cuenta_bloqueada', 'login_bloqueado_ip', 'acceso_denegado', 'csrf_rechazado',
        'clave_fallida', 'login_inactivo', 'modulo_apagado', 'ip_no_permitida', 'desactivar', 'anular', 'eliminar'], true)) {
        return 'rojo';
    }
    if (in_array($accion, ['crear', 'activar', 'modulo_encendido', 'desbloquear', 'registrar', 'venta', 'entrada', 'arqueo'], true)) {
        return 'verde';
    }
    if (in_array($accion, ['editar', 'permisos', 'clave_cambiada', 'clave_restablecida', 'salida', 'duplicado_confirmado', 'exportar'], true)) {
        return 'azul';
    }
    return 'gris';
}

/** Hace relativo un instante: "hace 5 min". */
function hace($fecha)
{
    $s = time() - strtotime($fecha);
    if ($s < 60) {
        return 'hace un momento';
    }
    if ($s < 3600) {
        return 'hace ' . floor($s / 60) . ' min';
    }
    if ($s < 86400) {
        return 'hace ' . floor($s / 3600) . ' h';
    }
    return fecha_corta($fecha);
}

/** Estado de stock frente al mínimo: [clase, texto] */
function estado_stock($actual, $minimo)
{
    $actual = (int) $actual;
    $minimo = (int) $minimo;
    if ($actual < $minimo) {
        return ['rojo', 'Reponer'];
    }
    if ($actual === $minimo) {
        return ['ambar', 'En mínimo'];
    }
    return ['verde', 'Disponible'];
}

/** Cantidades de registros por página que se pueden escoger (incluye siempre la cantidad por defecto). */
function opciones_por_pagina($defecto)
{
    $o = [5, 10, 15, 20, 30, 50];
    if (!in_array((int) $defecto, $o, true)) {
        $o[] = (int) $defecto;
        sort($o);
    }
    return $o;
}

/*
 * Cantidad de registros por página recordada por módulo y por usuario (solicitud del 05/12/2026).
 * Cada módulo guarda su propia cantidad (p. ej. Servicios 10, Productos 20, Arqueo 30); se
 * conserva al cambiar de módulo, al cerrar sesión y al volver a ingresar, hasta que se cambie.
 * Se guarda en una cookie del navegador por usuario («mp_pag_<id>»), con la forma
 * «parametrizacion/productos=20&arqueo/historico=30»; solo se aceptan las opciones válidas.
 */
function pref_pag_cookie()
{
    $u = Auth::user();
    return $u ? 'mp_pag_' . (int) $u['id'] : '';
}

function pref_pag_leer()
{
    $nombre = pref_pag_cookie();
    $v = [];
    if ($nombre !== '' && isset($_COOKIE[$nombre]) && is_string($_COOKIE[$nombre]) && strlen($_COOKIE[$nombre]) <= 2000) {
        parse_str($_COOKIE[$nombre], $v);
    }
    return is_array($v) ? $v : [];
}

/** Cantidad guardada para el módulo actual, o 0 si no hay. */
function pref_pag_obtener($ruta = null)
{
    $v = pref_pag_leer();
    $ruta = $ruta === null ? get('r') : $ruta;
    return isset($v[$ruta]) && is_string($v[$ruta]) && ctype_digit($v[$ruta]) ? (int) $v[$ruta] : 0;
}

function pref_pag_guardar($n, $ruta = null)
{
    $nombre = pref_pag_cookie();
    $ruta = $ruta === null ? get('r') : $ruta;
    if ($nombre === '' || $ruta === '' || headers_sent()) {
        return;
    }
    $v = pref_pag_leer();
    if (isset($v[$ruta]) && (string) $v[$ruta] === (string) (int) $n) {
        return;
    }
    $v[$ruta] = (string) (int) $n;
    $valor = http_build_query($v, '', '&', PHP_QUERY_RFC3986);
    $_COOKIE[$nombre] = $valor;
    $p = session_get_cookie_params();
    setcookie($nombre, $valor, ['expires' => time() + 365 * 86400, 'path' => pref_pag_ruta_cookie(),
        'secure' => $p['secure'], 'httponly' => false, 'samesite' => 'Lax']);
}

/** Ruta de la cookie: la del ambiente (dev, qa o producción), para que no se mezclen. */
function pref_pag_ruta_cookie()
{
    $ruta = parse_url(base_url(), PHP_URL_PATH);
    return rtrim($ruta ?: '', '/') . '/';
}

/**
 * Registros por página del módulo: la cantidad pedida en la URL (?n=), que además se guarda;
 * si no hay, la última que el usuario dejó en este módulo; si no, el valor por defecto.
 */
function por_pagina($defecto = null)
{
    $defecto = $defecto === null ? (int) config('paginacion') : (int) $defecto;
    $opciones = opciones_por_pagina($defecto);
    $n = get_int('n', 0);
    if (in_array($n, $opciones, true)) {
        pref_pag_guardar($n);
        return $n;
    }
    $g = pref_pag_obtener();
    return in_array($g, $opciones, true) ? $g : $defecto;
}

/** Lista desplegable «Mostrar N por página». */
function selector_por_pagina(array $opciones, $actual, $atributo, $nombre = '')
{
    $h = '<label class="por-pagina">Mostrar <select ' . $atributo . ($nombre !== '' ? ' name="' . e($nombre) . '"' : '')
        . ' aria-label="Registros por página">';
    foreach ($opciones as $o) {
        $h .= '<option value="' . (int) $o . '"' . ((int) $o === (int) $actual ? ' selected' : '') . '>' . (int) $o . '</option>';
    }
    return $h . '</select> por página</label>';
}

/** Paginador. $p = resultado de Db::paginar; $defecto = registros por página cuando no se escoge otra cantidad. */
function paginador(array $p, $ruta, array $filtros, $defecto = null)
{
    $n = (int) $p['por_pagina'];
    $defecto = $defecto === null ? (int) config('paginacion') : (int) $defecto;
    unset($filtros['n']); // la cantidad queda guardada para el módulo: no hace falta en los enlaces
    // Formulario GET con los filtros actuales: al escoger otra cantidad vuelve a la página 1
    $ocultos = '<input type="hidden" name="r" value="' . e($ruta) . '">';
    foreach ($filtros as $k => $v) {
        if ($k !== 'n' && $k !== 'p' && is_scalar($v)) {
            $ocultos .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
        }
    }
    $selector = '<form class="pag-izq" method="get" action="' . e(base_url() . '/index.php') . '">' . $ocultos
        . selector_por_pagina(opciones_por_pagina($defecto), $n, 'data-auto-enviar', 'n')
        . '<noscript><button class="btn btn-sec" type="submit">Aplicar</button></noscript>';
    $total = (int) $p['total'];
    $pag = (int) $p['pagina'];
    $paginas = max(1, (int) $p['paginas']);
    $desde = $total ? ($pag - 1) * $n + 1 : 0;
    $info = ($total ? numero($desde) . '–' . numero(min($total, $pag * $n)) . ' de ' . numero($total) : '0 registros')
        . ' · página ' . numero($pag) . ' de ' . numero($paginas);
    $enlace = function ($txt, $i, $etq = '') use ($ruta, $filtros, $pag, $paginas) {
        if ($i < 1 || $i > $paginas) {
            return '<span class="deshab" aria-hidden="true">' . $txt . '</span>';
        }
        if ($i === $pag && $etq === '') {
            return '<span class="actual" aria-current="page">' . $txt . '</span>';
        }
        return '<a href="' . e(url($ruta, ['p' => $i] + $filtros)) . '"' . ($etq !== '' ? ' aria-label="' . e($etq) . '"' : '') . '>' . $txt . '</a>';
    };
    $h = '<nav class="paginador" aria-label="Paginación">' . $selector . '<span>' . $info . '</span></form><div>';
    $h .= $enlace('‹', $pag - 1, 'Página anterior');
    $ini = max(1, $pag - 2);
    $fin = min($paginas, $pag + 2);
    if ($ini > 1) {
        $h .= $enlace('1', 1) . ($ini > 2 ? '<span class="puntos">…</span>' : '');
    }
    for ($i = $ini; $i <= $fin; $i++) {
        $h .= $enlace(numero($i), $i);
    }
    if ($fin < $paginas) {
        $h .= ($fin < $paginas - 1 ? '<span class="puntos">…</span>' : '') . $enlace(numero($paginas), $paginas);
    }
    $h .= $enlace('›', $pag + 1, 'Página siguiente');
    return $h . '</div></nav>';
}

/** Clase de error para un campo y mensaje. */
function err_clase(array $errores, $campo)
{
    return isset($errores[$campo]) ? ' con-error' : '';
}

function err_msg(array $errores, $campo)
{
    return isset($errores[$campo]) ? '<small class="error-campo">' . e($errores[$campo]) . '</small>' : '';
}

function codigo_servicio($id)
{
    return str_pad((string) (int) $id, 4, '0', STR_PAD_LEFT);
}

/** Últimos cambios de un registro según la bitácora (panel «Historial de cambios» de ver y editar). */
function historial_registro($entidad, $id, $limite = 10)
{
    return Db::all('SELECT accion, usuario_nombre, descripcion, detalle, creado_en FROM bitacora
        WHERE entidad = ? AND entidad_id = ? ORDER BY id DESC LIMIT ' . (int) $limite, [(string) $entidad, (string) $id]);
}

/** Códigos separados por coma («3,5,8») → lista de enteros positivos sin repetir (máximo 50). */
function ids_csv($texto)
{
    $ids = [];
    foreach (explode(',', (string) $texto) as $x) {
        $x = trim($x);
        if ($x !== '' && ctype_digit($x) && strlen($x) <= 10 && (int) $x > 0) {
            $ids[(int) $x] = (int) $x;
        }
    }
    return array_slice(array_values($ids), 0, 50);
}

/** Nombre de una categoría por su código (para el historial); se consulta una sola vez por solicitud. */
function nombre_categoria($id)
{
    static $nombres = null;
    if ($nombres === null) {
        $nombres = array_column(Db::all('SELECT id, nombre FROM categorias'), 'nombre', 'id');
    }
    return isset($nombres[(int) $id]) ? $nombres[(int) $id] : (string) $id;
}

/** Condición SQL «columna IN (?, ?, …)» para una lista de códigos; agrega los parámetros. */
function sql_en($columna, array $ids, array &$params)
{
    foreach ($ids as $i) {
        $params[] = (int) $i;
    }
    return $columna . ' IN (' . implode(', ', array_fill(0, count($ids), '?')) . ')';
}

/**
 * Filtro de categorías que acepta una o varias separadas por coma («Llaveros, Gorras»).
 * Sin JavaScript se comporta como una lista normal de una sola categoría.
 */
function filtro_categorias(array $categorias, $seleccion)
{
    return filtro_varios('categoria', 'Categorías', 'Todas las categorías', array_column($categorias, 'nombre', 'id'), ids_csv($seleccion));
}

/**
 * Campo de filtro donde se escogen una o varias opciones separadas por coma («Billetes, Monedas»).
 * $opciones = [valor => texto]; los valores viajan juntos separados por coma en el parámetro $nombre.
 */
function filtro_varios($nombre, $etiqueta, $todos, array $opciones, array $seleccion)
{
    $h = '<label class="campo"><span>' . e($etiqueta) . ' <small class="etq-ayuda">· varias con coma</small></span><select name="' . e($nombre) . '" data-autocompletar="' . e($todos)
        . '" data-varios="' . e(implode(',', $seleccion)) . '"><option value="">' . e($todos) . '</option>';
    foreach ($opciones as $valor => $texto) {
        $h .= '<option value="' . e($valor) . '"' . ($seleccion && (string) $valor === (string) $seleccion[0] ? ' selected' : '') . '>' . e($texto) . '</option>';
    }
    return $h . '</select></label>';
}

/** Valores separados por coma, solo los permitidos y sin repetir («Billetes,Monedas» → ['Billetes', 'Monedas']). */
function valores_csv($texto, array $permitidos)
{
    $r = [];
    foreach (explode(',', (string) $texto) as $x) {
        $x = trim($x);
        if (in_array($x, $permitidos, true) && !in_array($x, $r, true)) {
            $r[] = $x;
        }
    }
    return $r;
}

/** Condición SQL «columna IN (?, ?, …)» para valores de texto; agrega los parámetros. */
function sql_en_texto($columna, array $valores, array &$params)
{
    foreach ($valores as $v) {
        $params[] = (string) $v;
    }
    return $columna . ' IN (' . implode(', ', array_fill(0, count($valores), '?')) . ')';
}
