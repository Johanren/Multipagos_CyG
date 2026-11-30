<?php
/**
 * Concurrencia real: varios procesos crean productos al mismo tiempo en la
 * misma categoría. Verifica que nunca se repita un SKU ni se pierda un registro.
 *
 *   php tests/carga/concurrencia_sku.php [--procesos=12] [--por=25]
 * Usa la base de pruebas multipagos_cyg_test.
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__, 2) . '/app/bootstrap.php';
$GLOBALS['APP_CONFIG']['db']['nombre'] = 'multipagos_cyg_test';

$o = getopt('', ['procesos:', 'por:', 'trabajador:', 'cat:']);
if (isset($o['trabajador'])) {
    // Modo trabajador: crea $por productos lo más rápido posible
    $cat = (int) $o['cat'];
    $errores = 0;
    for ($i = 0; $i < (int) $o['por']; $i++) {
        for ($intento = 0; $intento < 5; $intento++) {
            try {
                Db::tx(function () use ($cat, $o, $i) {
                    $sku = Catalogo::siguienteSku($cat);
                    Db::exec('INSERT INTO productos (sku, nombre, categoria_id, precio) VALUES (?, ?, ?, 1000)',
                        [$sku, 'Concurrente ' . $o['trabajador'] . '-' . $i, $cat]);
                });
                break;
            } catch (PDOException $ex) {
                // Interbloqueo o espera agotada: se reintenta (comportamiento esperado bajo contención)
                if (!in_array($ex->errorInfo[1], [1205, 1213], true)) {
                    $errores++;
                    fwrite(STDERR, $ex->getMessage() . "\n");
                    break;
                }
            }
        }
    }
    exit($errores ? 1 : 0);
}

$P = isset($o['procesos']) ? (int) $o['procesos'] : 12;
$POR = isset($o['por']) ? (int) $o['por'] : 25;
Db::exec("DELETE FROM productos WHERE sku LIKE 'CON-%'");
Db::exec("INSERT IGNORE INTO categorias (codigo, nombre) VALUES ('CON', 'Concurrencia QA')");
$cat = (int) Db::val("SELECT id FROM categorias WHERE codigo = 'CON'");

$procs = [];
$t = microtime(true);
for ($w = 1; $w <= $P; $w++) {
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . " --trabajador=$w --por=$POR --cat=$cat";
    $procs[] = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, null, ['bypass_shell' => true]);
}
$fallos = 0;
foreach ($procs as $pr) {
    $fallos += proc_close($pr) !== 0 ? 1 : 0;
}
$dur = microtime(true) - $t;

$esperado = $P * $POR;
$total = (int) Db::val("SELECT COUNT(*) FROM productos WHERE sku LIKE 'CON-%'");
$unicos = (int) Db::val("SELECT COUNT(DISTINCT sku) FROM productos WHERE sku LIKE 'CON-%'");
$max = (int) Db::val("SELECT MAX(CAST(SUBSTRING(sku, 5) AS UNSIGNED)) FROM productos WHERE sku LIKE 'CON-%'");

printf("\nCONCURRENCIA DE SKU · %d procesos × %d productos simultáneos (%.1f s)\n", $P, $POR, $dur);
printf("Registros esperados: %d · guardados: %d · SKU únicos: %d · último consecutivo: CON-%03d\n", $esperado, $total, $unicos, $max);
$ok = !$fallos && $total === $esperado && $unicos === $esperado && $max === $esperado;
echo ($ok ? 'CUMPLE' : 'NO CUMPLE') . ": sin duplicados, sin pérdidas y consecutivo sin huecos\n";
exit($ok ? 0 : 1);
