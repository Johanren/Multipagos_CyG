<?php $ok = $a['estado'] === 'cuadrado'; $grupoActual = null; ?>
<section class="tarjeta ficha">
  <header class="ficha-cab">
    <div class="ficha-ico ficha-<?= $ok ? 'azul' : 'rojo' ?>"><?= icon('cash') ?></div>
    <div><span class="sobre">Arqueo N.º <?= (int) $a['id'] ?></span><h2>Arqueo del <?= e(date('d/m/Y H:i:s', strtotime($a['creado_en']))) ?></h2></div>
    <span class="chip chip-<?= $ok ? 'verde' : 'rojo' ?>"><?= $ok ? 'Cuadrado' : 'Con diferencia' ?></span>
  </header>
  <div class="stock-visor">
    <div><span>Valor total arqueo</span><strong class="<?= $ok ? 't-verde' : 't-rojo' ?>"><?= money($a['total']) ?></strong></div>
    <div><span>Rango válido</span><strong class="cifra-sm"><?= money($a['meta']) ?> – <?= money((int) $a['meta'] + (int) $a['tolerancia']) ?></strong></div>
    <div><span>Diferencia</span><strong class="<?= $ok ? '' : 't-rojo' ?>"><?= (int) $a['diferencia'] === 0 ? '$0' : ((int) $a['diferencia'] > 0 ? '+' : '−') . money(abs((int) $a['diferencia'])) ?></strong></div>
  </div>
  <?php if (!$ok): ?><div class="aviso aviso-error"><?= icon('alert') ?><span><?= e(Arqueo::mensaje((int) $a['total'])) ?></span></div><?php endif; ?>
  <div class="tabla-scroll">
    <table class="tabla tabla-mini tabla-arqueo-ver">
      <thead><tr><th>Concepto</th><th class="num">Valor</th><th>Observación</th></tr></thead>
      <tbody>
      <?php foreach ($detalle as $d): ?>
        <tr<?= $d['codigo'] === 'ventas_dia' ? ' class="fila-calculada"' : '' ?>><td><?= e($d['concepto']) ?><?= $d['codigo'] === 'adicional' ? ' <span class="chip chip-gris">adicional</span>' : '' ?></td>
          <td class="num"><?= money($d['valor']) ?></td><td><?= e($d['observacion']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr><td><b>Valor total arqueo del día</b></td><td class="num"><b class="<?= $ok ? 't-verde' : 't-rojo' ?>"><?= money($a['total']) ?></b></td><td></td></tr></tfoot>
    </table>
  </div>
  <p class="suave">Registró: <?= e($a['usuario']) ?> · Ventas del día al guardar: <?= money($a['ventas_dia']) ?></p>
  <div class="form-botones"><a class="btn btn-suave" data-cancelar href="<?= e(url('arqueo/historico')) ?>"><?= icon('back') ?>Volver al histórico</a></div>
</section>
