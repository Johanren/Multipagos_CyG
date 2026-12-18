<?php
$entra = (int) $actual['sentido'] > 0;
$registro = Db::one('SELECT nombre FROM usuarios WHERE id = ?', [$actual['usuario_id']]);
?>
<div class="rejilla-form">
  <form class="tarjeta formulario" method="post" action="<?= e(url('inventario/movimientos', ['a' => 'editar', 'id' => $actual['id']])) ?>" novalidate data-envio-unico
        data-confirmar="¿Guardar la corrección del movimiento N.º <?= (int) $actual['id'] ?>? El stock se ajustará y quedará en la bitácora.">
    <?= Csrf::field() ?>
    <header class="tarjeta-cab"><h2>Movimiento N.º <?= (int) $actual['id'] ?></h2>
      <span class="chip chip-<?= $entra ? 'verde' : 'rojo' ?>"><?= e(Inventario::etiqueta($actual['tipo'])) ?></span></header>

    <dl class="datos">
      <div><dt>Producto</dt><dd><?= e($actual['sku'] . ' · ' . $actual['nombre']) ?></dd></div>
      <div><dt>Stock actual</dt><dd><?= numero($actual['stock_actual']) ?> unidades</dd></div>
      <div><dt>Fecha</dt><dd><?= e(date('d/m/Y H:i:s', strtotime($actual['creado_en']))) ?></dd></div>
      <div><dt>Registró</dt><dd><?= e($registro ? $registro['nombre'] : '') ?></dd></div>
    </dl>

    <div class="fila-2">
      <label class="campo<?= err_clase($errores, 'cantidad') ?>"><span>Cantidad (<?= $entra ? 'entrada' : 'salida' ?>) *</span>
        <input type="text" name="cantidad" value="<?= e($form['cantidad']) ?>" inputmode="numeric" maxlength="4" required data-entero>
        <?= err_msg($errores, 'cantidad') ?></label>
      <label class="campo<?= err_clase($errores, 'costo_unitario') ?>"><span>Costo unitario</span>
        <span class="con-prefijo"><b>$</b><input type="text" name="costo_unitario" value="<?= e(ctype_digit((string) $form['costo_unitario']) ? numero($form['costo_unitario']) : $form['costo_unitario']) ?>" inputmode="numeric" maxlength="13" data-dinero></span>
        <?= err_msg($errores, 'costo_unitario') ?></label>
    </div>
    <label class="campo<?= err_clase($errores, 'observacion') ?>"><span>Observación</span>
      <textarea name="observacion" rows="2" maxlength="500" data-contador><?= e($form['observacion']) ?></textarea>
      <?= err_msg($errores, 'observacion') ?></label>
    <label class="campo<?= err_clase($errores, 'motivo') ?>"><span>Motivo de la corrección *</span>
      <textarea name="motivo" rows="2" maxlength="300" required data-contador placeholder="Ej. Se digitaron 50 unidades y eran 5"><?= e($form['motivo']) ?></textarea>
      <?= err_msg($errores, 'motivo') ?></label>

    <div class="form-botones">
      <button class="btn btn-primario" type="submit"><?= icon('check') ?>Guardar cambios</button>
      <a class="btn btn-suave" data-cancelar href="<?= e(url('inventario/movimientos')) ?>">Cancelar</a>
    </div>
    <p class="suave">Al cambiar la cantidad, el stock del producto se ajusta en la diferencia (no puede quedar negativo). Solo el rol Administrador puede corregir movimientos.</p>
  </form>
  <?php require APP_ROOT . '/app/views/partials/historial.php'; ?>
</div>
