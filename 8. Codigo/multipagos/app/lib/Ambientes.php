<?php
/**
 * Ambientes DEV, QA y PRODUCCIÓN dentro de UNA SOLA base de datos.
 *
 * Los tres ambientes tienen la MISMA estructura (scripts de bd/) y sus PROPIOS
 * datos; se distinguen por el prefijo de sus tablas:
 *
 *   dev   Desarrollo   tablas sin prefijo      (usuarios, ventas, …)
 *   qa    Pruebas QA   tablas con prefijo qa_  (qa_usuarios, qa_ventas, …)
 *   uat   UAT          tablas con prefijo uat_ (pruebas de aceptación de El Contratante)
 *   prod  Producción   tablas con prefijo prod_ — se crea vacía, solo con la cuenta
 *                      «admin» de la operación y las de la consola (mismas claves)
 *
 * El ambiente se detecta por la dirección: producción es la URL normal; QA y DEV
 * llevan /qa, /uat o /dev (el .htaccess dirige esas direcciones a la misma aplicación).
 * Toda consulta de la aplicación pasa por Db::query(), que antepone el prefijo del
 * ambiente activo a los nombres de tablas, triggers y llaves foráneas (nunca dentro de
 * textos entre comillas). Así el código sigue escribiendo «FROM ventas».
 */
class Ambientes
{
    /** Tablas que se conservan al restablecer (usuarios y lo que necesitan para existir). */
    const CONSERVAR = ['usuarios', 'consola_usuarios', 'roles'];

    private static $activo = null;
    private static $fijo = null;
    private static $patron = null;
    private static $cache = [];

    /** codigo => ['etiqueta', 'corto', 'prefijo', 'tono', 'descripcion'] */
    public static function lista()
    {
        $def = [
            'dev'  => ['etiqueta' => 'Desarrollo', 'corto' => 'DEV', 'prefijo' => '', 'tono' => 'azul',
                       'descripcion' => 'Datos de desarrollo y pruebas del contratista.'],
            'qa'   => ['etiqueta' => 'Pruebas QA', 'corto' => 'QA', 'prefijo' => 'qa_', 'tono' => 'oro',
                       'descripcion' => 'Pruebas QA del contratista: integración, seguridad, carga y regresión.'],
            'uat'  => ['etiqueta' => 'Aceptación UAT', 'corto' => 'UAT', 'prefijo' => 'uat_', 'tono' => 'rojo',
                       'descripcion' => 'Recorridos de aceptación (UAT) de El Contratante antes de pasar a producción.'],
            'prod' => ['etiqueta' => 'Producción', 'corto' => 'PROD', 'prefijo' => 'prod_', 'tono' => 'verde',
                       'descripcion' => 'Operación real del local. Se crea vacía, solo con su usuario.'],
        ];
        foreach ($def as $k => $v) {
            $def[$k]['db'] = config('db.nombre');
        }
        return $def;
    }

    public static function existe($codigo)
    {
        return is_string($codigo) && isset(self::lista()[$codigo]);
    }

    /** Segmento de la URL de cada ambiente (producción es la dirección normal, sin segmento). */
    const SEGMENTO = ['dev' => 'dev', 'qa' => 'qa', 'uat' => 'uat', 'prod' => ''];

    /**
     * Ambiente de esta solicitud, detectado AUTOMÁTICAMENTE por la dirección:
     *   https://dominio/…/multipagos/        → Producción
     *   https://dominio/…/multipagos/qa/…    → Pruebas QA
     *   https://dominio/…/multipagos/uat/…   → Aceptación UAT
     *   https://dominio/…/multipagos/dev/…   → Desarrollo
     * En línea de comandos (pruebas, instalador) es DEV, salvo la variable MP_AMBIENTE.
     */
    public static function activo()
    {
        if (self::$fijo !== null) {
            return self::$fijo;
        }
        if (self::$activo === null) {
            if (PHP_SAPI === 'cli') {
                $v = getenv('MP_AMBIENTE');
                self::$activo = self::existe($v) ? $v : 'dev';
            } else {
                self::$activo = self::desdeUrl();
            }
        }
        return self::$activo;
    }

