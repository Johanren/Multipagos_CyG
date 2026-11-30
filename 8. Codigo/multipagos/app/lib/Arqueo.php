<?php
/**
 * Arqueo de caja (sección 8, CA-14, CA-19, CA-20).
 *
 * Regla de conciliación (8.3): el total (suma de todos los conceptos) debe dar
 * $26.000.000, con tolerancia hacia arriba hasta $26.001.000, ambos inclusive.
 * Dentro del rango: «cuadrado» (verde). Fuera: «con diferencia» (rojo + alerta).
 *
 * Primer concepto (v1.2): «Valor total Ventas del día», calculado por el sistema
 * con las ventas de servicios financieros, otros servicios y artículos del día;
 * no se puede editar (PD-05). Los demás conceptos salen de la paramétrica
 * «Conceptos de arqueo» (solicitud del 25/11/2026).
 */
class Arqueo
{
    const META = 26000000;
    const TOLERANCIA = 1000;
    const MAX_VALOR = 999999999;
    const MAX_EXTRAS = 10;

    /** Primer concepto: lo calcula el sistema y no se puede editar (PD-05). */
    const VENTAS_DIA = 'Valor total Ventas del día';
    const GRUPOS = ['Plataformas', 'Billetes', 'Monedas', 'Otros'];

    private static $catalogo = null;

