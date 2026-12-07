<form class="tarjeta filtros" method="get" action="<?= e(base_url() . '/index.php') ?>" role="search">
  <input type="hidden" name="r" value="productos/ventas"><input type="hidden" name="a" value="historial">
  <?php require APP_ROOT . '/app/views/partials/filtro_fechas.php'; ?>
  <label class="campo campo-ancho"><span>Artículo (nombre o código)</span>
    <input type="search" name="q" data-buscar-vivo value="<?= e($filtros['q']) ?>" maxlength="100" placeholder="Llavero, LLA-001…" autocomplete="off"></label>
  <label class="campo"><span>Categoría</span>
    <select name="categoria" data-autocompletar="Todas las categorías"><option value="">Todas las categorías</option>
      <?php foreach ($categorias as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (string) $filtros['categoria'] === (string) $c['id'] ? ' selected' : '' ?>><?= e($c['nombre']) ?></option><?php endforeach; ?>
    </select></label>
  <div class="filtros-btn">
    <button class="btn btn-tinta" type="submit"><?= icon('filter') ?>Filtrar</button>
    <?= Exportar::boton() ?>
    <a class="btn btn-suave" href="<?= e(url('productos/ventas', ['a' => 'historial'])) ?>">Mes en curso</a>
    <a class="btn btn-primario" href="<?= e(url('productos/ventas')) ?>"><?= icon('plus') ?>Vender</a>
  </div>
</form>

<div class="cinta-resumen">
  <div><span>Ventas</span><strong><?= numero($totales['n']) ?></strong></div>
  <div><span>Unidades</span><strong><?= numero($totales['unidades']) ?></strong></div>
  <div class="cinta-destacada"><span>Total vendido</span><strong><?= money($totales['total']) ?></strong></div>
</div>

<section class="tarjeta tarjeta-tabla">
  <?= Bloques::tabla($urlDatos, [
      ['etq' => 'N.º', 'o' => 'numero'], ['etq' => 'Fecha y hora', 'o' => 'fecha'], ['etq' => 'Artículo', 'o' => 'articulo'], ['etq' => 'Categoría', 'o' => 'categoria'], ['etq' => 'Cant.', 'clase' => 'num', 'o' => 'cantidad'],
      ['etq' => 'Unitario', 'clase' => 'num', 'o' => 'unitario'], ['etq' => 'Total', 'clase' => 'num', 'o' => 'total'], ['etq' => 'Registró', 'o' => 'registro'],
  ], $bloque, 'No hay ventas en el período y filtros seleccionados.') ?>
</section>
<p class="nota-pie"><?= icon('lock') ?>Las ventas confirmadas no se eliminan. Cada una tiene su salida de inventario asociada (RN-INV-09).</p>
