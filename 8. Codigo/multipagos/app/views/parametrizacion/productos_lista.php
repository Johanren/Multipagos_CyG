<form class="tarjeta filtros" method="get" action="<?= e(base_url() . '/index.php') ?>" role="search">
  <input type="hidden" name="r" value="parametrizacion/productos">
  <label class="campo campo-ancho"><span>Buscar por nombre o código</span>
    <input type="search" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Llavero, mug, LLA-001…" autocomplete="off" data-bloques-buscar></label>
  <?= filtro_categorias($categorias, $filtros['categoria']) ?>
  <label class="campo"><span>Estado</span>
    <select name="estado"><option value="">Todos</option>
      <option value="1"<?= $filtros['estado'] === '1' ? ' selected' : '' ?>>Activo</option>
      <option value="0"<?= $filtros['estado'] === '0' ? ' selected' : '' ?>>Inactivo</option>
    </select></label>
  <label class="campo"><span>Disponibilidad</span>
    <select name="disp"><option value="">Todas</option>
      <option value="disponible"<?= $filtros['disp'] === 'disponible' ? ' selected' : '' ?>>Disponible</option>
      <option value="reponer"<?= $filtros['disp'] === 'reponer' ? ' selected' : '' ?>>Reponer</option>
    </select></label>
  <div class="filtros-btn">
    <button class="btn btn-tinta" type="submit"><?= icon('filter') ?>Filtrar</button>
    <?= Exportar::boton() ?>
    <a class="btn btn-suave" href="<?= e(url('parametrizacion/productos')) ?>" title="Quita los filtros y la búsqueda">Limpiar</a>
    <?php if ($puedeCrear): ?><a data-modal="Nuevo producto" class="btn btn-primario" href="<?= e(url('parametrizacion/productos', ['a' => 'nuevo'])) ?>"><?= icon('plus') ?>Nuevo producto</a><?php endif; ?>
  </div>
</form>

<section class="tarjeta tarjeta-tabla">
  <?= Bloques::tabla($urlDatos, [
      ['etq' => 'Código', 'o' => 'codigo'], ['etq' => 'Producto', 'o' => 'producto'], ['etq' => 'Categoría', 'o' => 'categoria'], ['etq' => 'Costo', 'clase' => 'num', 'o' => 'costo'],
      ['etq' => 'Precio', 'clase' => 'num', 'o' => 'precio'], ['etq' => 'Stock', 'clase' => 'num', 'o' => 'stock'], ['etq' => 'Mínimo', 'clase' => 'num', 'o' => 'minimo'], ['etq' => 'Disponibilidad', 'o' => 'disponibilidad'],
      ['etq' => 'Estado', 'o' => 'estado'], ['etq' => 'Acciones', 'clase' => 'acciones-col'],
  ], $bloque, 'No hay productos que coincidan con la búsqueda.') ?>
</section>
<p class="nota-pie"><?= icon('alert') ?>Disponibilidad: «Reponer» cuando el stock es igual o inferior al mínimo; «Disponible» cuando está por encima. El estado indica si el producto está activo o inactivo. Los productos se cargan de a 100 para no sobrecargar el sistema.</p>
