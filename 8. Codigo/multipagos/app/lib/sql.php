<?php
/** Divide un script SQL en sentencias, respetando DELIMITER y cadenas. */
function dividir_sql($sql)
{
    $sentencias = [];
    $delim = ';';
    $actual = '';
    foreach (preg_split('/\R/', $sql) as $linea) {
        $t = trim($linea);
        if (preg_match('/^DELIMITER\s+(\S+)$/i', $t, $m)) {
            $delim = $m[1];
            continue;
        }
        if ($actual === '' && ($t === '' || strpos($t, '--') === 0)) {
            continue;
        }
        $actual .= $linea . "\n";
        if (substr(rtrim($actual), -strlen($delim)) === $delim) {
            $s = trim(substr(rtrim($actual), 0, -strlen($delim)));
            if ($s !== '') {
                $sentencias[] = $s;
            }
            $actual = '';
        }
    }
    if (trim($actual) !== '') {
        $sentencias[] = trim($actual);
    }
    return $sentencias;
}
