<?php
/**
 * Autenticación para los dos ámbitos:
 *  - app:     tabla usuarios (operación)
 *  - consola: tabla consola_usuarios (propietario, control de módulos)
 */
class Auth
{
    private static $cache = [];
    /** Hash ficticio para igualar tiempos cuando el usuario no existe. */
    private static $hashFicticio = null;

    private static function tabla($ambito)
    {
        return $ambito === 'consola' ? 'consola_usuarios' : 'usuarios';
    }

    public static function algoritmo()
    {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    }

    public static function hash($clave)
    {
        return password_hash($clave, self::algoritmo());
    }

    public static function normalizarUsuario($usuario)
    {
        return mb_strtolower(trim((string) $usuario), 'UTF-8');
    }

    public static function usuarioValido($usuario)
    {
        return (bool) preg_match('/^[a-z0-9][a-z0-9._-]{2,39}$/', $usuario);
    }

    /**
     * Intenta iniciar sesión. Devuelve ['ok' => bool, 'error' => string].
     */
    public static function intentar($ambito, $usuario, $clave)
    {
        $usuario = self::normalizarUsuario($usuario);
        $ip = client_ip();
        $cfg = config("seguridad.$ambito");
        $generico = 'Usuario o contraseña incorrectos.';

        // 1) Límite por IP
        $fallosIp = (int) Db::val(
            'SELECT COUNT(*) FROM login_intentos WHERE ambito = ? AND ip = ? AND exito = 0 AND creado_en >= ?',
            [$ambito, $ip, date('Y-m-d H:i:s', time() - $cfg['ventana_ip_min'] * 60)]
        );
        if ($fallosIp >= $cfg['max_fallos_ip']) {
            self::registrarIntento($ambito, $usuario, $ip, false);
            Audit::log('login_bloqueado_ip', 'seguridad', 'sesion', null,
                'Acceso bloqueado temporalmente para la IP por exceso de intentos', ['usuario' => $usuario], $ambito);
            return ['ok' => false, 'error' => 'Demasiados intentos fallidos desde este equipo. Intente de nuevo en ' . $cfg['ventana_ip_min'] . ' minutos.'];
        }

        $fila = null;
        if (self::usuarioValido($usuario) && strlen($clave) <= 256) {
            $fila = Db::one('SELECT * FROM ' . self::tabla($ambito) . ' WHERE usuario = ?', [$usuario]);
        }

        // 2) Cuenta bloqueada temporalmente
        if ($fila && $fila['bloqueado_hasta'] && strtotime($fila['bloqueado_hasta']) > time()) {
            self::registrarIntento($ambito, $usuario, $ip, false);
            $min = (int) ceil((strtotime($fila['bloqueado_hasta']) - time()) / 60);
            return ['ok' => false, 'error' => 'La cuenta está bloqueada por intentos fallidos. Intente en ' . $min . ' minuto(s) o contacte al administrador.'];
        }

        // 3) Verificación de contraseña (tiempo constante aunque no exista)
        if (self::$hashFicticio === null) {
            self::$hashFicticio = password_hash('clave-ficticia-para-igualar-tiempos', self::algoritmo());
        }
        $hash = $fila ? $fila['password_hash'] : self::$hashFicticio;
        $correcta = password_verify($clave, $hash) && $fila !== null;

        if (!$correcta) {
            self::registrarIntento($ambito, $usuario, $ip, false);
            if ($fila) {
                $fallos = (int) $fila['intentos_fallidos'] + 1;
                if ($fallos >= $cfg['max_fallos_cuenta']) {
                    Db::exec('UPDATE ' . self::tabla($ambito) . ' SET intentos_fallidos = 0, bloqueado_hasta = ? WHERE id = ?',
                        [date('Y-m-d H:i:s', time() + $cfg['bloqueo_min'] * 60), $fila['id']]);
                    Audit::log('cuenta_bloqueada', 'seguridad', 'usuario', $fila['id'],
                        'Cuenta bloqueada ' . $cfg['bloqueo_min'] . ' min por ' . $fallos . ' intentos fallidos', [], $ambito, $fila);
                    return ['ok' => false, 'error' => 'Demasiados intentos fallidos. La cuenta quedó bloqueada ' . $cfg['bloqueo_min'] . ' minutos.'];
                }
                Db::exec('UPDATE ' . self::tabla($ambito) . ' SET intentos_fallidos = ? WHERE id = ?', [$fallos, $fila['id']]);
            }
            Audit::log('login_fallido', 'seguridad', 'sesion', $fila ? $fila['id'] : null,
                'Intento de acceso fallido', ['usuario' => mb_substr($usuario, 0, 40)], $ambito, $fila);
            return ['ok' => false, 'error' => $generico];
        }

        if ((int) $fila['estado'] !== 1) {
            self::registrarIntento($ambito, $usuario, $ip, false);
            Audit::log('login_inactivo', 'seguridad', 'sesion', $fila['id'], 'Intento de acceso con usuario inactivo', [], $ambito, $fila);
            return ['ok' => false, 'error' => 'El usuario está inactivo. Contacte al administrador.'];
        }

        // 4) Éxito
        $set = 'intentos_fallidos = 0, bloqueado_hasta = NULL, ultimo_acceso = NOW(), ultimo_ip = ?';
        $params = [$ip];
        if (password_needs_rehash($fila['password_hash'], self::algoritmo())) {
            $set .= ', password_hash = ?';
            $params[] = self::hash($clave);
        }
        $params[] = $fila['id'];
        Db::exec('UPDATE ' . self::tabla($ambito) . ' SET ' . $set . ' WHERE id = ?', $params);
        $hashVigente = Db::val('SELECT password_hash FROM ' . self::tabla($ambito) . ' WHERE id = ?', [$fila['id']]);
        self::registrarIntento($ambito, $usuario, $ip, true);

        Session::fresh();
        $_SESSION['uid'] = (int) $fila['id'];
        $_SESSION['_clave'] = self::huellaClave($hashVigente);
        $_SESSION['acceso_previo'] = ['fecha' => $fila['ultimo_acceso'], 'ip' => $fila['ultimo_ip']];
        self::$cache = [];
        Audit::log('login', 'seguridad', 'sesion', $fila['id'], 'Inicio de sesión', [], $ambito);
        return ['ok' => true, 'error' => ''];
    }

