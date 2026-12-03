<section class="tarjeta banda">
  <div class="banda-id">
    <div class="ficha-ico ficha-oro"><?= icon('tag') ?></div>
    <div>
      <div class="banda-linea"><span class="codigo"><?= e($c['codigo']) ?></span>
        <span class="estado estado-<?= (int) $c['estado'] ? 'on' : 'off' ?>"><?= (int) $c['estado'] ? 'Activa' : 'Inactiva' ?></span></div>
      <h2><?= e($c['nombre']) ?></h2>
      <p><?= $c['descripcion'] !== '' ? e($c['descripcion']) : '<span class="suave">Sin descripción</span>' ?></p>
    </div>
  </div>
  <dl class="banda-cifras">
    <div><dt>Productos</dt><dd><?= numero($resumen['total']) ?></dd></div>
    <div><dt>Activos</dt><dd><?= numero($resumen['activos']) ?></dd></div>
    <div><dt>Por reponer</dt><dd class="<?= (int) $resumen['por_reponer'] > 0 ? 't-ambar' : '' ?>"><?= numero($resumen['por_reponer']) ?></dd></div>
    <div><dt>Valor inventario</dt><dd><?= money($resumen['valor']) ?></dd></div>
    <div><dt>Creada</dt><dd><?= e(date('d/m/Y', strtotime($c['creado_en']))) ?></dd></div>
  </dl>
  <div class="banda-botones">
    <a class="btn btn-suave btn-sm" href="<?= e(url('parametrizacion/categorias')) ?>"><?= icon('back') ?>Volver</a>
  </div>
</section>

<div class="rejilla-ver rejilla-ver-ancha">
  <section class="tarjeta tarjeta-tabla">
    <header class="tabla-cab">
      <h2>Productos de la categoría</h2>
      <label class="tabla-busca"><?= icon('search') ?>
        <input type="search" maxlength="100" placeholder="Buscar por nombre o código…" autocomplete="off" aria-label="Buscar en esta categoría" data-bloques-buscar></label>
      <?php if (Acl::puede('parametrizacion', 'crear') && (int) $c['estado']): ?>
        <a data-modal="Nuevo producto" class="btn btn-primario btn-sm" href="<?= e(url('parametrizacion/productos', ['a' => 'nuevo', 'categoria' => $c['id']])) ?>"><?= icon('plus') ?>Agregar producto</a>
      <?php endif; ?>
    </header>
    <?= Bloques::tabla(url('parametrizacion/categorias', ['a' => 'productos', 'id' => $c['id']]), [
        ['etq' => 'Código', 'o' => 'codigo'], ['etq' => 'Producto', 'o' => 'producto'], ['etq' => 'Precio', 'clase' => 'num', 'o' => 'precio'], ['etq' => 'Stock', 'clase' => 'num', 'o' => 'stock'],
        ['etq' => 'Estado', 'o' => 'estado'], ['etq' => '', 'clase' => 'acciones-col'],
    ], $productos, 'Esta categoría no tiene productos que coincidan.') ?>
  </section>
</div>
