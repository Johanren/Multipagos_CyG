<?php
$destino = $editando ? url('parametrizacion/productos', ['a' => 'editar', 'id' => $actual['id']]) : url('parametrizacion/productos', ['a' => 'nuevo']);
$fmt = function ($v) { return is_numeric($v) ? numero($v) : $v; };
?>
<div class="rejilla-form">
  <form class="tarjeta formulario" method="post" action="<?= e($destino) ?>" novalidate data-envio-unico
        data-confirmar="<?= $editando ? '¿Guardar los cambios de este producto?' : '¿Crear este producto en el catálogo?' ?>">
    <?= Csrf::field() ?>
    <header class="tarjeta-cab"><h2><?= $editando ? 'Datos del producto' : 'Nuevo registro' ?></h2><span class="req-nota">* Obligatorio</span></header>

    <div class="fila-2">
      <label class="campo campo-ro"><span>Código</span>
        <input type="text" value="<?= $editando ? e($actual['sku'] . ' · #' . $actual['id']) : 'Automático según categoría' ?>" readonly tabindex="-1"></label>
      <div class="campo"><span>Estado</span>
        <div class="segmentado">
          <label><input type="radio" name="estado" value="1"<?= (int) $form['estado'] === 1 ? ' checked' : '' ?>><span>Activo</span></label>
          <label><input type="radio" name="estado" value="0"<?= (int) $form['estado'] === 0 ? ' checked' : '' ?>><span>Inactivo</span></label>
        </div>
      </div>
    </div>

    <label class="campo<?= err_clase($errores, 'nombre') ?>"><span>Nombre del producto *</span>
      <input type="text" name="nombre" value="<?= e($form['nombre']) ?>" maxlength="100" required data-contador>
      <?= err_msg($errores, 'nombre') ?></label>

    <label class="campo<?= err_clase($errores, 'categoria_id') ?>"><span>Categoría *</span>
      <select name="categoria_id" required data-autocompletar="Escriba para buscar la categoría…">
        <option value="">Seleccione…</option>
        <?php foreach ($categorias as $c): ?>
          <option value="<?= (int) $c['id'] ?>"<?= (int) $form['categoria_id'] === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['codigo'] . ' · ' . $c['nombre']) ?><?= (int) $c['estado'] ? '' : ' (inactiva)' ?></option>
        <?php endforeach; ?>
      </select>
      <?= err_msg($errores, 'categoria_id') ?>
      <?php if ($editando): ?><small class="ayuda">Si cambia la categoría, el código <?= e($actual['sku']) ?> se conserva.</small><?php endif; ?>
    </label>

    <div class="fila-2">
      <label class="campo<?= err_clase($errores, 'costo') ?>"><span>Costo unitario (COP)</span>
        <span class="con-prefijo"><b>$</b><input type="text" name="costo" value="<?= e($fmt($form['costo'])) ?>" inputmode="numeric" maxlength="13" data-dinero data-margen-costo></span>
        <?= err_msg($errores, 'costo') ?></label>
      <label class="campo<?= err_clase($errores, 'precio') ?>"><span>Precio de venta (COP) *</span>
        <span class="con-prefijo"><b>$</b><input type="text" name="precio" value="<?= e($fmt($form['precio'])) ?>" inputmode="numeric" maxlength="13" data-dinero data-margen-precio></span>
        <?= err_msg($errores, 'precio') ?></label>
    </div>
    <p class="margen" data-margen hidden>Margen bruto: <b data-margen-valor></b></p>

    <div class="fila-2">
      <label class="campo<?= $stockEditable ? '' : ' campo-ro' ?><?= err_clase($errores, 'stock_inicial') ?>"><span>Stock inicial</span>
        <input type="text" name="stock_inicial" value="<?= e($form['stock_inicial']) ?>" inputmode="numeric" maxlength="7" <?= $stockEditable ? '' : 'readonly tabindex="-1"' ?> data-entero>
        <?= err_msg($errores, 'stock_inicial') ?>
        <small class="ayuda"><?= $stockEditable ? 'Unidades al momento de apertura. Luego el stock solo cambia con movimientos de inventario.' : 'Ya tiene movimientos: el stock se ajusta desde Inventario.' ?></small></label>
      <label class="campo<?= err_clase($errores, 'stock_minimo') ?>"><span>Stock mínimo</span>
        <input type="text" name="stock_minimo" value="<?= e($form['stock_minimo']) ?>" inputmode="numeric" maxlength="7" data-entero>
        <?= err_msg($errores, 'stock_minimo') ?>
        <small class="ayuda">Al llegar a este nivel se genera la alerta de reposición.</small></label>
    </div>

    <label class="campo<?= err_clase($errores, 'descripcion') ?>"><span>Descripción</span>
      <textarea name="descripcion" rows="3" maxlength="500" data-contador><?= e($form['descripcion']) ?></textarea>
      <?= err_msg($errores, 'descripcion') ?></label>

    <div class="form-botones">
      <button class="btn btn-primario" type="submit"><?= icon('check') ?><?= $editando ? 'Guardar cambios' : 'Crear producto' ?></button>
      <a class="btn btn-suave" data-cancelar href="<?= e($editando ? url('parametrizacion/productos', ['a' => 'ver', 'id' => $actual['id']]) : url('parametrizacion/productos')) ?>">Cancelar</a>
    </div>
  </form>

  <?php if ($editando): ?>
  <?php require APP_ROOT . '/app/views/partials/historial.php'; ?>
  <?php else: ?>
  <aside class="tarjeta nota-lateral">
    <h3>Reglas del catálogo</h3>
    <ul class="lista-reglas">
      <li>El código por categoría (ej. <b>LLA-001</b>) se genera automáticamente y es único.</li>
      <li>El stock actual es un campo calculado: no se edita a mano.</li>
      <li>Un producto inactivo no estará disponible para ventas ni entradas.</li>
      <li>El valor del inventario se calcula con el costo de adquisición.</li>
    </ul>
  </aside>
  <?php endif; ?>
</div>
