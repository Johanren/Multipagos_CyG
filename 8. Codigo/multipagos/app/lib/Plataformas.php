<?php
/**
 * Relación entre plataformas y tipos de transacción por palabra clave.
 * Una plataforma puede tener varias palabras separadas por coma (ej. «MOVI, MOVIIRED»).
 * Un tipo pertenece a la plataforma si su nombre contiene alguna de las palabras
 * (sin distinguir mayúsculas ni tildes). Una plataforma SIN palabra clave (p. ej. «NO APLICA»)
 * solo admite los tipos que no son de ninguna otra plataforma (ciclo de pruebas 2, 17/12/2026).
 */
class Plataformas
{
    /** «puntored ,  Movi» → «PUNTORED, MOVI» (sin repetidas ni vacías). */
    public static function normalizarClaves($texto)
    {
        $claves = [];
        foreach (explode(',', (string) $texto) as $c) {
            $c = mb_strtoupper(trim(preg_replace('/\s+/u', ' ', $c)), 'UTF-8');
            if ($c !== '' && !in_array($c, $claves, true)) {
                $claves[] = $c;
            }
        }
        return implode(', ', $claves);
    }

    /** Lista de palabras clave de una plataforma. */
    public static function claves($texto)
    {
        $t = self::normalizarClaves($texto);
        return $t === '' ? [] : explode(', ', $t);
    }

    /** Texto en mayúsculas y sin tildes, para comparar. */
    public static function plano($texto)
    {
        $t = mb_strtoupper((string) $texto, 'UTF-8');
        return strtr($t, ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N']);
    }

    /** ¿El nombre contiene alguna de las palabras clave? */
    private static function contiene($nombreTipo, array $claves)
    {
        $nombre = self::plano($nombreTipo);
        foreach ($claves as $c) {
            if ($c !== '' && strpos($nombre, self::plano($c)) !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * ¿El tipo de transacción corresponde a la plataforma?
     * $todasLasClaves: palabras clave de todas las plataformas activas (texto «A, B» o lista); con ellas,
     * una plataforma sin palabra clave solo admite los tipos que no contienen ninguna. Sin ellas, admite todos.
     */
    public static function coincide($nombreTipo, $palabrasClave, $todasLasClaves = null)
    {
        $claves = self::claves($palabrasClave);
        if ($claves) {
            return self::contiene($nombreTipo, $claves);
        }
        if ($todasLasClaves === null) {
            return true;
        }
        return !self::contiene($nombreTipo, self::claves(is_array($todasLasClaves) ? implode(',', $todasLasClaves) : $todasLasClaves));
    }

    /** Todas las palabras clave de una lista de plataformas (filas con «palabra_clave»), como texto «A, B». */
    public static function todasLasClaves(array $plataformas)
    {
        return self::normalizarClaves(implode(',', array_column($plataformas, 'palabra_clave')));
    }

    /** Nombres de los tipos (filas con «nombre») que corresponden a las palabras clave. */
    public static function tiposDe($palabrasClave, array $tipos, $todasLasClaves = null)
    {
        $r = [];
        foreach ($tipos as $t) {
            if (self::coincide($t['nombre'], $palabrasClave, $todasLasClaves)) {
                $r[] = $t['nombre'];
            }
        }
        return $r;
    }
}
