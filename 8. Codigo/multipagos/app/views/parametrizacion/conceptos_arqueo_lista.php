<?php
$activos = array_filter($conceptos, function ($c) { return (int) $c['estado'] === 1; });
$grupoActual = null;
?>
<section class="cinta-resumen">
  <div><span>Conceptos</span><strong><?= numero(count($conceptos) + 1) ?></strong></div>
  <div><span>Activos en el arqueo</span><strong><?= numero(count($activos) + 1) ?></strong></div>
  <?php if ($puedeCrear): ?>
    <a data-modal="Nuevo concepto de arqueo" class="btn btn-primario" href="<?= e(url('parametrizacion/conceptos', ['a' => 'nuevo'])) ?>"><?= icon('plus') ?>Nuevo concepto</a>
  <?php endif; ?>
</section>

<section class="tarjeta tarjeta-tabla">
  <header class="tarjeta-cab"><h2>Conceptos del arqueo de caja</h2><a class="enlace" href="<?= e(url('arqueo/diario')) ?>">Ir al arqueo</a></header>
  <div class="tabla-scroll">
    <table class="tabla tabla-arqueo">
      <thead><tr><th>Orden</th><th>Concepto</th><th class="num">Arqueos que lo usan</th><th>Estado</th><th class="acciones-col">Acciones</th></tr></thead>
      <tbody>
        <tr class="fila-grupo"><td colspan="5">Calculado</td></tr>
        <tr class="fila-calculada">
          <td><span class="codigo">—</span></td>
          <td><strong><?= e(Arqueo::VENTAS_DIA) ?></strong><small class="sub">Lo calcula el sistema con las ventas del día · fijo, no se edita</small></td>
          <td class="num">—</td><td><span class="estado estado-on">Activo</span></td><td class="acciones-col"><span class="chip chip-gris">Fijo</span></td>
        </tr>
      <?php foreach ($conceptos as $c): ?>
        <?php if ((int) $c['estado'] && $c['grupo'] !== $grupoActual): $grupoActual = $c['grupo']; ?>
          <tr class="fila-grupo"><td colspan="5"><?= e($c['grupo']) ?></td></tr>
        <?php elseif (!(int) $c['estado'] && $grupoActual !== '_off'): $grupoActual = '_off'; ?>
          <tr class="fila-grupo"><td colspan="5">Inactivos (no aparecen en el arqueo)</td></tr>
        <?php endif; ?>
        <tr<?= (int) $c['estado'] ? '' : ' class="fila-off"' ?>>
          <td><span class="codigo"><?= (int) $c['orden'] ?></span></td>
          <td><strong><?= e($c['nombre']) ?></strong><?= (int) $c['estado'] ? '' : ' <span class="chip chip-gris">' . e($c['grupo']) . '</span>' ?></td>
          <td class="num"><?= numero($c['usos']) ?></td>
          <td><span class="estado estado-<?= (int) $c['estado'] ? 'on' : 'off' ?>"><?= (int) $c['estado'] ? 'Activo' : 'Inactivo' ?></span></td>
          <td class="acciones-col">
            <?php if ($puedeEditar): ?>
              <a class="btn-ico" data-modal="Editar concepto de arqueo" href="<?= e(url('parametrizacion/conceptos', ['a' => 'editar', 'id' => $c['id']])) ?>" title="Editar" aria-label="Editar <?= e($c['nombre']) ?>"><?= icon('edit') ?></a>
              <button form="acciones-conceptos" formaction="<?= e(url('parametrizacion/conceptos', ['a' => 'estado'])) ?>" name="id" value="<?= (int) $c['id'] ?>" class="btn-ico" type="submit"
                      data-confirmar="<?= (int) $c['estado'] ? '¿Desactivar «' . e($c['nombre']) . '»? Dejará de aparecer en el arqueo.' : '¿Activar «' . e($c['nombre']) . '»? Aparecerá en el arqueo.' ?>" title="<?= (int) $c['estado'] ? 'Desactivar' : 'Activar' ?>" aria-label="<?= (int) $c['estado'] ? 'Desactivar' : 'Activar' ?> <?= e($c['nombre']) ?>"><?= icon('power') ?></button>
              <button form="acciones-conceptos" formaction="<?= e(url('parametrizacion/conceptos', ['a' => 'eliminar'])) ?>" name="id" value="<?= (int) $c['id'] ?>" class="btn-ico btn-ico-peligro" type="submit"
                      data-confirmar="¿Eliminar «<?= e($c['nombre']) ?>» del arqueo? Los arqueos ya guardados lo conservan. Esta acción no se puede deshacer." title="Eliminar" aria-label="Eliminar <?= e($c['nombre']) ?>"><?= icon('x') ?></button>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <form id="acciones-conceptos" method="post" action="<?= e(url('parametrizacion/conceptos')) ?>" data-envio-unico hidden><?= Csrf::field() ?></form>
  <p class="pie-tabla">Editar o eliminar un concepto no cambia los arqueos ya guardados: cada arqueo conserva el nombre y el valor que tenía.</p>
</section>
