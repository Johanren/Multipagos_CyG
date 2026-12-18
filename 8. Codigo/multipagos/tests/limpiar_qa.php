<?php
/**
 * Retira los registros que dejan las pruebas automáticas en DEV/UAT:
 * operaciones de las cuentas qa_* (ventas, transacciones, otros servicios,
 * movimientos), los productos de la categoría «Pruebas QA» (QAP) y los
 * servicios «Copia QA …», «QA Libre …» y «QA Otro …». Restaura los triggers de inmutabilidad al terminar.
 *
 *   php tests/limpiar_qa.php
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';
require __DIR__ . '/lib/Limpieza.php';
if (config('app.entorno') === 'prod') {
    fwrite(STDERR, "No se permite en producción.\n");
    exit(1);
}
$r = retirar_operaciones_de("usuario LIKE 'qa\\_%'");
$cat = (int) Db::val("SELECT id FROM categorias WHERE codigo = 'QAP'");
$prod = 0;
if ($cat) {
    // Movimientos de otros usuarios sobre productos QAP (no debería haber) impedirían borrar: se informa
    $ajenos = (int) Db::val('SELECT COUNT(*) FROM movimientos m JOIN productos p ON p.id = m.producto_id WHERE p.categoria_id = ?', [$cat]);
    if ($ajenos === 0) {
        $prod = Db::exec('DELETE FROM productos WHERE categoria_id = ?', [$cat]);
        Db::exec('DELETE FROM categorias WHERE id = ?', [$cat]);
    } else {
        echo "Aviso: $ajenos movimientos de otros usuarios usan productos QAP; se dejan los productos.\n";
    }
}
$serv = Db::exec("DELETE s FROM servicios s LEFT JOIN ventas_servicios v ON v.servicio_id = s.id WHERE v.id IS NULL AND (s.nombre LIKE 'Copia QA %' OR s.nombre LIKE 'QA Libre %' OR s.nombre LIKE 'QA Otro %' OR s.nombre LIKE 'QA CONSULTOR%')");
printf("Pruebas QA retiradas → transacciones: %d · otros servicios: %d · ventas: %d · movimientos: %d · arqueos: %d · gastos: %d · productos QAP: %d · servicios QA: %d\n",
    $r["transacciones"], $r["ventas_servicios"], $r["ventas"], $r["movimientos"], $r["arqueos"], $r["gastos"], $prod, $serv);
echo "Protección de registros (triggers): activa\n";
