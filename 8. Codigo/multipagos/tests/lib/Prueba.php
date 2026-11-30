<?php
/**
 * Mini marco de pruebas (sin dependencias externas).
 */
class Prueba
{
    private static $casos = [];
    private static $ok = 0;
    private static $fallos = [];
    private static $grupo = '';

    public static function grupo($nombre)
    {
        self::$grupo = $nombre;
    }

    public static function caso($id, $descripcion, callable $fn)
    {
        self::$casos[] = [self::$grupo, $id, $descripcion, $fn];
    }

    public static function correr($titulo)
    {
        $inicio = microtime(true);
        $salida = [];
        $grupoActual = null;
        $registro = [];
        foreach (self::$casos as $c) {
            list($grupo, $id, $desc, $fn) = $c;
            if ($grupo !== $grupoActual) {
                $salida[] = "\n\033[1m" . $grupo . "\033[0m";
                $grupoActual = $grupo;
            }
            $t = microtime(true);
            try {
                $fn();
                self::$ok++;
                $registro[] = ['id' => $id, 'grupo' => $grupo, 'caso' => $desc, 'ok' => true, 'ms' => (int) round((microtime(true) - $t) * 1000), 'detalle' => ''];
                $salida[] = sprintf("  \033[32m✔\033[0m %-9s %s \033[90m(%d ms)\033[0m", $id, $desc, (microtime(true) - $t) * 1000);
            } catch (Throwable $ex) {
                self::$fallos[] = [$id, $desc, $ex->getMessage()];
                $registro[] = ['id' => $id, 'grupo' => $grupo, 'caso' => $desc, 'ok' => false, 'ms' => (int) round((microtime(true) - $t) * 1000), 'detalle' => $ex->getMessage()];
                $salida[] = sprintf("  \033[31m✘\033[0m %-9s %s\n      → %s", $id, $desc, $ex->getMessage());
            }
        }
        $total = count(self::$casos);
        echo "\n\033[1;33m" . $titulo . "\033[0m\n" . implode("\n", $salida) . "\n\n";
        printf("Resultado: %d/%d pruebas superadas, %d fallidas · %.1f s\n", self::$ok, $total, count(self::$fallos), microtime(true) - $inicio);
        // Reporte opcional en JSON para los informes PU/QA: PRUEBAS_JSON=ruta
        $destino = getenv('PRUEBAS_JSON');
        if ($destino) {
            file_put_contents($destino, json_encode(['titulo' => $titulo, 'fecha' => date('c'), 'total' => $total, 'ok' => self::$ok,
                'fallidas' => count(self::$fallos), 'segundos' => round(microtime(true) - $inicio, 1), 'casos' => $registro],
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }
        return count(self::$fallos) === 0;
    }
}

function afirmar($condicion, $mensaje = 'La condición no se cumple')
{
    if (!$condicion) {
        throw new Exception($mensaje);
    }
}

function igual($esperado, $real, $mensaje = '')
{
    if ($esperado !== $real) {
        throw new Exception(($mensaje ? $mensaje . ': ' : '') . 'se esperaba ' . var_export($esperado, true) . ' y se obtuvo ' . var_export($real, true));
    }
}

function contiene($aguja, $pajar, $mensaje = '')
{
    if (strpos((string) $pajar, $aguja) === false) {
        throw new Exception(($mensaje ? $mensaje . ': ' : '') . 'no se encontró «' . mb_substr($aguja, 0, 80) . '»');
    }
}

function no_contiene($aguja, $pajar, $mensaje = '')
{
    if (strpos((string) $pajar, $aguja) !== false) {
        throw new Exception(($mensaje ? $mensaje . ': ' : '') . 'no debía aparecer «' . mb_substr($aguja, 0, 80) . '»');
    }
}

function lanza(callable $fn, $mensaje = 'Se esperaba una excepción')
{
    try {
        $fn();
    } catch (Throwable $ex) {
        return $ex;
    }
    throw new Exception($mensaje);
}
