<?php
$sel = null;
foreach ($productos as $p) {
    if ((string) $form['producto_id'] === (string) $p['id']) { $sel = $p; }
}
$registro = Db::one('SELECT nombre FROM usuarios WHERE id = ?', [$actual['usuario_id']]);
?>
<div class="rejilla-form">
  <form class="tarjeta formulario" method="post" action="<?= e(url('productos/ventas', ['a' => 'editar', 'id' => $actual['id']])) ?>" novalidate data-envio-unico
        data-operacion="venta" data-confirmar="¿Guardar la corrección de la venta N.º <?= (int) $actual['id'] ?>? El inventario se ajustará y quedará en la bitácora.">
    <?= Csrf::field() ?>
    <header class="tarjeta-cab"><h2>Venta N.º <?= (int) $actual['id'] ?></h2><span class="req-nota">* Obligatorio</span></header>

    <div class="fila-2">
      <label class="campo campo-ro"><span>Fecha y hora de la venta</span>
        <input type="text" value="<?= e(date('d/m/Y H:i:s', strtotime($actual['creado_en']))) ?>" readonly tabindex="-1"></label>
      <label class="campo campo-ro"><span>Registró</span>
        <input type="text" value="<?= e($registro ? $registro['nombre'] : '') ?>" readonly tabindex="-1"></label>
    </div>

    <label class="campo<?= err_clase($errores, 'producto_id') ?>"><span>Artículo *</span>
      <select name="producto_id" required data-autocompletar="Escriba el nombre o el código…" data-producto>
        <option value="">Seleccione…</option>
        <?php foreach ($productos as $p): ?>
          <option value="<?= (int) $p['id'] ?>" data-precio="<?= (int) $p['precio'] ?>" data-stock="<?= (int) $p['stock_actual'] ?>"
            data-minimo="<?= (int) $p['stock_minimo'] ?>"<?= $sel && (int) $sel['id'] === (int) $p['id'] ? ' selected' : '' ?>><?= e($p['sku'] . ' · ' . $p['nombre']) ?></option>
        <?php endforeach; ?>
      </select><?= err_msg($errores, 'producto_id') ?></label>

    <div class="fila-2">
      <label class="campo campo-ro"><span>Stock disponible</span>
        <input type="text" value="<?= $sel ? e(numero($sel['stock_actual']) . ' unidades') : '—' ?>" readonly tabindex="-1" data-stock-txt></label>
      <label class="campo<?= err_clase($errores, 'cantidad') ?>"><span>Cantidad *</span>
        <input type="text" name="cantidad" value="<?= e($form['cantidad']) ?>" inputmode="numeric" maxlength="4" required data-entero data-cantidad>
        <?= err_msg($errores, 'cantidad') ?></label>
    </div>
    <div class="fila-2">
      <label class="campo campo-ro campo-calc"><span>Precio unitario</span>
        <span class="con-prefijo"><b>$</b><input type="text" value="<?= $sel ? e(numero($sel['precio'])) : '0' ?>" readonly tabindex="-1" data-unitario></span></label>
      <label class="campo campo-ro campo-calc"><span>Total venta</span>
        <span class="con-prefijo"><b>$</b><input type="text" value="<?= e(numero($actual['valor_total'])) ?>" readonly tabindex="-1" data-total></span></label>
    </div>
    <div class="validacion-stock" data-validacion-stock hidden></div>

    <label class="campo<?= err_clase($errores, 'motivo') ?>"><span>Motivo de la corrección *</span>
      <textarea name="motivo" rows="2" maxlength="300" required data-contador placeholder="Ej. Se registraron 3 unidades y eran 2"><?= e($form['motivo']) ?></textarea>
      <?= err_msg($errores, 'motivo') ?></label>

    <div class="form-botones">
      <button class="btn btn-primario" type="submit" data-boton-guardar><?= icon('check') ?>Guardar cambios</button>
      <a class="btn btn-suave" data-cancelar href="<?= e(url('productos/ventas', ['a' => 'historial'])) ?>">Cancelar</a>
    </div>
    <p class="suave">El stock del artículo incluye las unidades de esta venta. Al guardar, el inventario se ajusta con movimientos de ajuste que citan esta venta; los movimientos anteriores no se modifican.</p>
  </form>
  <?php require APP_ROOT . '/app/views/partials/historial.php'; ?>
</div>
