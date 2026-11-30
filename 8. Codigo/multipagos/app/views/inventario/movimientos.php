<?php if ($producto): list($tono, $txt) = estado_stock($producto['stock_actual'], $producto['stock_minimo']); ?>
<section class="tarjeta kardex">
  <div><span class="codigo"><?= e($producto['sku']) ?></span><h2><?= e($producto['nombre']) ?></h2><span class="suave"><?= e($producto['categoria']) ?></span></div>
  <div class="kardex-cifras">
    <div><span>Stock inicial</span><strong><?= numero($producto['stock_inicial']) ?></strong></div>
    <div><span>Stock actual</span><strong class="t-<?= e($tono) ?>"><?= numero($producto['stock_actual']) ?></strong></div>
    <div><span>Mínimo</span><strong><?= numero($producto['stock_minimo']) ?></strong></div>
    <div><span>Valor a costo</span><strong><?= money((int) $producto['stock_actual'] * (int) $producto['costo']) ?></strong></div>
  </div>
  <div class="kardex-acciones">
    <?php if ((int) $producto['estado'] === 1 && Acl::puede('productos', 'crear')): ?><a class="btn btn-suave" href="<?= e(url('productos/ventas', ['producto' => $producto['id']])) ?>"><?= icon('bag') ?>Vender</a><?php endif; ?>
    <?php if ((int) $producto['estado'] === 1 && Acl::puede('inventario', 'crear')): ?><a class="btn btn-suave" href="<?= e(url('inventario/entradas', ['producto' => $producto['id']])) ?>"><?= icon('plus') ?>Entrada</a><?php endif; ?>
    <?php if (Acl::puede('inventario', 'editar')): ?><a class="btn btn-suave" href="<?= e(url('inventario/salidas', ['producto' => $producto['id']])) ?>"><?= icon('edit') ?>Ajuste</a><?php endif; ?>
  </div>
</section>
<?php endif; ?>

<form class="tarjeta filtros" method="get" action="<?= e(base_url() . '/index.php') ?>" role="search">
  <input type="hidden" name="r" value="inventario/movimientos">
  <?php if ($producto): ?><input type="hidden" name="producto" value="<?= (int) $producto['id'] ?>"><?php endif; ?>
  <?php require APP_ROOT . '/app/views/partials/filtro_fechas.php'; ?>
  <label class="campo"><span>Tipo de movimiento</span>
    <select name="tipo"><option value="">Todos</option>
      <option value="entradas"<?= $filtros['tipo'] === 'entradas' ? ' selected' : '' ?>>Todas las entradas (+)</option>
      <option value="salidas"<?= $filtros['tipo'] === 'salidas' ? ' selected' : '' ?>>Todas las salidas (−)</option>
      <?php foreach ($tipos as $k => $etq): ?><option value="<?= e($k) ?>"<?= $filtros['tipo'] === $k ? ' selected' : '' ?>><?= e($etq) ?></option><?php endforeach; ?>
    </select></label>
  <?php if (!$producto): ?>
  <label class="campo campo-ancho"><span>Producto (nombre o código)</span>
    <input type="search" name="q" value="<?= e($filtros['q']) ?>" maxlength="100" placeholder="Llavero, LLA-001…" autocomplete="off"></label>
  <label class="campo"><span>Categoría</span>
    <select name="categoria" data-autocompletar="Todas las categorías"><option value="">Todas las categorías</option>
      <?php foreach ($categorias as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (string) $filtros['categoria'] === (string) $c['id'] ? ' selected' : '' ?>><?= e($c['nombre']) ?></option><?php endforeach; ?>
    </select></label>
  <?php endif; ?>
  <div class="filtros-btn">
    <button class="btn btn-tinta" type="submit"><?= icon('filter') ?>Filtrar</button>
    <a class="btn btn-suave" href="<?= e($producto ? url('inventario/movimientos', ['producto' => $producto['id']]) : url('inventario/movimientos')) ?>">Limpiar</a>
    <?php if ($producto): ?><a class="btn btn-suave" href="<?= e(url('inventario/movimientos')) ?>">Todos los productos</a><?php endif; ?>
  </div>
</form>

<div class="cinta-resumen">
  <div><span>Movimientos</span><strong><?= numero($totales['n']) ?></strong></div>
  <div><span>Unidades que entraron</span><strong class="t-verde">+<?= numero($totales['entran']) ?></strong></div>
  <div><span>Unidades que salieron</span><strong class="t-rojo">−<?= numero($totales['salen']) ?></strong></div>
</div>

<section class="tarjeta tarjeta-tabla">
  <?= Bloques::tabla($urlDatos, [
      ['etq' => 'N.º'], ['etq' => 'Fecha'], ['etq' => 'Tipo'], ['etq' => 'Producto'], ['etq' => 'Cant.', 'clase' => 'num'],
      ['etq' => 'Stock', 'clase' => 'num'], ['etq' => 'Valor', 'clase' => 'num'], ['etq' => 'Observación'], ['etq' => 'Registró'],
  ], $bloque, 'No hay movimientos en el período y filtros seleccionados.') ?>
</section>
<p class="nota-pie"><?= icon('lock') ?>Historial inmutable: los movimientos confirmados no se modifican ni se eliminan; los errores se corrigen con un ajuste (RN-INV-05, RN-INV-06).</p>
