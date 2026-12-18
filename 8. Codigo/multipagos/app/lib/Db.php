<?php
/**
 * Acceso a datos con PDO. Todas las consultas usan sentencias preparadas
 * reales (sin emulación) para evitar inyección SQL.
 */
class Db
{
    /** @var PDO|null */
    private static $pdo = null;

    public static function pdo()
    {
        if (self::$pdo === null) {
            $c = config('db');
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], $c['port'], $c['nombre']);
            self::$pdo = new PDO($dsn, $c['usuario'], $c['clave'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_STRINGIFY_FETCHES  => false,
                PDO::MYSQL_ATTR_FOUND_ROWS   => true,
            ]);
            $offset = (new DateTime('now'))->format('P');
            self::$pdo->exec("SET time_zone = '" . $offset . "', sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION,ERROR_FOR_DIVISION_BY_ZERO'");
        }
        return self::$pdo;
    }

    /** Permite inyectar una conexión (pruebas). */
    public static function set(PDO $pdo = null)
    {
        self::$pdo = $pdo;
    }

    public static function query($sql, array $params = [])
    {
        // Ambiente activo (DEV / QA / PROD): antepone el prefijo de sus tablas (ver Ambientes::sql)
        $st = self::pdo()->prepare(Ambientes::sql($sql));
        foreach ($params as $k => $v) {
            $clave = is_int($k) ? $k + 1 : (strpos($k, ':') === 0 ? $k : ':' . $k);
            if (is_int($v)) {
                $st->bindValue($clave, $v, PDO::PARAM_INT);
            } elseif (is_bool($v)) {
                $st->bindValue($clave, $v ? 1 : 0, PDO::PARAM_INT);
            } elseif ($v === null) {
                $st->bindValue($clave, null, PDO::PARAM_NULL);
            } else {
                $st->bindValue($clave, (string) $v, PDO::PARAM_STR);
            }
        }
        $st->execute();
        return $st;
    }

    public static function all($sql, array $params = [])
    {
        return self::query($sql, $params)->fetchAll();
    }

    public static function one($sql, array $params = [])
    {
        $fila = self::query($sql, $params)->fetch();
        return $fila === false ? null : $fila;
    }

    public static function val($sql, array $params = [])
    {
        $v = self::query($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    public static function exec($sql, array $params = [])
    {
        return self::query($sql, $params)->rowCount();
    }

    public static function insert($sql, array $params = [])
    {
        self::query($sql, $params);
        return (int) self::pdo()->lastInsertId();
    }

    /** Ejecuta la función dentro de una transacción atómica. */
    public static function tx(callable $fn)
    {
        $pdo = self::pdo();
        if ($pdo->inTransaction()) {
            return $fn();
        }
        $pdo->beginTransaction();
        try {
            $r = $fn();
            $pdo->commit();
            return $r;
        } catch (Exception $ex) {
            $pdo->rollBack();
            throw $ex;
        }
    }

    /**
     * Ejecuta $fn con la edición de transacciones y ventas habilitada (solo la opción de edición
     * del Administrador la usa). Los triggers de la base rechazan cualquier UPDATE fuera de aquí.
     */
    public static function conEdicion(callable $fn)
    {
        $pdo = self::pdo();
        $pdo->exec('SET @mp_edicion = 1');
        try {
            return $fn();
        } finally {
            $pdo->exec('SET @mp_edicion = NULL');
        }
    }

    /** Escapa comodines para usar en LIKE. */
    public static function like($texto)
    {
        return '%' . addcslashes($texto, '%_\\') . '%';
    }

    /**
     * Paginación: devuelve filas, total, página actual y páginas.
     * $sqlBase debe empezar en "FROM ..." (sin SELECT ni ORDER BY).
     */
    public static function paginar($select, $sqlBase, array $params, $orden, $pagina, $porPagina)
    {
        if (Exportar::activo()) { // descarga a Excel: todos los registros en una sola página
            $pagina = 1;
            $porPagina = Exportar::MAX;
        }
        $total = (int) self::val('SELECT COUNT(*) ' . $sqlBase, $params);
        $paginas = max(1, (int) ceil($total / $porPagina));
        $pagina = min(max(1, (int) $pagina), $paginas);
        $offset = ($pagina - 1) * $porPagina;
        $filas = self::all('SELECT ' . $select . ' ' . $sqlBase . ' ORDER BY ' . $orden
            . ' LIMIT ' . (int) $porPagina . ' OFFSET ' . (int) $offset, $params);
        return ['filas' => $filas, 'total' => $total, 'pagina' => $pagina, 'paginas' => $paginas, 'por_pagina' => $porPagina];
    }
}
