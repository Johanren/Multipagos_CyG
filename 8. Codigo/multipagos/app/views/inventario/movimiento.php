<?php
$sel = null;
foreach ($productos as $p) {
    if ((string) $form['producto_id'] === (string) $p['id']) { $sel = $p; }
}
$costoTxt = $form['costo'] !== '' ? (ctype_digit((string) $form['costo']) ? numero($form['costo']) : $form['costo']) : ($sel ? numero($sel['costo']) : '0');
$tiposObs = [];
foreach (Inventario::tipos() as $k => $t) {
    if ($t[3]) { $tiposObs[] = $k; }
}
?>
<div class="rejilla-form">
  <?php if ($puede): ?>
  <form class="tarjeta formulario" method="post" action="<?= e(url($ruta)) ?>" novalidate data-envio-unico data-en-linea
        data-operacion="<?= $esEntrada ? 'entrada' : 'salida' ?>"
        data-confirmar="<?= $esEntrada ? '¿Registrar esta entrada? Aumentará el stock del producto.' : '¿Registrar este movimiento? Cambiará el stock del producto y no se podrá borrar.' ?>">
    <?= Csrf::field() ?>
    <header class="tarjeta-cab"><h2><?= $esEntrada ? 'Nueva entrada' : 'Nueva salida o ajuste' ?></h2><span class="req-nota">* Obligatorio</span></header>

    <div class="fila-2">
      <label class="campo campo-ro"><span>Fecha y hora (automática)</span>
        <input type="text" value="<?= e(date('d/m/Y H:i:s')) ?>" readonly tabindex="-1" data-ahora></label>
      <label class="campo<?= err_clase($errores, 'tipo') ?>"><span>Tipo de movimiento *</span>
        <select name="tipo" required data-tipo-mov data-resumen="Tipo">
          <?php if (!$esEntrada): ?><option value="">Seleccione…</option><?php endif; ?>
          <?php foreach ($tipos as $k => $etq): ?>
            <option value="<?= e($k) ?>" data-sentido="<?= Inventario::sentido($k) ?>" data-obs="<?= in_array($k, $tiposObs, true) ? '1' : '0' ?>"<?= $form['tipo'] === $k ? ' selected' : '' ?>>
              <?= e($etq) ?><?= $esEntrada ? '' : (Inventario::sentido($k) > 0 ? ' (+ suma)' : ' (− resta)') ?></option>
          <?php endforeach; ?>
        </select><?= err_msg($errores, 'tipo') ?></label>
    </div>

    <label class="campo<?= err_clase($errores, 'producto_id') ?>"><span>Producto *</span>
      <select name="producto_id" required data-autocompletar="Escriba el nombre o el código…" data-producto data-resumen="Producto">
        <option value="">Seleccione…</option>
        <?php foreach ($productos as $p): ?>
          <option value="<?= (int) $p['id'] ?>" data-stock="<?= (int) $p['stock_actual'] ?>" data-costo="<?= (int) $p['costo'] ?>"<?= $sel && (int) $sel['id'] === (int) $p['id'] ? ' selected' : '' ?>>
            <?= e($p['sku'] . ' · ' . $p['nombre']) ?><?= (int) $p['estado'] === 1 ? '' : ' (inactivo)' ?></option>
        <?php endforeach; ?>
      </select><?= err_msg($errores, 'producto_id') ?></label>

    <div class="fila-2">
      <label class="campo campo-ro"><span>Stock actual</span>
        <input type="text" value="<?= $sel ? e(numero($sel['stock_actual']) . ' unidades') : '—' ?>" readonly tabindex="-1" data-stock-txt></label>
      <label class="campo<?= err_clase($errores, 'cantidad') ?>"><span>Cantidad *</span>
        <input type="text" name="cantidad" value="<?= e($form['cantidad']) ?>" inputmode="numeric" maxlength="4" required data-entero data-cantidad data-resumen="Cantidad">
        <?= err_msg($errores, 'cantidad') ?></label>
    </div>

    <?php if ($esEntrada): ?>
    <div class="fila-2">
      <label class="campo<?= err_clase($errores, 'costo') ?>"><span>Costo unitario (COP) *</span>
        <span class="con-prefijo"><b>$</b><input type="text" name="costo" value="<?= e($costoTxt) ?>" inputmode="numeric" maxlength="13" required data-dinero data-costo-entrada></span>
        <?= err_msg($errores, 'costo') ?></label>
      <label class="campo campo-ro campo-calc"><span>Total (calculado)</span>
        <span class="con-prefijo"><b>$</b><input type="text" value="0" readonly tabindex="-1" data-total data-resumen="Total"></span></label>
    </div>
    <?php if ($puedeCosto): ?>
      <label class="check"><input type="checkbox" name="actualizar_costo" value="1"<?= $form['actualizar_costo'] ? ' checked' : '' ?>><span>Actualizar el costo del producto con este valor (afecta la valorización del inventario)</span></label>
    <?php endif; ?>
    <?php endif; ?>

    <label class="campo<?= err_clase($errores, 'observacion') ?>"><span data-etq-obs><?= $esEntrada ? 'Observación (proveedor, factura o novedad)' : 'Observación (motivo / soporte) *' ?></span>
      <textarea name="observacion" rows="2" maxlength="500" data-contador data-observacion><?= e($form['observacion']) ?></textarea>
      <?= err_msg($errores, 'observacion') ?></label>

    <?php if (isset($errores['duplicado'])): ?>
      <div class="aviso aviso-aviso aviso-duplicado"><?= icon('alert') ?><div><span><?= e($errores['duplicado']) ?></span>
        <label class="check"><input type="checkbox" name="confirmar_duplicado" value="1"><span>Sí, es otro movimiento: registrarlo</span></label></div></div>
    <?php endif; ?>

    <div class="form-botones">
      <button class="btn btn-exito-solido" type="submit"><?= icon('check') ?>Guardar</button>
      <button class="btn btn-suave" type="reset" data-limpiar>Limpiar</button>
      <a class="btn btn-suave" href="<?= e(url('inventario/movimientos')) ?>"><?= icon('list') ?>Movimientos</a>
    </div>
  </form>
  <?php else: ?>
  <section class="tarjeta"><header class="tarjeta-cab"><h2>Sin permiso para registrar</h2></header>
    <p class="suave"><?= $esEntrada ? 'Su rol no puede registrar entradas de inventario.' : 'Las salidas, pérdidas y ajustes requieren autorización: su rol no puede registrarlos. Solicítelo al administrador.' ?></p>
    <a class="btn btn-suave" href="<?= e(url('inventario/movimientos')) ?>"><?= icon('list') ?>Ver movimientos</a></section>
  <?php endif; ?>

  <aside class="tarjeta nota-lateral efecto" data-efecto>
    <h3>Efecto en el inventario</h3>
    <div class="efecto-cifras">
      <div><strong data-efecto-actual><?= $sel ? numero($sel['stock_actual']) : '—' ?></strong><span>Stock actual</span></div>
      <div class="efecto-op"><strong data-efecto-delta>0</strong></div>
      <div><strong data-efecto-nuevo>—</strong><span>Stock nuevo</span></div>
    </div>
    <div class="aviso aviso-error" data-efecto-negativo hidden><?= icon('alert') ?><span>La salida supera las existencias: no se podrá registrar.</span></div>
    <div class="aviso aviso-aviso"><?= icon('lock') ?><span>Los movimientos confirmados no se eliminan: se corrigen con movimientos de ajuste (RN-INV-05).</span></div>
  </aside>
