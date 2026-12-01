<?php
$destino = $editando ? url('parametrizacion/tipos', ['a' => 'editar', 'id' => $actual['id']]) : url('parametrizacion/tipos', ['a' => 'nuevo']);
?>
<div class="rejilla-form">
  <form class="tarjeta formulario" method="post" action="<?= e($destino) ?>" novalidate data-envio-unico data-regla-cobro
        data-confirmar="<?= $editando ? '¿Guardar los cambios de este tipo de transacción?' : '¿Crear este tipo de transacción?' ?>">
    <?= Csrf::field() ?>
    <header class="tarjeta-cab"><h2><?= $editando ? 'Datos del tipo' : 'Nuevo registro' ?></h2><span class="req-nota">* Obligatorio</span></header>
    <label class="campo<?= err_clase($errores, 'nombre') ?>">
      <span>Nombre *</span>
      <input type="text" name="nombre" value="<?= e($form['nombre']) ?>" maxlength="60" required data-contador placeholder="Ej. Giro Venezuela">
      <?= err_msg($errores, 'nombre') ?>
    </label>
    <div class="campo<?= err_clase($errores, 'regla') ?>">
      <span>Regla de cobro del valor del servicio *</span>
      <div class="opciones-regla">
        <?php foreach (Tarifa::REGLAS as $k => $txt): ?>
          <label class="check"><input type="radio" name="regla" value="<?= e($k) ?>"<?= $form['regla'] === $k ? ' checked' : '' ?>><span><?= e($txt) ?></span></label>
        <?php endforeach; ?>
      </div>
      <?= err_msg($errores, 'regla') ?>
    </div>
    <div class="fila-2">
      <label class="campo<?= err_clase($errores, 'porcentaje') ?>" data-solo-porcentaje>
        <span>Porcentaje (%)</span>
        <input type="text" name="porcentaje" value="<?= e($form['porcentaje']) ?>" maxlength="5" inputmode="decimal" placeholder="Ej. 8">
        <?= err_msg($errores, 'porcentaje') ?>
        <small class="ayuda">Solo para la regla de porcentaje. Ej.: 8 % de $100.000 = $8.000.</small>
      </label>
      <label class="campo<?= err_clase($errores, 'orden') ?>">
        <span>Orden en la lista</span>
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
      <button class="btn btn-primario" type="submit"><?= icon('check') ?><?= $editando ? 'Guardar cambios' : 'Crear tipo' ?></button>
      <a class="btn btn-suave" data-cancelar href="<?= e(url('parametrizacion/tipos')) ?>">Cancelar</a>
    </div>
  </form>
  <?php if ($editando): ?>
  <?php require APP_ROOT . '/app/views/partials/historial.php'; ?>
  <?php else: ?>
  <aside class="tarjeta nota-lateral">
    <h3>Reglas de cobro</h3>
    <p><b>Tabla por rangos:</b> $1.000 a $3.000 según el valor (RN-SER-01 a 05).</p>
    <p><b>Sin valor de venta:</b> el servicio siempre queda en $0 (recargas, apuestas, transacción familiar).</p>
    <p><b>Porcentaje:</b> se calcula sobre el valor de la transacción (giros a Venezuela, 8 %).</p>
    <p><b>Valor digitado:</b> el cajero escribe el valor del servicio (SOAT, mientras se define la tarifa del nuevo proveedor).</p>
    <p class="suave">Un tipo inactivo no aparece en el registro de transacciones. Cambiar la regla no modifica las transacciones ya registradas.</p>
  </aside>
  <?php endif; ?>
</div>
