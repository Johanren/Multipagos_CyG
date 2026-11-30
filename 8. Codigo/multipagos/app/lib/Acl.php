<?php
/**
 * Módulos (encendidos/apagados desde la consola) y permisos por rol.
 * Un módulo apagado queda inaccesible para TODOS los roles, incluido
 * el administrador.
 */
class Acl
{
    private static $modulos = null;
    private static $permisos = null;

    public static function reset()
    {
        self::$modulos = null;
        self::$permisos = null;
    }

    public static function modulos()
    {
        if (self::$modulos === null) {
            self::$modulos = [];
            foreach (Db::all('SELECT * FROM modulos ORDER BY orden') as $m) {
                self::$modulos[$m['codigo']] = $m;
            }
        }
        return self::$modulos;
    }

    public static function modulo($codigo)
    {
        $m = self::modulos();
        return isset($m[$codigo]) ? $m[$codigo] : null;
    }

    /** Disponible = construido y encendido en la consola. */
    public static function disponible($codigo)
    {
        $m = self::modulo($codigo);
        return $m && (int) $m['construido'] === 1 && (int) $m['habilitado'] === 1;
    }

    private static function permisos()
    {
        if (self::$permisos === null) {
            self::$permisos = [];
            $u = Auth::user('app');
            if ($u) {
                foreach (Db::all('SELECT modulo_codigo, ver, crear, editar FROM rol_permisos WHERE rol_id = ?', [(int) $u['rol_id']]) as $p) {
                    self::$permisos[$p['modulo_codigo']] = $p;
                }
            }
        }
        return self::$permisos;
    }

    /**
     * ¿El usuario actual puede realizar $accion (ver|crear|editar) en $modulo?
     */
    public static function puede($modulo, $accion = 'ver')
    {
        $u = Auth::user('app');
        if (!$u || !self::disponible($modulo)) {
            return false;
        }
        if ((int) $u['es_admin'] === 1) {
            return true;
        }
        $p = self::permisos();
        if (!in_array($accion, ['ver', 'crear', 'editar'], true) || !isset($p[$modulo])) {
            return false;
        }
        // Crear o editar implica poder ver
        return (int) $p[$modulo][$accion] === 1 && (int) $p[$modulo]['ver'] === 1;
    }

    /** Detiene la solicitud si no hay permiso, dejando rastro en la bitácora. */
    public static function exigir($modulo, $accion = 'ver')
    {
        if (!self::disponible($modulo)) {
            $m = self::modulo($modulo);
            abort(423, 'El módulo «' . ($m ? $m['nombre'] : $modulo) . '» está apagado temporalmente. Consulte con el propietario del sistema.');
        }
        if (!self::puede($modulo, $accion)) {
            Audit::log('acceso_denegado', $modulo, '', null, 'Intento de ' . $accion . ' sin permiso',
                ['ruta' => get('r'), 'metodo' => isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '']);
            abort(403, 'Su rol no tiene permiso para esta acción. Si lo necesita, solicítelo al administrador.');
        }
    }
}
