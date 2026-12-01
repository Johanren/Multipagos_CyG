<?php
$destino = $editando ? url('parametrizacion/conceptos', ['a' => 'editar', 'id' => $actual['id']]) : url('parametrizacion/conceptos', ['a' => 'nuevo']);
?>
<div class="rejilla-form">
  <form class="tarjeta formulario" method="post" action="<?= e($destino) ?>" novalidate data-envio-unico
        data-confirmar="<?= $editando ? '¿Guardar los cambios de este concepto?' : '¿Crear este concepto de arqueo?' ?>">
    <?= Csrf::field() ?>
    <header class="tarjeta-cab"><h2><?= $editando ? 'Datos del concepto' : 'Nuevo registro' ?></h2><span class="req-nota">* Obligatorio</span></header>
    <label class="campo<?= err_clase($errores, 'nombre') ?>">
      <span>Concepto *</span>
      <input type="text" name="nombre" value="<?= e($form['nombre']) ?>" maxlength="200" required data-contador placeholder="Ej. Valor total en EFECTY">
      <?= err_msg($errores, 'nombre') ?>
    </label>
    <div class="fila-2">
      <label class="campo<?= err_clase($errores, 'grupo') ?>">
        <span>Grupo *</span>
        <select name="grupo" required>
          <?php foreach ($grupos as $g): ?><option value="<?= e($g) ?>"<?= $form['grupo'] === $g ? ' selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?>
        </select>
        <?= err_msg($errores, 'grupo') ?>
      </label>
      <label class="campo<?= err_clase($errores, 'orden') ?>">
        <span>Orden dentro del grupo</span>
        <input type="text" name="orden" value="<?= e($form['orden']) ?>" maxlength="5" inputmode="numeric">
        <?= err_msg($errores, 'orden') ?>
      </label>
    </div>
    <div class="campo">
      <span>Estado</span>
      <div class="segmentado">
        <label><input type="radio" name="estado" value="1"<?= (int) $form['estado'] === 1 ? ' checked' : '' ?>><span>Activo</span></label>
        <label><input type="radio" name="estado" value="0"<?= (int) $form['estado'] === 0 ? ' checked' : '' ?>><span>Inactivo</span></label>
      </div>
    </div>
    <div class="form-botones">
      <button class="btn btn-primario" type="submit"><?= icon('check') ?><?= $editando ? 'Guardar cambios' : 'Crear concepto' ?></button>
      <a class="btn btn-suave" data-cancelar href="<?= e(url('parametrizacion/conceptos')) ?>">Cancelar</a>
    </div>
  </form>
  <?php if ($editando): ?>
  <?php require APP_ROOT . '/app/views/partials/historial.php'; ?>
  <?php else: ?>
  <aside class="tarjeta nota-lateral">
    <h3>Arqueo de caja</h3>
    <p>Los conceptos activos aparecen en el arqueo diario, agrupados y en el orden indicado. El total del arqueo suma todos los conceptos.</p>
    <p>«Valor total Ventas del día» es fijo: lo calcula el sistema y siempre va primero.</p>
    <p class="suave">Editar o desactivar un concepto no cambia los arqueos ya guardados.</p>
  </aside>
  <?php endif; ?>
</div>
