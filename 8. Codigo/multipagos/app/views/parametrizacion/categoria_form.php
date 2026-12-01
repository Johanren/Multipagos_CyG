<?php
$destino = $editando ? url('parametrizacion/categorias', ['a' => 'editar', 'id' => $actual['id']]) : url('parametrizacion/categorias', ['a' => 'nuevo']);
?>
<div class="rejilla-form">
  <form class="tarjeta formulario" method="post" action="<?= e($destino) ?>" novalidate data-envio-unico
        data-confirmar="<?= $editando ? '¿Guardar los cambios de esta categoría?' : '¿Crear esta categoría?' ?>">
    <?= Csrf::field() ?>
    <header class="tarjeta-cab"><h2><?= $editando ? 'Datos de la categoría' : 'Nuevo registro' ?></h2><span class="req-nota">* Obligatorio</span></header>
    <div class="fila-2">
      <label class="campo<?= $editando ? ' campo-ro' : '' ?><?= err_clase($errores, 'codigo') ?>">
        <span>Código <?= $editando ? '' : '*' ?></span>
        <input type="text" name="codigo" value="<?= e($form['codigo']) ?>" maxlength="5" <?= $editando ? 'readonly tabindex="-1"' : 'required data-mayus' ?> placeholder="Ej. LLA" autocomplete="off">
        <?= err_msg($errores, 'codigo') ?>
        <?php if (!$editando): ?><small class="ayuda">De 2 a 5 letras. Será el prefijo del código de sus productos (LLA-001).</small><?php endif; ?>
      </label>
      <div class="campo">
        <span>Estado</span>
        <div class="segmentado">
          <label><input type="radio" name="estado" value="1"<?= (int) $form['estado'] === 1 ? ' checked' : '' ?>><span>Activa</span></label>
          <label><input type="radio" name="estado" value="0"<?= (int) $form['estado'] === 0 ? ' checked' : '' ?>><span>Inactiva</span></label>
        </div>
      </div>
    </div>
    <label class="campo<?= err_clase($errores, 'nombre') ?>">
      <span>Nombre del grupo *</span>
      <input type="text" name="nombre" value="<?= e($form['nombre']) ?>" maxlength="100" required data-contador>
      <?= err_msg($errores, 'nombre') ?>
    </label>
    <label class="campo<?= err_clase($errores, 'descripcion') ?>">
      <span>Descripción</span>
      <textarea name="descripcion" rows="3" maxlength="500" data-contador><?= e($form['descripcion']) ?></textarea>
      <?= err_msg($errores, 'descripcion') ?>
    </label>
    <div class="form-botones">
      <button class="btn btn-primario" type="submit"><?= icon('check') ?><?= $editando ? 'Guardar cambios' : 'Crear categoría' ?></button>
      <a class="btn btn-suave" data-cancelar href="<?= e($editando ? url('parametrizacion/categorias', ['a' => 'ver', 'id' => $actual['id']]) : url('parametrizacion/categorias')) ?>">Cancelar</a>
    </div>
  </form>
  <?php if ($editando): ?>
  <?php require APP_ROOT . '/app/views/partials/historial.php'; ?>
  <?php else: ?>
  <aside class="tarjeta nota-lateral">
    <h3>Catálogo unificado</h3>
    <p>Las categorías se usan tanto en la paramétrica de productos como en el inventario.</p>
    <p>Una categoría inactiva conserva sus productos, pero no se puede asignar a productos nuevos.</p>
    <p class="suave">El código no se puede modificar después de creado, porque identifica a los productos de la categoría.</p>
  </aside>
  <?php endif; ?>
</div>