</div>

<section class="tarjeta tarjeta-tabla">
  <header class="tarjeta-cab"><h2><?= $esEntrada ? 'Últimas entradas' : 'Últimas salidas y ajustes' ?></h2>
    <a class="enlace" href="<?= e(url('inventario/movimientos')) ?>">Ver historial completo</a></header>
  <div class="tabla-scroll">
    <table class="tabla">
      <thead><tr><th>N.º</th><th>Fecha</th><th>Tipo</th><th>Producto</th><th class="num">Cant.</th><th class="num">Stock</th><?= $esEntrada ? '<th class="num">Total</th>' : '' ?><th>Observación</th><th>Registró</th></tr></thead>
      <tbody>
      <?php foreach ($recientes as $m): ?>
        <tr><td><span class="codigo"><?= (int) $m['id'] ?></span></td>
          <td class="nowrap"><?= e(date('d/m/Y H:i', strtotime($m['creado_en']))) ?></td>
          <td><span class="chip chip-<?= (int) $m['sentido'] > 0 ? 'verde' : 'rojo' ?>"><?= e(Inventario::etiqueta($m['tipo'])) ?></span></td>
          <td><strong><?= e($m['nombre']) ?></strong> <span class="sub"><?= e($m['sku']) ?></span></td>
          <td class="num"><b class="<?= (int) $m['sentido'] > 0 ? 't-verde' : 't-rojo' ?>"><?= (int) $m['sentido'] > 0 ? '+' : '−' ?><?= numero($m['cantidad']) ?></b></td>
          <td class="num nowrap"><?= numero($m['stock_anterior']) ?> → <b><?= numero($m['stock_nuevo']) ?></b></td>
          <?= $esEntrada ? '<td class="num">' . money($m['total']) . '</td>' : '' ?>
          <td><?= e($m['observacion']) ?></td><td><?= e($m['usuario']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$recientes): ?><tr><td colspan="9" class="vacio">Sin movimientos registrados.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
