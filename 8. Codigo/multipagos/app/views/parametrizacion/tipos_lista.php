<?php
$chip = ['rangos' => 'azul', 'cero' => 'gris', 'porcentaje' => 'oro', 'manual' => 'ambar'];
$tipos = $pag['filas'];
?>
<section class="cinta-resumen">
  <div><span>Tipos</span><strong><?= numero($resumen['total']) ?></strong></div>
  <div><span>Activos</span><strong><?= numero($resumen['activos']) ?></strong></div>
  <div><span>Con regla propia</span><strong class="t-azul"><?= numero($resumen['propia']) ?></strong></div>
  <?php if ($puedeCrear): ?>
    <a data-modal="Nuevo tipo de transacción" class="btn btn-primario" href="<?= e(url('parametrizacion/tipos', ['a' => 'nuevo'])) ?>"><?= icon('plus') ?>Nuevo tipo</a>
  <?php endif; ?>
</section>

<form class="tarjeta filtros" method="get" action="<?= e(base_url() . '/index.php') ?>" role="search">
  <input type="hidden" name="r" value="parametrizacion/tipos">
  <label class="campo campo-ancho"><span>Buscar por nombre</span>
    <input type="search" name="q" data-buscar-vivo value="<?= e($filtros['q']) ?>" maxlength="60" placeholder="Recarga, giro, SOAT…" autocomplete="off"></label>
  <?= filtro_varios('regla', 'Regla de cobro', 'Todas las reglas', Tarifa::REGLAS, $filtros['regla'] !== '' ? explode(',', $filtros['regla']) : []) ?>
  <label class="campo"><span>Estado</span>
    <select name="estado"><option value="">Todos</option>
      <option value="1"<?= $filtros['estado'] === '1' ? ' selected' : '' ?>>Activo</option>
      <option value="0"<?= $filtros['estado'] === '0' ? ' selected' : '' ?>>Inactivo</option>
    </select></label>
  <div class="filtros-btn">
    <button class="btn btn-tinta" type="submit"><?= icon('filter') ?>Filtrar</button>
    <?= Exportar::boton() ?>
    <a class="btn btn-suave" href="<?= e(url('parametrizacion/tipos')) ?>" title="Quita los filtros y la búsqueda">Limpiar</a>
  </div>
</form>

<section class="tarjeta tarjeta-tabla">
  <header class="tarjeta-cab"><h2>Conceptos de venta de servicios financieros</h2></header>
  <div class="tabla-scroll">
    <table class="tabla">
      <thead><tr><?= Orden::th('orden', 'Orden') . Orden::th('tipo', 'Tipo de transacción') . Orden::th('regla', 'Regla de cobro del valor del servicio')
        . Orden::th('usos', 'Transacciones', 'num') . Orden::th('estado', 'Estado') ?><th class="acciones-col">Acciones</th></tr></thead>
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
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$tipos): ?><tr><td colspan="6" class="vacio"><?= $f ? 'No hay tipos de transacción que coincidan con los filtros.' : 'Aún no hay tipos de transacción.' ?></td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <form id="acciones-tipos" method="post" action="<?= e(url('parametrizacion/tipos')) ?>" data-envio-unico hidden><?= Csrf::field() ?></form>
  <?= paginador($pag, 'parametrizacion/tipos', $f) ?>
  <p class="pie-tabla">Los tipos no se eliminan: se desactivan para que no aparezcan en el registro. Cambiar la regla solo afecta las transacciones nuevas.</p>
</section>
