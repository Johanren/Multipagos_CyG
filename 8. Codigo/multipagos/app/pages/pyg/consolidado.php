<?php
/**
 * PYG · Consolidado mensual (9.1 y 9.3). Todos los valores son calculados y de solo lectura.
 */
list($anio, $mes) = Consolidado::mesDe(get('mes'));
$c = Pyg::consolidado($anio, $mes);
$meses = [];
for ($i = 0; $i < 12; $i++) {
    $t = strtotime(date('Y-m-01') . " -$i months");
    if ((int) date('Y', $t) < 2026) {
        break;
    }
    $meses[date('Y-m', $t)] = ucfirst(Consolidado::nombreMes(date('n', $t))) . ' ' . date('Y', $t);
}
view('pyg/consolidado', [
    'tituloPagina' => 'PYG · Consolidado mensual', 'subtitulo' => 'PYG · Ventas semanales, gastos y resultado del mes',
    'c' => $c, 'meses' => $meses, 'mesSel' => sprintf('%04d-%02d', $anio, $mes),
    'puedeGastos' => Acl::puede('pyg', 'crear'),
]);
