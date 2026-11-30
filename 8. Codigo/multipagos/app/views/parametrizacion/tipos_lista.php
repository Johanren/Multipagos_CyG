<?php
$chip = ['rangos' => 'azul', 'cero' => 'gris', 'porcentaje' => 'oro', 'manual' => 'ambar'];
$activos = array_filter($tipos, function ($t) { return (int) $t['estado'] === 1; });
?>
<section class="cinta-resumen">
  <div><span>Tipos</span><strong><?= numero(count($tipos)) ?></strong></div>
  <div><span>Activos</span><strong><?= numero(count($activos)) ?></strong></div>
  <div><span>Con regla propia</span><strong class="t-azul"><?= numero(count(array_filter($tipos, function ($t) { return $t['regla'] !== 'rangos'; }))) ?></strong></div>
  <?php if ($puedeCrear): ?>
    <a data-modal="Nuevo tipo de transacción" class="btn btn-primario" href="<?= e(url('parametrizacion/tipos', ['a' => 'nuevo'])) ?>"><?= icon('plus') ?>Nuevo tipo</a>
  <?php endif; ?>
</section>

<section class="tarjeta tarjeta-tabla">
  <header class="tarjeta-cab"><h2>Conceptos de venta de servicios financieros</h2></header>
  <div class="tabla-scroll">
    <table class="tabla">
      <thead><tr><th>Orden</th><th>Tipo de transacción</th><th>Regla de cobro del valor del servicio</th><th class="num">Transacciones</th><th>Estado</th><th class="acciones-col">Acciones</th></tr></thead>
      <tbody>
      <?php foreach ($tipos as $t): ?>
        <tr<?= (int) $t['estado'] ? '' : ' class="fila-off"' ?>>
          <td><span class="codigo"><?= (int) $t['orden'] ?></span></td>
          <td><strong><?= e($t['nombre']) ?></strong></td>
          <td><span class="chip chip-<?= e($chip[$t['regla']]) ?>"><?= e($t['regla'] === 'cero' ? 'Sin valor de venta · $0' : Tarifa::descripcionTipo($t)) ?></span></td>
          <td class="num"><?= numero($t['usos']) ?></td>
          <td><span class="estado estado-<?= (int) $t['estado'] ? 'on' : 'off' ?>"><?= (int) $t['estado'] ? 'Activo' : 'Inactivo' ?></span></td>
          <td class="acciones-col">
            <?php if ($puedeEditar): ?>
              <a class="btn-ico" data-modal="Editar tipo de transacción" href="<?= e(url('parametrizacion/tipos', ['a' => 'editar', 'id' => $t['id']])) ?>" title="Editar" aria-label="Editar <?= e($t['nombre']) ?>"><?= icon('edit') ?></a>
              <button form="acciones-tipos" formaction="<?= e(url('parametrizacion/tipos', ['a' => 'estado'])) ?>" name="id" value="<?= (int) $t['id'] ?>" class="btn-ico" type="submit"
                      data-confirmar="<?= (int) $t['estado'] ? '¿Desactivar «' . e($t['nombre']) . '»? Dejará de aparecer en el registro de transacciones.' : '¿Activar «' . e($t['nombre']) . '»? Aparecerá en el registro de transacciones.' ?>" title="<?= (int) $t['estado'] ? 'Desactivar' : 'Activar' ?>" aria-label="<?= (int) $t['estado'] ? 'Desactivar' : 'Activar' ?> <?= e($t['nombre']) ?>"><?= icon('power') ?></button>
              <?php if ((int) $t['usos'] === 0): ?>
              <button form="acciones-tipos" formaction="<?= e(url('parametrizacion/tipos', ['a' => 'eliminar'])) ?>" name="id" value="<?= (int) $t['id'] ?>" class="btn-ico btn-ico-peligro" type="submit"
                      data-confirmar="¿Eliminar «<?= e($t['nombre']) ?>»? No tiene transacciones registradas. Esta acción no se puede deshacer." title="Eliminar" aria-label="Eliminar <?= e($t['nombre']) ?>"><?= icon('x') ?></button>
              <?php endif; ?>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$tipos): ?><tr><td colspan="6" class="vacio">Aún no hay tipos de transacción.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <form id="acciones-tipos" method="post" action="<?= e(url('parametrizacion/tipos')) ?>" data-envio-unico hidden><?= Csrf::field() ?></form>
  <p class="pie-tabla">Un tipo con transacciones no se puede eliminar; se desactiva. Cambiar la regla solo afecta las transacciones nuevas.</p>
</section>
