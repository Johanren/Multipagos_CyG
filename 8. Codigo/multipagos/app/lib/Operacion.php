<?php
/**
 * Utilidades comunes de los registros operativos (servicios, ventas, inventario).
 */
class Operacion
{
    /**
     * PD-03 (criterio de duplicidad propuesto): se considera posible duplicado
     * un registro del MISMO usuario, con los MISMOS datos, hecho en los
     * últimos 2 minutos. El sistema no lo guarda y pide confirmar que se trata
     * de otra operación (CA-16). El doble clic o el reintento de conexión ya
     * se bloquean antes, con el token de un solo uso del formulario.
     */
    const VENTANA_DUPLICADO = 120;

    private static $tablas = [
        'transacciones'    => ['tipo_id', 'plataforma_id', 'valor_transaccion'],
        'ventas_servicios' => ['servicio_id', 'cantidad'],
        'ventas'           => ['producto_id', 'cantidad'],
        'movimientos'      => ['producto_id', 'tipo', 'cantidad'],
    ];

    /** Devuelve el registro previo idéntico (id, creado_en) o null. */
    public static function duplicado($tabla, array $valores, $usuarioId)
    {
        if (!isset(self::$tablas[$tabla])) {
            throw new InvalidArgumentException('Tabla no controlada: ' . $tabla);
        }
        $where = ['usuario_id = ?', 'creado_en >= ?', 'estado = 1'];   // un registro anulado no cuenta como duplicado
        $params = [(int) $usuarioId, date('Y-m-d H:i:s', time() - self::VENTANA_DUPLICADO)];
        foreach (self::$tablas[$tabla] as $campo) {
            $where[] = $campo . ' = ?';
            $params[] = $valores[$campo];
        }
        return Db::one('SELECT id, creado_en FROM ' . $tabla . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC LIMIT 1', $params);
    }

    public static function mensajeDuplicado(array $previo)
    {
        return 'Ya registró una operación idéntica a las ' . date('H:i:s', strtotime($previo['creado_en']))
            . '. Si es una operación distinta, marque la confirmación y guarde de nuevo; si no, cancele.';
    }

    /**
     * Datos de catálogo para las filas de una página de historial (máx. 100 ids):
     * evita unir tablas sobre todo el rango de fechas, que con volumen obliga a
     * ordenar cientos de miles de filas. Devuelve [id => fila].
     */
    public static function mapa($tabla, array $ids, $columnas = 'id, nombre')
    {
        static $permitidas = ['usuarios', 'productos', 'servicios', 'tipos_transaccion', 'plataformas', 'categorias'];
        if (!in_array($tabla, $permitidas, true) || !preg_match('/^[a-z_, .]+$/', $columnas)) {
            throw new InvalidArgumentException('Consulta de catálogo no permitida.');
        }
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) {
            return [];
        }
        $r = [];
        foreach (Db::all('SELECT ' . $columnas . ' FROM ' . $tabla . ' WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids) as $f) {
            $r[(int) $f['id']] = $f;
        }
        return $r;
    }

    /** Día de operación (PD-12: America/Bogota, corte a medianoche). */
    public static function hoy()
    {
        return date('Y-m-d');
    }

    /** Rango de fechas de los filtros de historial (por defecto, el mes en curso). Devuelve [desde, hasta, errores]. */
    public static function rangoFechas($desde, $hasta)
    {
        $errores = [];
        $ok = function ($f) {
            $d = DateTime::createFromFormat('!Y-m-d', $f);
            return $d && $d->format('Y-m-d') === $f;
        };
        if ($desde === '' || !$ok($desde)) {
            if ($desde !== '') { $errores['desde'] = 'Fecha inicial inválida.'; }
            $desde = date('Y-m-01');
        }
        if ($hasta === '' || !$ok($hasta)) {
            if ($hasta !== '') { $errores['hasta'] = 'Fecha final inválida.'; }
            $hasta = date('Y-m-d');
        }
        if ($desde > $hasta) {
            $errores['hasta'] = 'La fecha final no puede ser anterior a la inicial.';
            $hasta = $desde;
        }
        return [$desde, $hasta, $errores];
    }
}
