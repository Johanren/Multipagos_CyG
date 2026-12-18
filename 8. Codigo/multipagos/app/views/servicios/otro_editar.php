<?php
$registro = Db::one('SELECT nombre FROM usuarios WHERE id = ?', [$actual['usuario_id']]);
?>
<div class="rejilla-form">
  <form class="tarjeta formulario" method="post" action="<?= e(url('servicios/otros', ['a' => 'editar', 'id' => $actual['id']])) ?>" novalidate data-envio-unico
        data-operacion="otro" data-confirmar="¿Guardar la corrección del registro N.º <?= (int) $actual['id'] ?>? Quedará registrada en la bitácora.">
    <?= Csrf::field() ?>
    <header class="tarjeta-cab"><h2>Registro N.º <?= (int) $actual['id'] ?></h2><span class="req-nota">* Obligatorio</span></header>

    <div class="fila-2">
      <label class="campo campo-ro"><span>Fecha y hora del registro</span>
        <input type="text" value="<?= e(date('d/m/Y H:i:s', strtotime($actual['creado_en']))) ?>" readonly tabindex="-1"></label>
      <label class="campo campo-ro"><span>Registró</span>
        <input type="text" value="<?= e($registro ? $registro['nombre'] : '') ?>" readonly tabindex="-1"></label>
    </div>

    <div class="campo<?= err_clase($errores, 'servicio_id') ?>">
      <span>Tipo de servicio *</span>
      <div class="opciones-servicio">
        <?php foreach ($servicios as $s):
            // Papelería: el mismo servicio conserva el precio con que se registró
            $precio = (int) $s['id'] === (int) $actual['servicio_id'] && $s['tipo'] !== 'Otro' ? (int) $actual['valor_unitario'] : (int) $s['precio_unitario']; ?>
          <label class="opcion-servicio">
            <input type="radio" name="servicio_id" value="<?= (int) $s['id'] ?>" data-precio="<?= $precio ?>"<?= $s['tipo'] === 'Otro' ? ' data-libre="1"' : '' ?>
                   <?= (string) $form['servicio_id'] === (string) $s['id'] ? ' checked' : '' ?>>
            <span><?= icon($s['tipo'] === 'Otro' ? 'grid' : 'printer') ?><b><?= e($s['nombre']) ?></b><small><?= $s['tipo'] === 'Otro' ? 'Valor a digitar' : money($precio) . ' c/u' ?></small></span>
          </label>
        <?php endforeach; ?>
      </div>
      <?= err_msg($errores, 'servicio_id') ?>
    </div>

    <div class="fila-3">
      <label class="campo<?= err_clase($errores, 'cantidad') ?>"><span>Cantidad *</span>
        <input type="text" name="cantidad" value="<?= e($form['cantidad']) ?>" inputmode="numeric" maxlength="4" required data-entero data-cantidad>
        <?= err_msg($errores, 'cantidad') ?></label>
      <label class="campo campo-ro campo-calc<?= err_clase($errores, 'valor_unitario') ?>"><span data-etq-unitario>Valor unitario</span>
        <span class="con-prefijo"><b>$</b><input type="text" name="valor_unitario" value="<?= e(ctype_digit((string) $form['valor_unitario']) ? numero($form['valor_unitario']) : $form['valor_unitario']) ?>"
          inputmode="numeric" maxlength="13" readonly tabindex="-1" data-unitario data-dinero></span>
        <?= err_msg($errores, 'valor_unitario') ?></label>
      <label class="campo campo-ro campo-calc"><span>Valor total</span>
        <span class="con-prefijo"><b>$</b><input type="text" value="<?= e(numero($actual['valor_total'])) ?>" readonly tabindex="-1" data-total></span></label>
    </div>

    <label class="campo<?= err_clase($errores, 'motivo') ?>"><span>Motivo de la corrección *</span>
      <textarea name="motivo" rows="2" maxlength="300" required data-contador placeholder="Ej. Eran 5 copias y no 50"><?= e($form['motivo']) ?></textarea>
      <?= err_msg($errores, 'motivo') ?></label>

    <div class="form-botones">
      <button class="btn btn-primario" type="submit"><?= icon('check') ?>Guardar cambios</button>
      <a class="btn btn-suave" data-cancelar href="<?= e(url('servicios/otros', ['a' => 'historial'])) ?>">Cancelar</a>
    </div>
    <p class="suave">Solo el rol Administrador puede corregir estos registros. El cambio y su motivo quedan en la bitácora.</p>
  </form>
  <?php require APP_ROOT . '/app/views/partials/historial.php'; ?>
</div>
