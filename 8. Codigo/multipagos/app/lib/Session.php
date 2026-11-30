<?php
/**
 * Sesiones endurecidas. La operación ("app") y la consola de módulos
 * ("consola") usan cookies y espacios de sesión distintos.
 */
class Session
{
    private static $ambito = 'app';
    private static $destruida = false;

    public static function ambito()
    {
        return self::$ambito;
    }

    public static function start($ambito)
    {
        self::$ambito = $ambito;
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.sid_length', '48');
        ini_set('session.sid_bits_per_character', '6');
        ini_set('session.gc_maxlifetime', (string) (config("seguridad.$ambito.sesion_max_horas", 10) * 3600));

        $ruta = $ambito === 'consola' ? base_url() . '/consola/' : base_url() . '/';
        session_name($ambito === 'consola' ? 'MPCYG_CONSOLA' : 'MPCYG_APP');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => $ruta,
            'secure'   => es_https(),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        if (self::$destruida) {
            // Tras cerrar sesión se fuerza un identificador nuevo.
            session_id(session_create_id());
            self::$destruida = false;
        }
        session_start();

        $ahora = time();
        $huella = hash('sha256', user_agent());

        if (!isset($_SESSION['_creada'])) {
            $_SESSION['_creada'] = $ahora;
            $_SESSION['_actividad'] = $ahora;
            $_SESSION['_regenerada'] = $ahora;
            $_SESSION['_huella'] = $huella;
            $_SESSION['_amb'] = Ambientes::activo();
            return;
        }

        $inactividad = config("seguridad.$ambito.inactividad_min", 30) * 60;
        $maxima = config("seguridad.$ambito.sesion_max_horas", 10) * 3600;
        $motivo = null;
        if (!hash_equals((string) $_SESSION['_huella'], $huella)) {
            $motivo = 'huella';
        } elseif (isset($_SESSION['_amb']) && $_SESSION['_amb'] !== Ambientes::activo()) {
            // El propietario cambió de ambiente: las sesiones del otro ambiente no son válidas aquí
            $motivo = 'ambiente';
        } elseif ($ahora - (int) $_SESSION['_actividad'] > $inactividad) {
            $motivo = 'inactividad';
        } elseif ($ahora - (int) $_SESSION['_creada'] > $maxima) {
            $motivo = 'expirada';
        }

        if ($motivo !== null) {
            $teniaUsuario = !empty($_SESSION['uid']);
            self::fresh();
            if ($teniaUsuario) {
                $_SESSION['_motivo_cierre'] = $motivo;
            }
            return;
        }

        $_SESSION['_actividad'] = $ahora;
        // Rotación periódica del identificador
        if ($ahora - (int) $_SESSION['_regenerada'] > 900) {
            self::regenerate();
        }
    }

    public static function regenerate()
    {
        session_regenerate_id(true);
        $_SESSION['_regenerada'] = time();
    }

    public static function destroy()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $_SESSION = [];
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'secure'   => $p['secure'],
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_destroy();
        self::$destruida = true;
    }

    /** Reinicia la sesión de forma segura al autenticarse. */
    public static function fresh()
    {
        $_SESSION = [];
        self::regenerate();
        $_SESSION['_creada'] = time();
        $_SESSION['_actividad'] = time();
        $_SESSION['_huella'] = hash('sha256', user_agent());
        $_SESSION['_amb'] = Ambientes::activo();
    }
}
