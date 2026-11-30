<?php
/**
 * Retira los datos sintéticos de las pruebas de carga y de integración (solo DEV/UAT).
 *
 *   php tests/carga/limpiar_volumen.php [--dejar=1000]
 *
 * --dejar=N  deja el catálogo con N productos en total (completa con productos
 *            de la categoría "Volumen QA" si faltan, o retira los sobrantes).
 * Los registros sintéticos de bitácora (user agent "Volumen/1.0") se retiran
 * quitando y volviendo a crear los triggers de inmutabilidad en una sola operación.
 * Los registros reales de bitácora NO se tocan.
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__, 2) . '/app/bootstrap.php';
if (config('app.entorno') === 'prod') {
    fwrite(STDERR, "No se permite en producción.\n");
    exit(1);
}
$o = getopt('', ['dejar:']);
$dejar = isset($o['dejar']) ? max(0, (int) $o['dejar']) : 1000;

// 0) Operaciones sintéticas del Sprint 2 (usuario vol.operador) y de las pruebas (qa_*)
require dirname(__DIR__) . '/lib/Limpieza.php';
$ops = retirar_operaciones_de("usuario = 'vol.operador'", [], false);   // sintéticas: nunca movieron el stock
$qa = retirar_operaciones_de("usuario LIKE 'qa\_%'");
printf("Operaciones retiradas → sintéticas: %s · de pruebas QA: %s
", json_encode($ops), json_encode($qa));
Db::exec("DELETE FROM usuarios WHERE usuario = 'vol.operador'");
$catQA = (int) Db::val("SELECT id FROM categorias WHERE codigo = 'QAP'");
if ($catQA && !(int) Db::val('SELECT COUNT(*) FROM movimientos m JOIN productos p ON p.id = m.producto_id WHERE p.categoria_id = ?', [$catQA])) {
    Db::exec('DELETE FROM productos WHERE categoria_id = ?', [$catQA]);
    Db::exec('DELETE FROM categorias WHERE id = ?', [$catQA]);
}
Db::exec("DELETE s FROM servicios s LEFT JOIN ventas_servicios v ON v.servicio_id = s.id WHERE v.id IS NULL AND s.nombre LIKE 'Copia QA %'");

// 1) Artefactos de las pruebas de integración
$prod = Db::exec("DELETE FROM productos WHERE nombre LIKE 'Gorra QA %' OR nombre LIKE 'Mug QA %' OR nombre LIKE 'Huérfano %'
    OR nombre LIKE '%<script>%' OR nombre = 'Caimán mariposa dorado'");
$serv = Db::exec("DELETE FROM servicios WHERE nombre LIKE 'Plastificado %' OR nombre LIKE 'Billetera %' OR nombre LIKE 'Doble %'
    OR nombre LIKE 'ModalDoble %' OR nombre LIKE 'CSRF %' OR nombre LIKE 'Origen %' OR nombre LIKE 'Precio %'");
$cat = Db::exec("DELETE c FROM categorias c LEFT JOIN productos p ON p.categoria_id = c.id
    WHERE p.id IS NULL AND (c.nombre LIKE 'Inactiva %' OR c.nombre LIKE 'Modal %')");
$usr = Db::exec("DELETE FROM usuarios WHERE usuario LIKE 'vol.usuario%' OR usuario LIKE 'qa\\_temp%'");
echo "Retirados de pruebas: $prod productos, $serv servicios, $cat categorías, $usr usuarios\n";

// 2) Catálogo con N productos
$total = (int) Db::val('SELECT COUNT(*) FROM productos');
if ($total > $dejar) {
    $sobran = $total - $dejar;
    $n = Db::exec("DELETE p FROM productos p WHERE p.sku LIKE 'VOL-%' AND NOT EXISTS (SELECT 1 FROM movimientos m WHERE m.producto_id = p.id)
        AND p.id IN (SELECT id FROM (SELECT id FROM productos WHERE sku LIKE 'VOL-%' ORDER BY sku DESC LIMIT " . (int) $sobran . ") x)");
    echo "Catálogo: se retiraron $n productos de volumen\n";
} elseif ($total < $dejar) {
    passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/sembrar_volumen.php') . ' --productos=' . ($dejar - $total) . ' --bitacora=0 --usuarios=0');
}
Db::exec("UPDATE categorias SET nombre = 'Pruebas de volumen', descripcion = 'Productos de prueba para revisar la paginación (se pueden desactivar)' WHERE codigo = 'VOL'");

// 3) Bitácora sintética (los triggers se restablecen en la misma operación)
$sinteticos = (int) Db::val("SELECT COUNT(*) FROM bitacora WHERE user_agent = 'Volumen/1.0'");
if ($sinteticos > 0) {
    $pdo = Db::pdo();
    $pdo->exec(Ambientes::sql('DROP TRIGGER IF EXISTS trg_bitacora_no_delete'));
    try {
        do {
            $n = Db::exec("DELETE FROM bitacora WHERE user_agent = 'Volumen/1.0' LIMIT 20000");
        } while ($n > 0);
    } finally {
        $pdo->exec(Ambientes::sql("CREATE TRIGGER trg_bitacora_no_delete BEFORE DELETE ON bitacora FOR EACH ROW
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La bitacora de auditoria no se puede eliminar'"));
    }
    echo "Bitácora: se retiraron $sinteticos registros sintéticos (los reales se conservan)\n";
}
$trig = (int) Db::val("SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND EVENT_OBJECT_TABLE = 'bitacora'");
if ($trig !== 2) {
    fwrite(STDERR, "ATENCIÓN: la bitácora tiene $trig trigger(s) de protección; deben ser 2.\n");
    exit(1);
}
Db::exec('DELETE FROM login_intentos');
Db::exec('OPTIMIZE TABLE bitacora, productos');

printf("Estado final → productos: %s · servicios: %s · categorías: %s · usuarios: %s · bitácora: %s · protección de bitácora: activa\n",
    numero(Db::val('SELECT COUNT(*) FROM productos')), numero(Db::val('SELECT COUNT(*) FROM servicios')),
    numero(Db::val('SELECT COUNT(*) FROM categorias')), numero(Db::val('SELECT COUNT(*) FROM usuarios')),
    numero(Db::val('SELECT COUNT(*) FROM bitacora')));
