<?php
$conceptos = $pag['filas'];
$grupoActual = null;
// La fila fija «Valor total Ventas del día» solo aparece en la primera página y cuando no hay filtros
$conFijo = !$f && (int) $pag['pagina'] === 1;
?>
<section class="cinta-resumen">
  <div><span>Conceptos</span><strong><?= numero($resumen['total'] + 1) ?></strong></div>
  <div><span>Activos en el arqueo</span><strong><?= numero($resumen['activos'] + 1) ?></strong></div>
  <?php if ($puedeCrear): ?>
    <a data-modal="Nuevo concepto de arqueo" class="btn btn-primario" href="<?= e(url('parametrizacion/conceptos', ['a' => 'nuevo'])) ?>"><?= icon('plus') ?>Nuevo concepto</a>
  <?php endif; ?>
</section>

<form class="tarjeta filtros" method="get" action="<?= e(base_url() . '/index.php') ?>" role="search">
  <input type="hidden" name="r" value="parametrizacion/conceptos">
  <label class="campo campo-ancho"><span>Buscar por nombre</span>
    <input type="search" name="q" data-buscar-vivo value="<?= e($filtros['q']) ?>" maxlength="100" placeholder="Billetes, Nequi, monedas…" autocomplete="off"></label>
  <?= filtro_varios('grupo', 'Grupo', 'Todos los grupos', array_combine($grupos, $grupos), $filtros['grupo'] !== '' ? explode(',', $filtros['grupo']) : []) ?>
  <label class="campo"><span>Estado</span>
    <select name="estado"><option value="">Todos</option>
      <option value="1"<?= $filtros['estado'] === '1' ? ' selected' : '' ?>>Activo</option>
      <option value="0"<?= $filtros['estado'] === '0' ? ' selected' : '' ?>>Inactivo</option>
    </select></label>
  <div class="filtros-btn">
    <button class="btn btn-tinta" type="submit"><?= icon('filter') ?>Filtrar</button>
    <?= Exportar::boton() ?>
    <a class="btn btn-suave" href="<?= e(url('parametrizacion/conceptos')) ?>" title="Quita los filtros y la búsqueda">Limpiar</a>
  </div>
</form>

<section class="tarjeta tarjeta-tabla">
  <header class="tarjeta-cab"><h2>Conceptos del arqueo de caja</h2><a class="enlace" href="<?= e(url('arqueo/diario')) ?>">Ir al arqueo</a></header>
  <div class="tabla-scroll">
    <table class="tabla tabla-arqueo">
      <thead><tr><?= Orden::th('orden', 'Orden') . Orden::th('concepto', 'Concepto') . Orden::th('usos', 'Arqueos que lo usan', 'num')
        . Orden::th('estado', 'Estado') ?><th class="acciones-col">Acciones</th></tr></thead>
      <tbody>
        <?php if ($conFijo): ?>
        <tr class="fila-grupo"><td colspan="5">Calculado</td></tr>
        <tr class="fila-calculada">
          <td><span class="codigo">—</span></td>
          <td><strong><?= e(Arqueo::VENTAS_DIA) ?></strong><small class="sub">Lo calcula el sistema con las ventas del día · fijo, no se edita</small></td>
          <td class="num">—</td><td><span class="estado estado-on">Activo</span></td><td class="acciones-col"><span class="chip chip-gris">Fijo</span></td>
        </tr>
        <?php endif; ?>
      <?php foreach ($conceptos as $c): ?>
        <?php if (Orden::activo()): ?>
        <?php elseif ((int) $c['estado'] && $c['grupo'] !== $grupoActual): $grupoActual = $c['grupo']; ?>
          <tr class="fila-grupo"><td colspan="5"><?= e($c['grupo']) ?></td></tr>
        <?php elseif (!(int) $c['estado'] && $grupoActual !== '_off'): $grupoActual = '_off'; ?>
          <tr class="fila-grupo"><td colspan="5">Inactivos (no aparecen en el arqueo)</td></tr>
        <?php endif; ?>
        <tr<?= (int) $c['estado'] ? '' : ' class="fila-off"' ?>>
          <td><span class="codigo"><?= (int) $c['orden'] ?></span></td>
          <td><strong><?= e($c['nombre']) ?></strong><?= (int) $c['estado'] && !Orden::activo() ? '' : ' <span class="chip chip-gris">' . e($c['grupo']) . '</span>' ?></td>
          <td class="num"><?= numero($c['usos']) ?></td>
          <td><span class="estado estado-<?= (int) $c['estado'] ? 'on' : 'off' ?>"><?= (int) $c['estado'] ? 'Activo' : 'Inactivo' ?></span></td>
          <td class="acciones-col">
            <?php if ($puedeEditar): ?>
              <a class="btn-ico" data-modal="Editar concepto de arqueo" href="<?= e(url('parametrizacion/conceptos', ['a' => 'editar', 'id' => $c['id']])) ?>" title="Editar" aria-label="Editar <?= e($c['nombre']) ?>"><?= icon('edit') ?></a>
              <button form="acciones-conceptos" formaction="<?= e(url('parametrizacion/conceptos', ['a' => 'estado'])) ?>" name="id" value="<?= (int) $c['id'] ?>" class="btn-ico" type="submit"
                      data-confirmar="<?= (int) $c['estado'] ? '¿Desactivar «' . e($c['nombre']) . '»? Dejará de aparecer en el arqueo.' : '¿Activar «' . e($c['nombre']) . '»? Aparecerá en el arqueo.' ?>" title="<?= (int) $c['estado'] ? 'Desactivar' : 'Activar' ?>" aria-label="<?= (int) $c['estado'] ? 'Desactivar' : 'Activar' ?> <?= e($c['nombre']) ?>"><?= icon('power') ?></button>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$conceptos): ?><tr><td colspan="5" class="vacio"><?= $f ? 'No hay conceptos que coincidan con los filtros.' : 'Aún no hay conceptos de arqueo.' ?></td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <form id="acciones-conceptos" method="post" action="<?= e(url('parametrizacion/conceptos')) ?>" data-envio-unico hidden><?= Csrf::field() ?></form>
  <?= paginador($pag, 'parametrizacion/conceptos', $f) ?>
  <p class="pie-tabla">Los conceptos no se eliminan: se desactivan para que no aparezcan en el arqueo. Editar o desactivar un concepto no cambia los arqueos ya guardados: cada arqueo conserva el nombre y el valor que tenía.</p>
</section>
