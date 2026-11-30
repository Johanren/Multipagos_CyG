<?php
/**
 * PYG mensual (sección 9; CA-15; PD-07 y PD-08 v1.2).
 * Ventas semanales automáticas (servicios financieros, otros servicios y
 * artículos) − gastos registrados por semana = resultado del mes.
 */
class Pyg
{
    const MAX_VALOR = 999999999;

    /** 9.2: conceptos de gasto. */
    public static function conceptos()
    {
        return ['arriendo' => 'Arriendo', 'energia' => 'Energía', 'acueducto' => 'Acueducto', 'internet' => 'Internet',
                'donacion' => 'Donación', 'otros' => 'Otros'];
    }

    /** Semáforo (9.3): verde si el total es positivo, rojo si es negativo; en cero, neutro. */
    public static function semaforo($total)
    {
        return $total > 0 ? 'verde' : ($total < 0 ? 'rojo' : 'ambar');
    }

    public static function consolidado($anio, $mes)
    {
        $semanas = [];
        foreach (Consolidado::semanas($anio, $mes) as $s) {
            $v = Consolidado::ventasEntre($s[2], $s[3]);
            $semanas[$s[0]] = ['n' => $s[0], 'nombre' => $s[1], 'rango' => $s[4], 'desde' => $s[2], 'hasta' => $s[3], 'ventas' => $v];
        }
        $gastos = [];
        foreach (self::conceptos() as $k => $etq) {
            $gastos[$k] = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
        }
        foreach (Db::all('SELECT concepto, semana, SUM(valor) v FROM gastos WHERE anio = ? AND mes = ? AND estado = 1 GROUP BY concepto, semana', [$anio, $mes]) as $g) {
            $gastos[$g['concepto']][(int) $g['semana']] = (int) $g['v'];
        }
        $subVentas = array_sum(array_map(function ($s) { return $s['ventas']['total']; }, $semanas));
        $subGastos = 0;
        foreach ($gastos as $porSemana) {
            $subGastos += array_sum($porSemana);
        }
        $total = $subVentas - $subGastos;
        return ['anio' => $anio, 'mes' => $mes, 'nombreMes' => Consolidado::nombreMes($mes), 'semanas' => $semanas, 'gastos' => $gastos,
                'subVentas' => $subVentas, 'subGastos' => $subGastos, 'total' => $total, 'semaforo' => self::semaforo($total)];
    }
}
