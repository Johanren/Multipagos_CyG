<?php
$destino = $editando ? url('parametrizacion/plataformas', ['a' => 'editar', 'id' => $actual['id']]) : url('parametrizacion/plataformas', ['a' => 'nuevo']);
?>
<div class="rejilla-form">
  <form class="tarjeta formulario" method="post" action="<?= e($destino) ?>" novalidate data-envio-unico
        data-confirmar="<?= $editando ? '¿Guardar los cambios de esta plataforma?' : '¿Crear esta plataforma?' ?>">
    <?= Csrf::field() ?>
    <header class="tarjeta-cab"><h2><?= $editando ? 'Datos de la plataforma' : 'Nuevo registro' ?></h2><span class="req-nota">* Obligatorio</span></header>
    <label class="campo<?= err_clase($errores, 'nombre') ?>">
      <span>Nombre *</span>
      <input type="text" name="nombre" value="<?= e($form['nombre']) ?>" maxlength="40" required data-contador placeholder="Ej. Puntored">
      <?= err_msg($errores, 'nombre') ?>
    </label>
    <label class="campo<?= err_clase($errores, 'palabra_clave') ?>">
      <span>Palabra clave</span>
      <input type="text" name="palabra_clave" value="<?= e($form['palabra_clave']) ?>" maxlength="100" placeholder="Ej. PUNTORED">
      <?= err_msg($errores, 'palabra_clave') ?>
      <small class="ayuda">Al elegir esta plataforma, solo aparecen los tipos de transacción que contienen esta palabra. Puede escribir varias separadas por coma. Vacía (p. ej. «NO APLICA») = solo los tipos que no son de ninguna otra plataforma.</small>
      <?php if ($editando): ?>
        <small class="ayuda">Hoy muestra <?= numero(count($coinciden)) ?> tipo(s) activo(s)<?= $coinciden ? ': ' . e(implode(' · ', array_slice($coinciden, 0, 12))) . (count($coinciden) > 12 ? '…' : '') : '' ?>.</small>
      <?php endif; ?>
    </label>
    <div class="fila-2">
      <label class="campo<?= err_clase($errores, 'orden') ?>">
        <span>Orden en la lista</span>
        <input type="text" name="orden" value="<?= e($form['orden']) ?>" maxlength="5" inputmode="numeric">
        <?= err_msg($errores, 'orden') ?>
      </label>
      <div class="campo">
        <span>Estado</span>
        <div class="segmentado">
          <label><input type="radio" name="estado" value="1"<?= (int) $form['estado'] === 1 ? ' checked' : '' ?>><span>Activo</span></label>
          <label><input type="radio" name="estado" value="0"<?= (int) $form['estado'] === 0 ? ' checked' : '' ?>><span>Inactivo</span></label>
        </div>
      </div>
    </div>
    <div class="form-botones">
      <button class="btn btn-primario" type="submit"><?= icon('check') ?><?= $editando ? 'Guardar cambios' : 'Crear plataforma' ?></button>
      <a class="btn btn-suave" data-cancelar href="<?= e(url('parametrizacion/plataformas')) ?>">Cancelar</a>
    </div>
  </form>
  <?php if ($editando): ?>
  <?php require APP_ROOT . '/app/views/partials/historial.php'; ?>
  <?php else: ?>
  <aside class="tarjeta nota-lateral">
    <h3>¿Para qué sirve la palabra clave?</h3>
    <p>En el registro de transacciones, al elegir la plataforma, el select de <b>Tipo de transacción</b> solo muestra los tipos cuyo nombre contiene la palabra clave.</p>
    <p>Ejemplo: con la palabra <b>PUNTORED</b> aparecen «Deposito Nequi Puntored», «Retiro Daviplata Puntored», etc.</p>
    <p class="suave">Una plataforma inactiva no aparece en el registro de transacciones; las transacciones ya registradas no cambian.</p>
  </aside>
  <?php endif; ?>
</div>
