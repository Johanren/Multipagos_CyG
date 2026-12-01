<section class="cinta-resumen">
  <div><span>Categorías</span><strong><?= numero(count($categorias)) ?></strong></div>
  <div><span>Productos</span><strong><?= numero(array_sum(array_column($categorias, 'productos'))) ?></strong></div>
  <?php if ($puedeCrear): ?>
    <a data-modal="Nueva categoría" class="btn btn-primario" href="<?= e(url('parametrizacion/categorias', ['a' => 'nuevo'])) ?>"><?= icon('plus') ?>Nueva categoría</a>
  <?php endif; ?>
</section>

<section class="estantes">
  <?php foreach ($categorias as $c): ?>
    <div class="estante-caja">
    <a class="estante<?= (int) $c['estado'] ? '' : ' estante-off' ?>" href="<?= e(url('parametrizacion/categorias', ['a' => 'ver', 'id' => $c['id']])) ?>">
      <span class="estante-cod"><?= e($c['codigo']) ?></span>
      <h3><?= e($c['nombre']) ?></h3>
      <p><?= e($c['descripcion'] ?: 'Sin descripción') ?></p>
      <footer>
        <span><b><?= numero($c['activos']) ?></b> activos de <?= numero($c['productos']) ?></span>
        <?php if ((int) $c['por_reponer'] > 0): ?><span class="chip chip-ambar"><?= numero($c['por_reponer']) ?> por reponer</span><?php endif; ?>
        <span class="estado estado-<?= (int) $c['estado'] ? 'on' : 'off' ?>"><?= (int) $c['estado'] ? 'Activa' : 'Inactiva' ?></span>
      </footer>
    </a>
    <?php if ($puedeEditar): ?>
      <a class="btn-ico estante-editar" data-modal="Editar categoría" href="<?= e(url('parametrizacion/categorias', ['a' => 'editar', 'id' => $c['id']])) ?>" title="Editar" aria-label="Editar <?= e($c['nombre']) ?>"><?= icon('edit') ?></a>
    <?php endif; ?>
    </div>
  <?php endforeach; ?>
  <?php if (!$categorias): ?><p class="vacio">Aún no hay categorías.</p><?php endif; ?>
</section>
