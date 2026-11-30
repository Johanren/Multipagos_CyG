<form class="tarjeta filtros" method="get" action="<?= e(base_url() . '/index.php') ?>" role="search">
  <input type="hidden" name="r" value="inventario/existencias">
  <label class="campo campo-ancho"><span>Buscar por nombre o código</span>
    <input type="search" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Llavero, mug, LLA-001…" autocomplete="off" data-bloques-buscar></label>
  <label class="campo"><span>Categoría</span>
    <select name="categoria" data-autocompletar="Todas las categorías"><option value="">Todas las categorías</option>
      <?php foreach ($categorias as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (string) $filtros['categoria'] === (string) $c['id'] ? ' selected' : '' ?>><?= e($c['nombre']) ?></option><?php endforeach; ?>
    </select></label>
  <label class="campo campo-corto"><span>Estado</span>
    <select name="estado">
      <option value="1"<?= $filtros['estado'] === '1' ? ' selected' : '' ?>>Activos</option>
      <option value="0"<?= $filtros['estado'] === '0' ? ' selected' : '' ?>>Inactivos</option>
      <option value="todos"<?= $filtros['estado'] === 'todos' ? ' selected' : '' ?>>Todos</option>
    </select></label>
  <label class="check"><input type="checkbox" name="reponer" value="1"<?= $filtros['reponer'] ? ' checked' : '' ?>><span>Solo por reponer</span></label>
  <div class="filtros-btn">
    <button class="btn btn-tinta" type="submit"><?= icon('filter') ?>Filtrar</button>
    <?php if ($hayFiltro): ?><a class="btn btn-suave" href="<?= e(url('inventario/existencias')) ?>">Limpiar</a><?php endif; ?>
    <?php if ($puedeEntrada): ?><a class="btn btn-primario" href="<?= e(url('inventario/entradas')) ?>"><?= icon('plus') ?>Entrada</a><?php endif; ?>
  </div>
</form>

<div class="cinta-resumen">
  <div><span>Productos</span><strong><?= numero($totales['productos']) ?></strong></div>
  <div><span>Unidades en stock</span><strong><?= numero($totales['unidades']) ?></strong></div>
  <div class="cinta-destacada"><span>Valor a costo</span><strong><?= money($totales['valor']) ?></strong></div>
  <div<?= (int) $totales['reponer'] > 0 ? ' class="cinta-alerta"' : '' ?>><span>Por reponer</span><strong><?= numero($totales['reponer']) ?></strong></div>
</div>

<section class="tarjeta tarjeta-tabla">
  <header class="tarjeta-cab"><h2>Existencias por categoría</h2><span class="suave">Productos activos</span></header>
  <div class="tabla-scroll">
    <table class="tabla">
      <thead><tr><th>Categoría</th><th class="num">Productos</th><th class="num">Unidades</th><th class="num">Valor a costo</th><th class="num">Por reponer</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($porCategoria as $c): ?>
        <tr><td><span class="codigo"><?= e($c['codigo']) ?></span> <strong><?= e($c['nombre']) ?></strong></td>
          <td class="num"><?= numero($c['productos']) ?></td><td class="num"><?= numero($c['unidades']) ?></td>
          <td class="num"><b><?= money($c['valor']) ?></b></td>
          <td class="num"><?= (int) $c['reponer'] > 0 ? '<span class="chip chip-ambar">' . numero($c['reponer']) . '</span>' : '0' ?></td>
          <td class="acciones-col"><a class="enlace" href="<?= e(url('inventario/existencias', ['categoria' => $c['id']])) ?>">Ver</a></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="tarjeta tarjeta-tabla">
  <header class="tarjeta-cab"><h2>Existencias por producto</h2></header>
  <?= Bloques::tabla($urlDatos, [
      ['etq' => 'Código'], ['etq' => 'Producto'], ['etq' => 'Categoría'], ['etq' => 'Stock', 'clase' => 'num'], ['etq' => 'Mínimo', 'clase' => 'num'],
      ['etq' => 'Costo', 'clase' => 'num'], ['etq' => 'Valor', 'clase' => 'num'], ['etq' => 'Estado'], ['etq' => 'Kárdex', 'clase' => 'acciones-col'],
  ], $bloque, 'No hay productos que coincidan con los filtros.') ?>
</section>
<p class="nota-pie"><?= icon('alert') ?>El stock se calcula con los movimientos confirmados y no se edita a mano. Valor = existencias × costo de adquisición (RN-INV-08).</p>
