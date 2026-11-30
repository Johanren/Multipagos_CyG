<?php
/**
 * Totales de ventas que consumen el arqueo, el PYG y los reportes.
 *
 * «Ventas» (PD-05, PD-08 v1.2) = ventas de servicios financieros + otros
 * servicios + venta de artículos. De una transacción financiera, la venta
 * del local es el VALOR DEL SERVICIO (lo que cobra según la tarifa); el valor
 * transado es dinero del cliente que entra y sale por la plataforma.
 */
class Consolidado
{
    /** ['financieros' => int, 'otros' => int, 'articulos' => int, 'total' => int] entre dos fechas (inclusive). */
    public static function ventasEntre($desde, $hasta)
    {
        // Resúmenes diarios (script 08): mantenidos por la base de datos en cada registro
        $f = (int) Db::val('SELECT COALESCE(SUM(valor_servicio), 0) FROM resumen_transacciones WHERE fecha BETWEEN ? AND ?', [$desde, $hasta]);
        $o = (int) Db::val('SELECT COALESCE(SUM(total), 0) FROM resumen_otros WHERE fecha BETWEEN ? AND ?', [$desde, $hasta]);
        $a = (int) Db::val('SELECT COALESCE(SUM(total), 0) FROM resumen_ventas WHERE fecha BETWEEN ? AND ?', [$desde, $hasta]);
        return ['financieros' => $f, 'otros' => $o, 'articulos' => $a, 'total' => $f + $o + $a];
    }

    /** Ventas por día en un rango: ['Y-m-d' => total] (solo días con ventas). */
    public static function ventasPorDia($desde, $hasta)
    {
        $r = [];
        foreach ([['resumen_transacciones', 'valor_servicio'], ['resumen_otros', 'total'], ['resumen_ventas', 'total']] as $t) {
            foreach (Db::all("SELECT fecha, SUM({$t[1]}) v FROM {$t[0]} WHERE fecha BETWEEN ? AND ? GROUP BY fecha", [$desde, $hasta]) as $f) {
                $r[$f['fecha']] = (isset($r[$f['fecha']]) ? $r[$f['fecha']] : 0) + (int) $f['v'];
            }
        }
        ksort($r);
        return $r;
    }

    /**
     * Semanas del PYG (9.1): 01–08, 09–16, 17–24 y 25–fin de mes.
     * @return array [[n, 'Semana 1', 'Y-m-d desde', 'Y-m-d hasta', '01 al 08'], …]
     */
    public static function semanas($anio, $mes)
    {
        $ultimo = (int) date('t', mktime(0, 0, 0, $mes, 1, $anio));
        $rangos = [[1, 8], [9, 16], [17, 24], [25, $ultimo]];
        $r = [];
        foreach ($rangos as $i => $x) {
            $r[] = [$i + 1, 'Semana ' . ($i + 1), sprintf('%04d-%02d-%02d', $anio, $mes, $x[0]), sprintf('%04d-%02d-%02d', $anio, $mes, $x[1]),
                sprintf('%02d al %02d', $x[0], $x[1])];
        }
        return $r;
    }

    /** Semana del mes (1 a 4) de un día. */
    public static function semanaDe($dia)
    {
        $dia = (int) $dia;
        return $dia <= 8 ? 1 : ($dia <= 16 ? 2 : ($dia <= 24 ? 3 : 4));
    }

    public static function nombreMes($mes)
    {
        $m = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
        return $m[(int) $mes];
    }

    /** Lee un mes "AAAA-MM" de la petición; por defecto el mes en curso. Devuelve [anio, mes]. */
    public static function mesDe($valor)
    {
        if (is_string($valor) && preg_match('/^(20\d\d)-(0[1-9]|1[0-2])$/', $valor, $m)) {
            return [(int) $m[1], (int) $m[2]];
        }
        return [(int) date('Y'), (int) date('n')];
    }
}