    /** Conceptos activos de la paramétrica «Conceptos de arqueo» (codigo, nombre, grupo), agrupados y en orden. */
    public static function catalogo()
    {
        if (self::$catalogo === null) {
            self::$catalogo = Db::all("SELECT codigo, nombre, grupo FROM conceptos_arqueo WHERE estado = 1
                ORDER BY FIELD(grupo, 'Plataformas', 'Billetes', 'Monedas', 'Otros'), orden, nombre");
        }
        return self::$catalogo;
    }

    /** Olvida los conceptos leídos (tras cambiar la paramétrica en la misma solicitud). */
    public static function recargar()
    {
        self::$catalogo = null;
    }

    /** codigo => etiqueta: «Ventas del día» primero y luego los conceptos activos de la paramétrica. */
    public static function conceptos()
    {
        $c = ['ventas_dia' => self::VENTAS_DIA];
        foreach (self::catalogo() as $r) {
            $c[$r['codigo']] = $r['nombre'];
        }
        return $c;
    }

    /** Grupo visual de cada concepto. */
    public static function grupo($codigo)
    {
        if ($codigo === 'ventas_dia') { return 'Calculado'; }
        foreach (self::catalogo() as $r) {
            if ($r['codigo'] === $codigo) { return $r['grupo']; }
        }
        return 'Otros';
    }

    /** 'cuadrado' si META <= total <= META + TOLERANCIA; si no, 'diferencia'. */
    public static function estado($total)
    {
        return $total >= self::META && $total <= self::META + self::TOLERANCIA ? 'cuadrado' : 'diferencia';
    }

    /** Diferencia frente al rango válido (0 si está cuadrado; negativa si falta, positiva si sobra). */
    public static function diferencia($total)
    {
        if ($total < self::META) {
            return $total - self::META;
        }
        if ($total > self::META + self::TOLERANCIA) {
            return $total - (self::META + self::TOLERANCIA);
        }
        return 0;
    }

    public static function mensaje($total)
    {
        $d = self::diferencia($total);
        if ($d === 0) {
            return 'Arqueo cuadrado: el total está entre ' . money(self::META) . ' y ' . money(self::META + self::TOLERANCIA) . '.';
        }
        return $d < 0
            ? 'El arqueo no cuadra: faltan ' . money(-$d) . ' para llegar a ' . money(self::META) . '.'
            : 'El arqueo no cuadra: sobran ' . money($d) . ' por encima de ' . money(self::META + self::TOLERANCIA) . '.';
    }

    /**
     * Valida y guarda un arqueo. El servidor calcula las ventas del día y el total:
     * lo que envíe el navegador en esos campos se ignora (RN-GEN-01).
     *
     * @param array $valores  codigo => texto del valor (sin 'ventas_dia')
     * @param array $obs      codigo => observación
     * @param array $extras   [['concepto' => texto, 'valor' => texto, 'observacion' => texto], …]
     * @return array ['id', 'total', 'estado', 'errores' => []]
     */
    public static function guardar(array $valores, array $obs, array $extras, $usuarioId)
    {
        $errores = [];
        $lineas = [];
        $ahora = ahora();
        $ventas = Consolidado::ventasEntre(substr($ahora, 0, 10), substr($ahora, 0, 10));
        $orden = 0;
        foreach (self::conceptos() as $cod => $etq) {
            $o = isset($obs[$cod]) ? limpiar_texto((string) $obs[$cod]) : '';
            if (largo($o) > 500) {
                $errores['obs_' . $cod] = 'Máximo 500 caracteres.';
            }
            if ($cod === 'ventas_dia') {
                $v = $ventas['total'];
            } else {
                $v = parse_money(isset($valores[$cod]) ? (string) $valores[$cod] : '');
                if ($v === null || $v > self::MAX_VALOR) {
                    $errores['valor_' . $cod] = 'Valor entero en pesos, sin decimales ni negativos.';
                    $v = 0;
                }
            }
            $lineas[] = [++$orden, $cod, $etq, $v, $o];
        }
        $n = 0;
        foreach ($extras as $i => $x) {
            $concepto = limpiar_texto(isset($x['concepto']) ? (string) $x['concepto'] : '');
            $valorTxt = isset($x['valor']) ? trim((string) $x['valor']) : '';
            $o = limpiar_texto(isset($x['observacion']) ? (string) $x['observacion'] : '');
            if ($concepto === '' && ($valorTxt === '' || $valorTxt === '0') && $o === '') {
                continue;   // fila vacía
            }
            if (++$n > self::MAX_EXTRAS) {
                $errores['extras'] = 'Máximo ' . self::MAX_EXTRAS . ' conceptos adicionales.';
                break;
            }
            if ($concepto === '') {
                $errores['extra_concepto_' . $i] = 'El concepto es obligatorio.';
            } elseif (largo($concepto) > 200) {
                $errores['extra_concepto_' . $i] = 'Máximo 200 caracteres.';
            }
            $v = parse_money($valorTxt);
            if ($v === null || $v > self::MAX_VALOR) {
                $errores['extra_valor_' . $i] = 'Valor entero en pesos, sin decimales ni negativos.';
                $v = 0;
            }
            if (largo($o) > 500) {
                $errores['extra_obs_' . $i] = 'Máximo 500 caracteres.';
            }
            $lineas[] = [++$orden, 'adicional', $concepto, $v, $o];
        }
        $total = array_sum(array_column($lineas, 3));
        if ($errores) {
            return ['id' => null, 'total' => $total, 'estado' => self::estado($total), 'errores' => $errores];
        }
        $estado = self::estado($total);
        $id = Db::tx(function () use ($ahora, $lineas, $total, $estado, $ventas, $usuarioId) {
            $id = Db::insert('INSERT INTO arqueos (fecha, creado_en, ventas_dia, total, meta, tolerancia, estado, diferencia, usuario_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [substr($ahora, 0, 10), $ahora, $ventas['total'], $total, self::META, self::TOLERANCIA,
                $estado, self::diferencia($total), (int) $usuarioId]);
            foreach ($lineas as $l) {
                Db::exec('INSERT INTO arqueo_detalle (arqueo_id, orden, codigo, concepto, valor, observacion) VALUES (?, ?, ?, ?, ?, ?)',
                    [$id, $l[0], $l[1], $l[2], $l[3], $l[4]]);
            }
            return $id;
        });
        return ['id' => $id, 'total' => $total, 'estado' => $estado, 'errores' => [], 'ventas' => $ventas];
    }
}
