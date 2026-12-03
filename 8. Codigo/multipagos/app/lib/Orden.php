<?php
/**
 * Orden de los listados al dar clic en el encabezado de una columna (solicitud del 30/11/2026).
 *
 * El orden lo hace la base de datos, no el navegador: los listados viajan por bloques o por
 * páginas, así que ordenar solo lo que se ve daría un resultado incompleto.
 * La URL lleva ?o=clave&d=asc|desc; la clave solo se acepta si está en el mapa que define
 * cada pantalla (nunca se arma SQL con lo que llega del navegador).
 *
 *   $orden = Orden::sql(['nombre' => 'p.nombre', 'precio' => 'p.precio'], 'p.sku', 'p.id');
 *   ... ORDER BY $orden
 *   Orden::th('nombre', 'Producto')     // encabezado con enlace e indicador ▲ ▼
 */
class Orden
{
    private static $clave = '';
    private static $dir = 'asc';

    /**
     * Devuelve la expresión ORDER BY para la columna pedida, o $defecto si no hay una válida.
     * $desempate (p. ej. la llave primaria) deja el orden estable entre páginas.
     */
    public static function sql(array $mapa, $defecto, $desempate = '')
    {
        $o = get('o');
        if ($o === '' || !isset($mapa[$o])) {
            self::$clave = '';
            return $defecto;
        }
        self::$clave = $o;
        self::$dir = get('d') === 'desc' ? 'desc' : 'asc';
        $d = strtoupper(self::$dir);
        $sql = $mapa[$o] . ' ' . $d;
        return $desempate !== '' ? $sql . ', ' . $desempate . ' ' . $d : $sql;
    }

    /** Parámetros del orden actual para conservarlo en enlaces de página y en las solicitudes de bloques. */
    public static function params()
    {
        return self::$clave === '' ? [] : ['o' => self::$clave, 'd' => self::$dir];
    }

    /** ¿El usuario escogió un orden distinto del predeterminado? */
    public static function activo()
    {
        return self::$clave !== '';
    }

    /** Encabezado <th> ordenable: el primer clic ordena de menor a mayor (A→Z); el siguiente, al revés. */
    public static function th($clave, $etiqueta, $clase = '')
    {
        $activa = self::$clave === $clave;
        $siguiente = $activa && self::$dir === 'asc' ? 'desc' : 'asc';
        $params = [];
        foreach ($_GET as $k => $v) {
            if (!in_array($k, ['r', 'p', 'o', 'd', 'bloque'], true) && is_string($v) && $v !== '') {
                $params[$k] = get($k);
            }
        }
        $href = url(get('r'), $params + ['o' => $clave, 'd' => $siguiente]);
        $ico = $activa ? (self::$dir === 'asc' ? '▲' : '▼') : '↕';
        $titulo = 'Ordenar por ' . mb_strtolower($etiqueta, 'UTF-8') . ($siguiente === 'asc' ? ' (menor a mayor, A→Z)' : ' (mayor a menor, Z→A)');
        return '<th class="ordenable' . ($activa ? ' ordenada' : '') . ($clase !== '' ? ' ' . e($clase) : '') . '"'
            . ($activa ? ' aria-sort="' . (self::$dir === 'asc' ? 'ascending' : 'descending') . '"' : '') . '>'
            . '<a href="' . e($href) . '" data-ordenar title="' . e($titulo) . '">' . e($etiqueta)
            . '<span class="orden-ico" aria-hidden="true">' . $ico . '</span></a></th>';
    }
}
