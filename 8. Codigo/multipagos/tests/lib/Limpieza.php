<?php
/**
 * Retiro de registros operativos de prueba (solo DEV/UAT).
 *
 * Las ventas, transacciones, otros servicios y movimientos son inmutables por
 * diseño (triggers). Para limpiar datos de PRUEBA se quitan los triggers, se
 * borran únicamente los registros de los usuarios indicados y se vuelven a
 * crear los triggers ejecutando de nuevo el script 03 (que es re-ejecutable).
 * Al final se verifica que los 14 triggers de operaciones sigan activos.
 */
/** $revertirStock = false para datos sintéticos que nunca movieron el stock real. */
function retirar_operaciones_de($whereUsuarios, array $params = [], $revertirStock = true)
{
    if (config('app.entorno') === 'prod') {
        throw new RuntimeException('No se permite en producción.');
    }
    $ids = array_map('intval', array_column(Db::all('SELECT id FROM usuarios WHERE ' . $whereUsuarios, $params), 'id'));
    if (!$ids) {
        return ['transacciones' => 0, 'ventas_servicios' => 0, 'ventas' => 0, 'movimientos' => 0, 'arqueos' => 0, 'gastos' => 0];
    }
    $lista = implode(',', $ids);
    $pdo = Db::pdo();
    foreach (['mov', 'ven', 'tra', 'vs', 'arq', 'arqd', 'gas'] as $t) {
        $pdo->exec(Ambientes::sql("DROP TRIGGER IF EXISTS trg_{$t}_no_delete"));
    }
    $r = [];
    try {
        // Antes de borrar movimientos, se revierte su efecto en el stock de los productos que se conservan
        if ($revertirStock) Db::exec("UPDATE productos p JOIN (SELECT producto_id, SUM(sentido * cantidad) neto FROM movimientos
            WHERE usuario_id IN ($lista) AND estado = 1 GROUP BY producto_id) m ON m.producto_id = p.id SET p.stock_actual = GREATEST(0, p.stock_actual - m.neto)");
        $r['movimientos'] = borrar_por_lotes("DELETE FROM movimientos WHERE usuario_id IN ($lista)");
        $r['ventas'] = borrar_por_lotes("DELETE FROM ventas WHERE usuario_id IN ($lista)");
        $r['transacciones'] = borrar_por_lotes("DELETE FROM transacciones WHERE usuario_id IN ($lista)");
        $r['ventas_servicios'] = borrar_por_lotes("DELETE FROM ventas_servicios WHERE usuario_id IN ($lista)");
        borrar_por_lotes("DELETE FROM arqueo_detalle WHERE arqueo_id IN (SELECT id FROM arqueos WHERE usuario_id IN ($lista))");
        $r['arqueos'] = borrar_por_lotes("DELETE FROM arqueos WHERE usuario_id IN ($lista)");
        Db::exec("UPDATE gastos SET anulado_por = NULL WHERE anulado_por IN ($lista) AND usuario_id NOT IN ($lista)");
        $r['gastos'] = borrar_por_lotes("DELETE FROM gastos WHERE usuario_id IN ($lista)");
    } finally {
        restaurar_triggers_sprint2();
    }
    return $r;
}

function borrar_por_lotes($sql)
{
    $total = 0;
    do {
        $n = Db::exec($sql . ' LIMIT 20000');
        $total += $n;
    } while ($n > 0);
    return $total;
}

function restaurar_triggers_sprint2()
{
    require_once APP_ROOT . '/app/lib/sql.php';
    // El script 10 vuelve a dejar la edición controlada del Administrador (transacciones y ventas)
    foreach (['03_esquema_sprint2.sql', '06_esquema_sprint3.sql', '10_ajustes_ciclo1_sprint2.sql', '11_ajustes_ciclo2_sprint2.sql'] as $archivo) {
        $sql = str_replace('USE multipagos_cyg;', '', file_get_contents(config('sql_dir') . DIRECTORY_SEPARATOR . $archivo));
        foreach (dividir_sql($sql) as $s) {
            Db::pdo()->exec(Ambientes::sql($s));
        }
    }
    $n = (int) Db::val("SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE()
        AND EVENT_OBJECT_TABLE IN ('movimientos', 'ventas', 'transacciones', 'ventas_servicios', 'arqueos', 'arqueo_detalle', 'gastos')
        AND (TRIGGER_NAME LIKE 'trg\_%\_no\_%' OR TRIGGER_NAME = 'trg_gas_solo_anular')");
    if ($n !== 14) {
        throw new RuntimeException("ATENCIÓN: hay $n triggers de inmutabilidad de operaciones; deben ser 14.");
    }
}
