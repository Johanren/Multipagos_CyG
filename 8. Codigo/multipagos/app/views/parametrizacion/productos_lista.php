<form class="tarjeta filtros" method="get" action="<?= e(base_url() . '/index.php') ?>" role="search">
  <input type="hidden" name="r" value="parametrizacion/productos">
  <label class="campo campo-ancho"><span>Buscar por nombre o código</span>
    <input type="search" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Llavero, mug, LLA-001…" autocomplete="off" data-bloques-buscar></label>
  <label class="campo"><span>Categoría</span>
    <select name="categoria" data-autocompletar="Todas las categorías"><option value="">Todas las categorías</option>
      <?php foreach ($categorias as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (string) $filtros['categoria'] === (string) $c['id'] ? ' selected' : '' ?>><?= e($c['nombre']) ?></option><?php endforeach; ?>
    </select></label>
  <label class="campo"><span>Estado</span>
    <select name="estado"><option value="">Todos</option>
      <option value="1"<?= $filtros['estado'] === '1' ? ' selected' : '' ?>>Activo</option>
      <option value="0"<?= $filtros['estado'] === '0' ? ' selected' : '' ?>>Inactivo</option>
    </select></label>
  <label class="check"><input type="checkbox" name="reponer" value="1"<?= $filtros['reponer'] ? ' checked' : '' ?>><span>Solo por reponer</span></label>
  <div class="filtros-btn">
    <button class="btn btn-tinta" type="submit"><?= icon('filter') ?>Filtrar</button>
    <?php if ($f): ?><a class="btn btn-suave" href="<?= e(url('parametrizacion/productos')) ?>">Limpiar</a><?php endif; ?>
    <?php if ($puedeCrear): ?><a data-modal="Nuevo producto" class="btn btn-primario" href="<?= e(url('parametrizacion/productos', ['a' => 'nuevo'])) ?>"><?= icon('plus') ?>Nuevo producto</a><?php endif; ?>
  </div>
</form>

<section class="tarjeta tarjeta-tabla">
  <?= Bloques::tabla($urlDatos, [
      ['etq' => 'Código'], ['etq' => 'Producto'], ['etq' => 'Categoría'], ['etq' => 'Costo', 'clase' => 'num'],
      ['etq' => 'Precio', 'clase' => 'num'], ['etq' => 'Stock', 'clase' => 'num'], ['etq' => 'Mínimo', 'clase' => 'num'],
      ['etq' => 'Estado'], ['etq' => 'Acciones', 'clase' => 'acciones-col'],
  ], $bloque, 'No hay productos que coincidan con la búsqueda.') ?>
</section>
<p class="nota-pie"><?= icon('alert') ?>Cuando el stock es igual o inferior al mínimo se muestra la alerta «En mínimo» o «Reponer». Los productos se cargan de a 100 para no sobrecargar el sistema.</p>
