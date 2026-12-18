<?php
$sem = ['verde' => ['verde', 'Resultado positivo'], 'rojo' => ['rojo', 'Resultado negativo'], 'ambar' => ['ambar', 'Sin utilidad ni pérdida']][$c['semaforo']];
$totSemana = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
foreach ($c['gastos'] as $g) {
    foreach ($g as $s => $v) { $totSemana[$s] += $v; }
}
?>
<form class="tarjeta filtros" method="get" action="<?= e(base_url() . '/index.php') ?>">
  <input type="hidden" name="r" value="pyg/consolidado">
  <label class="campo"><span>Mes</span>
    <select name="mes"><?php foreach ($meses as $k => $etq): ?><option value="<?= e($k) ?>"<?= $k === $mesSel ? ' selected' : '' ?>><?= e($etq) ?></option><?php endforeach; ?></select></label>
  <label class="campo campo-ro"><span>Mes (texto)</span><input type="text" value="<?= e(ucfirst($c['nombreMes']) . ' de ' . $c['anio']) ?>" readonly tabindex="-1"></label>
  <div class="filtros-btn">
    <button class="btn btn-tinta" type="submit"><?= icon('filter') ?>Consultar</button>
    <a class="btn btn-suave" href="<?= e(url('pyg/consolidado')) ?>" title="Quita los filtros y vuelve al mes en curso">Limpiar</a>
    <?php if ($puedeGastos): ?><a class="btn btn-primario" href="<?= e(url('pyg/gastos', ['mes' => $mesSel])) ?>"><?= icon('plus') ?>Registrar gastos</a><?php endif; ?>
    <a class="btn btn-exito-solido" href="<?= e(url('reportes/utilidad', ['rep' => 'utilidad_neta', 'anio' => $c['anio']])) ?>"><?= icon('chart') ?>Utilidad del año</a>
  </div>
</form>

<section class="pyg-resultado pyg-<?= e($sem[0]) ?>">
  <div><span>Subtotal de ventas</span><strong><?= money($c['subVentas']) ?></strong></div>
  <div class="pyg-op">−</div>
  <div><span>Subtotal de gastos</span><strong><?= money($c['subGastos']) ?></strong></div>
  <div class="pyg-op">=</div>
  <div class="pyg-total"><span>Total del mes</span><strong data-semaforo="<?= e($c['semaforo']) ?>"><?= money($c['total']) ?></strong><small><?= e($sem[1]) ?></small></div>
</section>

<div class="rejilla-2">
  <section class="tarjeta tarjeta-tabla">
    <header class="tarjeta-cab"><h2>Ventas semanales</h2><span class="suave">Calculadas · solo lectura</span></header>
    <div class="tabla-scroll">
      <table class="tabla">
        <thead><tr><th>Período</th><th>Días</th><th class="num">Serv. financieros</th><th class="num">Otros servicios</th><th class="num">Artículos</th><th class="num">Venta</th></tr></thead>
        <tbody>
        <?php foreach ($c['semanas'] as $s): ?>
          <tr><td class="nowrap"><strong><?= e($s['nombre']) ?></strong></td><td class="nowrap"><?= e($s['rango']) ?></td>
            <td class="num"><?= money($s['ventas']['financieros']) ?></td><td class="num"><?= money($s['ventas']['otros']) ?></td>
            <td class="num"><?= money($s['ventas']['articulos']) ?></td><td class="num"><b><?= money($s['ventas']['total']) ?></b></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td colspan="5"><b>Subtotal de ventas</b></td><td class="num"><b><?= money($c['subVentas']) ?></b></td></tr></tfoot>
      </table>
    </div>
    <p class="nota-pie nota-tabla"><?= icon('alert') ?>Venta = valor del servicio de las transacciones financieras + otros servicios + venta de artículos de los días del rango.</p>
  </section>

  <section class="tarjeta tarjeta-tabla">
    <header class="tarjeta-cab"><h2>Gastos del mes</h2><?php if ($puedeGastos): ?><a class="enlace" href="<?= e(url('pyg/gastos', ['mes' => $mesSel])) ?>">Registrar</a><?php endif; ?></header>
    <div class="tabla-scroll">
      <table class="tabla">
        <thead><tr><th>Concepto</th><th class="num">S1</th><th class="num">S2</th><th class="num">S3</th><th class="num">S4</th><th class="num">Total</th></tr></thead>
        <tbody>
        <?php foreach (Pyg::conceptos() as $k => $etq): $g = $c['gastos'][$k]; ?>
          <tr><td><strong><?= e($etq) ?></strong></td>
            <?php for ($s = 1; $s <= 4; $s++): ?><td class="num"><?= $g[$s] ? money($g[$s]) : '<span class="suave">—</span>' ?></td><?php endfor; ?>
            <td class="num"><b><?= money(array_sum($g)) ?></b></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td><b>Subtotal</b></td><?php for ($s = 1; $s <= 4; $s++): ?><td class="num"><?= money($totSemana[$s]) ?></td><?php endfor; ?>
          <td class="num"><b><?= money($c['subGastos']) ?></b></td></tr></tfoot>
      </table>
    </div>
  </section>
</div>
<p class="nota-pie"><?= icon('alert') ?>Semáforo: verde si el total del mes es positivo, rojo si es negativo. Los gastos se capturan por semana y se consolidan en el mes (PD-07).</p>
