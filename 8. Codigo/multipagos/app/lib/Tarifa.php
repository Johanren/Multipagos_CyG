<?php
/**
 * Valor del servicio de una transacción financiera (5.1.2).
 *   RN-SER-05  menor a $10.000               → $0
 *   RN-SER-01  $10.000 a $399.999            → $1.000
 *   RN-SER-02  $400.000 a $599.999           → $1.500
 *   RN-SER-03  $600.000 a $799.999           → $2.000
 *   RN-SER-04  $800.000 a $1.000.000         → $3.000
 *   RN-SER-06  mayor a $1.000.000            → no se permite registrar
 * El navegador repite este cálculo solo para mostrarlo; el valor que se
 * guarda siempre lo calcula el servidor (RN-GEN-01).
 */
class Tarifa
{
    const MAXIMO = 1000000;
    const MENSAJE_MAXIMO = 'El valor máximo de transacción es de $1.000.000. No es posible registrar el servicio.';

    /** [desde, hasta, valor, regla] */
    public static function rangos()
    {
        return [
            [0, 9999, 0, 'RN-SER-05'],
            [10000, 399999, 1000, 'RN-SER-01'],
            [400000, 599999, 1500, 'RN-SER-02'],
            [600000, 799999, 2000, 'RN-SER-03'],
            [800000, self::MAXIMO, 3000, 'RN-SER-04'],
        ];
    }

    /**
     * Valor del servicio para $valor (entero COP).
     * Devuelve null si supera el máximo (RN-SER-06) o si no es un entero válido.
     */
    public static function servicio($valor)
    {
        if (!is_int($valor) || $valor < 0 || $valor > self::MAXIMO) {
            return null;
        }
        foreach (self::rangos() as $r) {
            if ($valor >= $r[0] && $valor <= $r[1]) {
                return $r[2];
            }
        }
        return null;
    }

    /**
     * Regla de cobro de cada tipo de transacción (paramétrica «Tipos de transacción»).
     * Solicitud del 25/11/2026: recargas, apuestas y transacción familiar en $0;
     * giros a Venezuela 8 %; SOAT digitado mientras se define el nuevo proveedor.
     */
    const REGLAS = [
        'rangos'     => 'Tabla por rangos (RN-SER-01 a 05)',
        'cero'       => 'Sin valor de venta ($0)',
        'porcentaje' => 'Porcentaje del valor de la transacción',
        'manual'     => 'Valor digitado por el usuario',
    ];

    /** Porcentaje en centésimas (8,00 % → 800) para calcular con enteros. */
    private static function centesimas($porcentaje)
    {
        return (int) round((float) $porcentaje * 100);
    }

    /**
     * Valor del servicio según la regla del tipo de transacción.
     * $tipo = fila de tipos_transaccion (regla, porcentaje); $digitado = valor que
     * escribe el usuario, solo para la regla «manual».
     * Devuelve null si el valor no es válido o falta el valor digitado.
     */
    public static function porTipo(array $tipo, $valor, $digitado = null)
    {
        if (!is_int($valor) || $valor < 0 || $valor > self::MAXIMO) {
            return null;
        }
        $regla = isset($tipo['regla']) ? $tipo['regla'] : 'rangos';
        switch ($regla) {
            case 'cero':
                return 0;
            case 'porcentaje':
                // Redondeo al peso más cercano: $100.000 × 8 % = $8.000; $30.000 × 8 % = $2.400
                return intdiv($valor * self::centesimas($tipo['porcentaje']) + 5000, 10000);
            case 'manual':
                return is_int($digitado) && $digitado >= 0 && $digitado <= self::MAXIMO ? $digitado : null;
            default:
                return self::servicio($valor);
        }
    }

    /** Texto de la regla de un tipo (para pantallas y bitácora). */
    public static function descripcionTipo(array $tipo, $valor = null)
    {
        $regla = isset($tipo['regla']) ? $tipo['regla'] : 'rangos';
        if ($regla === 'porcentaje') {
            return rtrim(rtrim(number_format((float) $tipo['porcentaje'], 2, ',', '.'), '0'), ',') . ' % del valor de la transacción';
        }
        if ($regla === 'rangos') {
            return $valor === null ? self::REGLAS['rangos'] : 'Tabla por rangos · ' . self::regla($valor);
        }
        return self::REGLAS[$regla];
    }

    /** Regla aplicada (para mostrar y auditar). */
    public static function regla($valor)
    {
        if (!is_int($valor) || $valor > self::MAXIMO) {
            return 'RN-SER-06';
        }
        foreach (self::rangos() as $r) {
            if ($valor >= $r[0] && $valor <= $r[1]) {
                return $r[3];
            }
        }
        return '';
    }
}