    /** Ambiente según la dirección pedida: /qa/, /uat/ o /dev/ después de la carpeta de la aplicación; si no, producción. */
    public static function desdeUrl()
    {
        foreach ($_SERVER as $k => $v) {
            // Apache (.htaccess) marca el ambiente al reescribir /qa/…, /uat/… o /dev/…
            if (is_string($v) && preg_match('/(^|_)MP_AMBIENTE$/', $k) && self::existe(strtolower($v)) && $v !== '') {
                return strtolower($v);
            }
        }
        $uri = rawurldecode((string) parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH));
        $base = rawurldecode(self::baseReal());
        if ($base !== '' && strpos($uri, $base) === 0) {
            $uri = substr($uri, strlen($base));
        }
        if (preg_match('#^/(qa|uat|dev)(/|$)#i', $uri, $m)) {
            return strtolower($m[1]);
        }
        return 'prod';
    }

    /** Carpeta real de la aplicación en el servidor (sin el segmento del ambiente), codificada para URL. */
    public static function baseReal()
    {
        $script = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/index.php');
        $dir = dirname($script);
        if (substr($dir, -8) === '/consola') {
            $dir = substr($dir, 0, -8);
        }
        $dir = rtrim($dir, '/');
        return implode('/', array_map('rawurlencode', explode('/', $dir)));
    }

    /** Dirección base de un ambiente (para enlaces): …/multipagos, …/multipagos/qa, …/uat o …/dev. */
    public static function url($codigo = null)
    {
        $seg = self::SEGMENTO[$codigo === null ? self::activo() : $codigo];
        return self::baseReal() . ($seg !== '' ? '/' . $seg : '');
    }

    /** Fija el ambiente solo para este proceso (pruebas automáticas sobre su propia base). */
    public static function fijarParaProceso($codigo)
    {
        self::$fijo = self::existe($codigo) ? $codigo : null;
    }

    public static function prefijo($codigo = null)
    {
        return self::lista()[$codigo === null ? self::activo() : $codigo]['prefijo'];
    }

    /** Aplica el ambiente activo (arranque): en producción nunca se muestran detalles técnicos de errores. */
    public static function aplicar()
    {
        $a = self::activo();
        $GLOBALS['APP_CONFIG']['app']['ambiente'] = $a;
        if ($a === 'prod') {
            $GLOBALS['APP_CONFIG']['app']['entorno'] = 'prod';
        } elseif ($a === 'uat') {
            // UAT la usa El Contratante: como en producción, no se muestran detalles técnicos de errores
            $GLOBALS['APP_CONFIG']['app']['entorno'] = 'uat';
        } elseif ($a === 'qa' && config('app.entorno') === 'dev') {
            $GLOBALS['APP_CONFIG']['app']['entorno'] = 'qa';
        }
    }

    /** Scripts SQL de la carpeta bd/ del código, en orden. */
    public static function scripts()
    {
        $archivos = glob(config('sql_dir') . DIRECTORY_SEPARATOR . '[0-9][0-9]_*.sql') ?: [];
        sort($archivos);
        return $archivos;
    }

    /** Tablas que crean los scripts (nombres base, sin prefijo). */
    public static function tablasEsperadas()
    {
        $t = [];
        foreach (self::scripts() as $f) {
            if (preg_match_all('/CREATE TABLE IF NOT EXISTS\s+`?(\w+)`?/i', (string) file_get_contents($f), $m)) {
                $t = array_merge($t, $m[1]);
            }
        }
        return array_values(array_unique($t));
    }

    /**
     * Antepone el prefijo del ambiente a tablas, triggers (trg_*) y llaves foráneas (fk_*)
     * en una sentencia SQL. Lo que está entre comillas no se toca.
     */
    public static function sql($sql, $prefijo = null)
    {
        $prefijo = $prefijo === null ? self::prefijo() : $prefijo;
        if ($prefijo === '') {
            return $sql;
        }
        $clave = $prefijo . "\0" . $sql;
        if (isset(self::$cache[$clave])) {
            return self::$cache[$clave];
        }
        if (self::$patron === null) {
            $tablas = self::tablasEsperadas();
            usort($tablas, function ($a, $b) { return strlen($b) - strlen($a); });
            self::$patron = '/(?<![\w.$@])(trg_\w+|fk_\w+' . ($tablas ? '|' . implode('|', array_map('preg_quote', $tablas)) : '') . ')(?!\w)/';
        }
        $partes = preg_split('/(\'(?:[^\'\\\\]|\\\\.|\'\')*\'|"(?:[^"\\\\]|\\\\.)*")/s', $sql, -1, PREG_SPLIT_DELIM_CAPTURE);
        foreach ($partes as $i => $p) {
            if ($i % 2 === 0) {
                $partes[$i] = preg_replace_callback(self::$patron, function ($m) use ($prefijo, $p) {
                    // Un alias de columna con nombre de tabla no se toca: «COUNT(p.id) productos», «(SELECT …) usuarios», «… AS ventas»
                    $antes = rtrim(substr($p, 0, $m[0][1]), " \t\r\n`");
                    if (substr($antes, -1) === ')' || preg_match('/\bAS$/i', $antes)) {
                        return $m[0][0];
                    }
                    return $prefijo . $m[0][0];
                }, $p, -1, $cuenta, PREG_OFFSET_CAPTURE);
            }
        }
        if (count(self::$cache) > 2000) {
            self::$cache = [];
        }
        return self::$cache[$clave] = implode('', $partes);
    }

    /** Conexión a la base (la misma para los tres ambientes). */
    public static function conectar()
    {
        $c = config('db');
        $pdo = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], $c['port'], $c['nombre']),
            $c['usuario'], $c['clave'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false]);
        $pdo->exec("SET time_zone = '" . (new DateTime('now'))->format('P') . "'");
        return $pdo;
    }

    /** Tablas existentes de un ambiente, como nombre_base => nombre_real. */
    private static function tablas(PDO $pdo, $codigo)
    {
        $pref = self::prefijo($codigo);
        $hay = array_column($pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM), 0);
        $r = [];
        foreach (self::tablasEsperadas() as $t) {
            if (in_array($pref . $t, $hay, true)) {
                $r[$t] = $pref . $t;
            }
        }
        return $r;
    }

    /** Estado de un ambiente: si está instalado, si su estructura está al día y cuántos registros tiene. */
    public static function estado($codigo)
    {
        $e = ['codigo' => $codigo, 'accesible' => false, 'instalada' => false, 'error' => '', 'tablas' => 0,
              'conteos' => [], 'pendientes' => [], 'usuarios' => 0, 'consola' => 0];
        try {
            $pdo = self::conectar();
            $e['accesible'] = true;
            $tablas = self::tablas($pdo, $codigo);
            $e['tablas'] = count($tablas);
            $e['instalada'] = isset($tablas['usuarios'], $tablas['modulos']);
            $e['pendientes'] = array_values(array_diff(self::tablasEsperadas(), array_keys($tablas)));
            if ($e['instalada']) {
                $q = function ($t) use ($pdo, $tablas) { return (int) $pdo->query('SELECT COUNT(*) FROM `' . $tablas[$t] . '`')->fetchColumn(); };
                $e['usuarios'] = $q('usuarios');
                $e['consola'] = $q('consola_usuarios');
                foreach (['transacciones' => 'Transacciones', 'ventas' => 'Ventas de artículos', 'ventas_servicios' => 'Otros servicios',
                          'productos' => 'Productos', 'arqueos' => 'Arqueos', 'bitacora' => 'Bitácora'] as $t => $etq) {
                    if (isset($tablas[$t])) {
                        $e['conteos'][$etq] = $q($t);
                    }
                }
            } elseif (!$tablas) {
                $e['error'] = 'Aún no está instalado: no hay tablas con el prefijo «' . (self::prefijo($codigo) ?: 'sin prefijo') . '».';
            }
        } catch (PDOException $ex) {
            $e['error'] = strpos($ex->getMessage(), '1045') !== false || strpos($ex->getMessage(), '1044') !== false
                ? 'El usuario de la aplicación no tiene acceso a la base de datos.'
                : 'No se pudo conectar a la base de datos.';
        }
        return $e;
    }

    /** Ejecuta todos los scripts (son re-ejecutables) para el ambiente, con su prefijo. */
    private static function ejecutarScripts(PDO $pdo, $codigo)
    {
        require_once APP_ROOT . '/app/lib/sql.php';
        $pref = self::prefijo($codigo);
        $n = 0;
        foreach (self::scripts() as $archivo) {
            foreach (dividir_sql((string) file_get_contents($archivo)) as $s) {
                // La base ya viene elegida en la conexión: se omiten CREATE DATABASE y USE
                if (preg_match('/^\s*(CREATE\s+DATABASE|USE\s)/i', $s)) {
                    continue;
                }
                $pdo->exec(self::sql($s, $pref));
                $n++;
            }
        }
        return $n;
    }

    /**
     * Instala o ACTUALIZA un ambiente: aplica todos los scripts con el prefijo del ambiente y,
     * si no tiene usuarios, copia los del ambiente activo (en producción solo «admin» y la consola).
     */
    public static function instalar($codigo)
    {
        if (!self::scripts()) {
            throw new RuntimeException('No se encontraron los scripts SQL en «' . config('sql_dir') . '». Verifique que la carpeta bd/ se subió con el código.');
        }
        @set_time_limit(0);
        $pdo = self::conectar();
        $n = self::ejecutarScripts($pdo, $codigo);
        $copiados = ['usuarios' => 0, 'consola' => 0];
        // Las cuentas se copian del ambiente desde el que se instala (o de DEV si se instala el mismo)
        $origen = self::activo() !== $codigo ? self::activo() : 'dev';
        if ($origen !== $codigo && self::estado($origen)['instalada']) {
            $copiados = self::copiarUsuarios($origen, $codigo, $codigo === 'prod');
        }
        return ['sentencias' => $n, 'scripts' => count(self::scripts()), 'copiados' => $copiados];
    }

    /** Copia las cuentas (con sus mismas contraseñas) de un ambiente a otro si el destino no tiene. */
    public static function copiarUsuarios($origen, $destino, $soloAdmin)
    {
        $pdo = self::conectar();
        $po = self::prefijo($origen);
        $pd = self::prefijo($destino);
        $r = ['usuarios' => 0, 'consola' => 0];
        foreach (['usuarios' => 'usuarios', 'consola_usuarios' => 'consola'] as $tabla => $clave) {
            if ((int) $pdo->query("SELECT COUNT(*) FROM `$pd$tabla`")->fetchColumn() > 0) {
                continue;
            }
            $cols = array_values(array_intersect(array_column($pdo->query("SHOW COLUMNS FROM `$po$tabla`")->fetchAll(), 'Field'),
                array_column($pdo->query("SHOW COLUMNS FROM `$pd$tabla`")->fetchAll(), 'Field')));
            // Producción: solo la cuenta «admin» de la operación y las de consola que no son de pruebas (qa_*)
            $where = !$soloAdmin ? '' : ($tabla === 'usuarios' ? " WHERE usuario = 'admin'" : " WHERE usuario NOT LIKE 'qa\\_%'");
            $sel = implode(', ', array_map(function ($c) {
                return in_array($c, ['intentos_fallidos'], true) ? '0' : ($c === 'bloqueado_hasta' ? 'NULL' : '`' . $c . '`');
            }, $cols));
            $r[$clave] = $pdo->exec("INSERT INTO `$pd$tabla` (`" . implode('`, `', $cols) . "`) SELECT $sel FROM `$po$tabla`" . $where);
        }
        return $r;
    }

    /** Respaldo comprimido de las tablas del ambiente en storage/respaldos/. Devuelve la ruta. */
    public static function respaldar($codigo)
    {
        $dir = APP_ROOT . '/storage/respaldos';
        if (!is_dir($dir)) {
            mkdir($dir, 0700, true);
        }
        $ruta = $dir . '/' . config('db.nombre') . '_' . $codigo . '_' . date('Ymd_His') . '.sql.gz';
        $meta = self::conectar();
        $tablas = self::tablas($meta, $codigo);
        $pdo = self::conectar();
        $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        $gz = gzopen($ruta, 'wb6');
        gzwrite($gz, '-- Respaldo del ambiente ' . $codigo . ' (prefijo «' . self::prefijo($codigo) . '») · ' . config('db.nombre') . ' · ' . date('Y-m-d H:i:s')
            . "\n-- Para restaurar: importe este archivo y luego use «Actualizar base de datos» en la consola (recrea los triggers).\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n");
        foreach ($tablas as $t) {
            gzwrite($gz, "DROP TABLE IF EXISTS `$t`;\n" . $meta->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1] . ";\n");
            $st = $pdo->query("SELECT * FROM `$t`");
            $lote = [];
            while ($f = $st->fetch(PDO::FETCH_NUM)) {
                $lote[] = '(' . implode(', ', array_map(function ($v) use ($meta) {
                    return $v === null ? 'NULL' : (is_int($v) || is_float($v) ? (string) $v : $meta->quote((string) $v));
                }, $f)) . ')';
                if (count($lote) >= 500) {
                    gzwrite($gz, "INSERT INTO `$t` VALUES\n" . implode(",\n", $lote) . ";\n");
                    $lote = [];
                }
            }
            $st->closeCursor();
            if ($lote) {
                gzwrite($gz, "INSERT INTO `$t` VALUES\n" . implode(",\n", $lote) . ";\n");
            }
            gzwrite($gz, "\n");
        }
        gzwrite($gz, "SET FOREIGN_KEY_CHECKS = 1;\n");
        gzclose($gz);
        @chmod($ruta, 0600);
        return $ruta;
    }

    /**
     * Restablece un ambiente: respaldo, vacía TODAS sus tablas excepto usuarios, cuentas de
     * consola y roles, y vuelve a cargar los datos base (catálogos, permisos, módulos).
     * Solo toca las tablas de ese ambiente (su prefijo).
     */
    public static function restablecer($codigo)
    {
        @set_time_limit(0);
        $respaldo = self::respaldar($codigo);
        $pdo = self::conectar();
        $tablas = self::tablas($pdo, $codigo);
        $registros = 0;
        $vaciadas = 0;
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        try {
            foreach ($tablas as $base => $t) {
                if (in_array($base, self::CONSERVAR, true)) {
                    continue;
                }
                $registros += (int) $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
                // TRUNCATE no dispara los triggers que protegen los registros operativos
                $pdo->exec("TRUNCATE TABLE `$t`");
                $vaciadas++;
            }
            foreach (['usuarios', 'consola_usuarios'] as $base) {
                if (isset($tablas[$base])) {
                    $pdo->exec('UPDATE `' . $tablas[$base] . '` SET intentos_fallidos = 0, bloqueado_hasta = NULL');
                }
            }
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }
        self::ejecutarScripts($pdo, $codigo);
        return ['respaldo' => $respaldo, 'tablas' => $vaciadas, 'registros' => $registros];
    }
}