    private static function registrarIntento($ambito, $usuario, $ip, $exito)
    {
        Db::exec('INSERT INTO login_intentos (ambito, usuario, ip, exito) VALUES (?, ?, ?, ?)',
            [$ambito, mb_substr($usuario, 0, 40), $ip, $exito ? 1 : 0]);
        // Limpieza ocasional de registros viejos (1 de cada 50 solicitudes)
        if (random_int(1, 50) === 1) {
            Db::exec('DELETE FROM login_intentos WHERE creado_en < ?', [date('Y-m-d H:i:s', time() - 30 * 86400)]);
        }
    }

    /** Usuario autenticado del ámbito actual (se recarga en cada solicitud). */
    public static function user($ambito = null)
    {
        $ambito = $ambito ?: Session::ambito();
        if (empty($_SESSION['uid'])) {
            return null;
        }
        if (!array_key_exists($ambito, self::$cache)) {
            if ($ambito === 'consola') {
                $u = Db::one('SELECT id, usuario, nombre, estado, debe_cambiar_clave, ultimo_acceso, ultimo_ip, password_hash
                              FROM consola_usuarios WHERE id = ?', [(int) $_SESSION['uid']]);
            } else {
                $u = Db::one('SELECT u.id, u.usuario, u.nombre, u.correo, u.estado, u.debe_cambiar_clave, u.ultimo_acceso,
                                     u.ultimo_ip, u.password_hash, u.rol_id, r.codigo AS rol_codigo, r.nombre AS rol_nombre, r.es_admin
                              FROM usuarios u JOIN roles r ON r.id = u.rol_id WHERE u.id = ?', [(int) $_SESSION['uid']]);
            }
            // La sesión se cierra si el usuario fue desactivado o si su contraseña
            // cambió/fue restablecida desde otra sesión (invalida sesiones robadas).
            $claveVigente = $u && isset($_SESSION['_clave'])
                && hash_equals((string) $_SESSION['_clave'], self::huellaClave($u['password_hash']));
            if (!$u || (int) $u['estado'] !== 1 || !$claveVigente) {
                $u = null;
                Session::fresh();
            } else {
                unset($u['password_hash']);
            }
            self::$cache[$ambito] = $u;
        }
        return self::$cache[$ambito];
    }

    /** Huella de la contraseña vigente guardada en la sesión (no es la contraseña). */
    private static function huellaClave($hash)
    {
        return hash_hmac('sha256', (string) $hash, 'mpcyg-sesion');
    }

    public static function limpiarCache()
    {
        self::$cache = [];
    }

    public static function salir()
    {
        if (self::user()) {
            Audit::log('logout', 'seguridad', 'sesion', self::user()['id'], 'Cierre de sesión');
        }
        self::$cache = [];
        Session::destroy();
    }

    /**
     * Política de contraseñas. Devuelve lista de errores (vacía si cumple).
     */
    public static function validarClave($clave, $usuario = '', $ambito = 'app')
    {
        $min = (int) config("seguridad.$ambito.clave_min", 10);
        $err = [];
        if (largo($clave) < $min) {
            $err[] = "Debe tener al menos $min caracteres.";
        }
        if (largo($clave) > 128) {
            $err[] = 'No puede superar 128 caracteres.';
        }
        if (!preg_match('/[A-ZÁÉÍÓÚÑ]/u', $clave)) {
            $err[] = 'Debe incluir al menos una letra mayúscula.';
        }
        if (!preg_match('/[a-záéíóúñ]/u', $clave)) {
            $err[] = 'Debe incluir al menos una letra minúscula.';
        }
        if (!preg_match('/\d/', $clave)) {
            $err[] = 'Debe incluir al menos un número.';
        }
        if ($ambito === 'consola' && !preg_match('/[^\p{L}\d]/u', $clave)) {
            $err[] = 'Debe incluir al menos un símbolo (por ejemplo: * # ! @).';
        }
        if ($usuario !== '' && mb_stripos($clave, $usuario) !== false) {
            $err[] = 'No puede contener el nombre de usuario.';
        }
        $comunes = ['password', 'contraseña', 'contrasena', '123456', 'qwerty', 'multipagos', 'admin', 'colombia'];
        foreach ($comunes as $c) {
            if (mb_stripos($clave, $c) !== false) {
                $err[] = 'Contiene una palabra demasiado común ("' . $c . '").';
                break;
            }
        }
        return $err;
    }

    /** Contraseña temporal fuerte y legible (sin caracteres ambiguos). */
    public static function claveTemporal($largo = 14)
    {
        $grupos = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnpqrstuvwxyz', '23456789', '*#!@%+='];
        $todo = implode('', $grupos);
        $c = [];
        foreach ($grupos as $g) {
            $c[] = $g[random_int(0, strlen($g) - 1)];
        }
        while (count($c) < $largo) {
            $c[] = $todo[random_int(0, strlen($todo) - 1)];
        }
        for ($i = count($c) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            $t = $c[$i];
            $c[$i] = $c[$j];
            $c[$j] = $t;
        }
        return implode('', $c);
    }

    /** Cambia la contraseña del usuario autenticado. */
    public static function cambiarClave($ambito, $id, $nueva)
    {
        $extra = $ambito === 'app' ? ', clave_cambiada_en = NOW()' : '';
        Db::exec('UPDATE ' . self::tabla($ambito) . ' SET password_hash = ?, debe_cambiar_clave = 0' . $extra . ' WHERE id = ?',
            [$nuevoHash = self::hash($nueva), $id]);
        $_SESSION['_clave'] = self::huellaClave($nuevoHash);
        self::$cache = [];
        Session::regenerate();
    }

    public static function verificarClaveActual($ambito, $id, $clave)
    {
        $hash = Db::val('SELECT password_hash FROM ' . self::tabla($ambito) . ' WHERE id = ?', [$id]);
        return $hash && password_verify($clave, $hash);
    }
}
