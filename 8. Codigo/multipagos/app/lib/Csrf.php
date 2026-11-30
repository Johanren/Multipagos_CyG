<?php
/**
 * Protección CSRF + token de un solo uso por formulario.
 * - El token de sesión impide envíos desde otros sitios.
 * - El token de formulario (nonce) se consume al usarse: evita el doble
 *   envío por doble clic, recarga o reintento de conexión (sección 10.1).
 */
class Csrf
{
    const MAX_NONCES = 60;

    public static function token()
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function nonce()
    {
        $n = bin2hex(random_bytes(16));
        if (!isset($_SESSION['_nonces']) || !is_array($_SESSION['_nonces'])) {
            $_SESSION['_nonces'] = [];
        }
        $_SESSION['_nonces'][$n] = time();
        if (count($_SESSION['_nonces']) > self::MAX_NONCES) {
            asort($_SESSION['_nonces']);
            $_SESSION['_nonces'] = array_slice($_SESSION['_nonces'], -self::MAX_NONCES, null, true);
        }
        return $n;
    }

    public static function field()
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">'
            . '<input type="hidden" name="_nonce" value="' . e(self::nonce()) . '">';
    }

    /**
     * Valida la solicitud POST. Devuelve:
     *  'ok' | 'csrf' (token inválido / origen ajeno) | 'duplicado' (formulario ya enviado)
     */
    public static function verificar()
    {
        $token = isset($_POST['_csrf']) && is_string($_POST['_csrf']) ? $_POST['_csrf'] : '';
        if ($token === '' || empty($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'], $token)) {
            return 'csrf';
        }
        if (!self::mismoOrigen()) {
            return 'csrf';
        }
        $nonce = isset($_POST['_nonce']) && is_string($_POST['_nonce']) ? $_POST['_nonce'] : '';
        if ($nonce === '' || !isset($_SESSION['_nonces'][$nonce])) {
            return 'duplicado';
        }
        unset($_SESSION['_nonces'][$nonce]);
        return 'ok';
    }

    /** Si el navegador envía Origin/Referer, debe coincidir con el host. */
    public static function mismoOrigen()
    {
        $host = isset($_SERVER['HTTP_HOST']) ? strtolower($_SERVER['HTTP_HOST']) : '';
        $origen = '';
        if (!empty($_SERVER['HTTP_ORIGIN'])) {
            $origen = $_SERVER['HTTP_ORIGIN'];
        } elseif (!empty($_SERVER['HTTP_REFERER'])) {
            $origen = $_SERVER['HTTP_REFERER'];
        }
        if ($origen === '' || $origen === 'null') {
            return $origen === '';
        }
        $p = parse_url($origen);
        if (!$p || empty($p['host'])) {
            return false;
        }
        $hostOrigen = strtolower($p['host']) . (isset($p['port']) ? ':' . $p['port'] : '');
        return $hostOrigen === $host;
    }

    /** Valida y, si falla, detiene la solicitud con un mensaje claro. */
    public static function exigir($redirigirDuplicado = null)
    {
        $r = self::verificar();
        if ($r === 'ok') {
            return;
        }
        if ($r === 'duplicado') {
            if (es_modal()) {
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['ok' => false, 'error' => 'Este formulario ya había sido enviado. No se registró de nuevo.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            flash('aviso', 'Este formulario ya había sido enviado. No se registró de nuevo.');
            redirect($redirigirDuplicado ?: (isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : url()));
        }
        Audit::log('csrf_rechazado', '', '', null, 'Solicitud rechazada por token CSRF inválido u origen ajeno');
        abort(403, 'La solicitud no pudo validarse. Recargue la página e intente de nuevo.', 'Formulario vencido');
    }
}
