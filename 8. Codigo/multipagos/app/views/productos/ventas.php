<?php
$sel = null;
foreach ($productos as $p) {
    if ((string) $form['producto_id'] === (string) $p['id']) { $sel = $p; }
}
?>
<div class="rejilla-form">
  <?php if ($puedeCrear): ?>
  <form class="tarjeta formulario" method="post" action="<?= e(url('productos/ventas')) ?>" novalidate data-envio-unico data-en-linea
        data-operacion="venta" data-confirmar="¿Confirmar esta venta? Se descontará del inventario.">
    <?= Csrf::field() ?>
    <header class="tarjeta-cab"><h2>Nueva venta</h2><span class="req-nota">* Obligatorio</span></header>

    <label class="campo campo-ro"><span>Fecha y hora (automática)</span>
      <input type="text" value="<?= e(date('d/m/Y H:i:s')) ?>" readonly tabindex="-1" data-ahora></label>

    <label class="campo<?= err_clase($errores, 'producto_id') ?>"><span>Artículo *</span>
      <select name="producto_id" required data-autocompletar="Escriba el nombre o el código…" data-producto data-resumen="Artículo">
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
        <input type="text" name="cantidad" value="<?= e($form['cantidad']) ?>" inputmode="numeric" maxlength="4" required data-entero data-cantidad data-resumen="Cantidad">
        <?= err_msg($errores, 'cantidad') ?></label>
    </div>
    <div class="fila-2">
      <label class="campo campo-ro campo-calc"><span>Precio unitario</span>
        <span class="con-prefijo"><b>$</b><input type="text" value="<?= $sel ? e(numero($sel['precio'])) : '0' ?>" readonly tabindex="-1" data-unitario></span></label>
      <label class="campo campo-ro campo-calc"><span>Total venta</span>
        <span class="con-prefijo"><b>$</b><input type="text" value="0" readonly tabindex="-1" data-total data-resumen="Total"></span></label>
    </div>
    <div class="validacion-stock" data-validacion-stock hidden></div>

    <?php if (isset($errores['duplicado'])): ?>
      <div class="aviso aviso-aviso aviso-duplicado"><?= icon('alert') ?><div><span><?= e($errores['duplicado']) ?></span>
        <label class="check"><input type="checkbox" name="confirmar_duplicado" value="1"><span>Sí, es otra venta: registrarla</span></label></div></div>
    <?php endif; ?>

    <div class="form-botones">
      <button class="btn btn-exito-solido" type="submit" data-boton-guardar><?= icon('check') ?>Guardar</button>
      <button class="btn btn-suave" type="reset" data-limpiar>Limpiar</button>
      <a class="btn btn-suave" href="<?= e(url('productos/ventas', ['a' => 'historial'])) ?>"><?= icon('list') ?>Historial</a>
    </div>
  </form>
  <?php else: ?>
  <section class="tarjeta"><header class="tarjeta-cab"><h2>Consulta</h2></header>
    <p class="suave">Su rol puede consultar las ventas, pero no registrarlas.</p>
    <a class="btn btn-suave" href="<?= e(url('productos/ventas', ['a' => 'historial'])) ?>"><?= icon('list') ?>Ver historial</a></section>
  <?php endif; ?>

  <aside class="tarjeta nota-lateral">
    <h3>Ventas del día</h3>
    <p class="cifra-dia"><?= money($dia['total']) ?><small><?= numero($dia['n']) ?> ventas · <?= numero($dia['unidades']) ?> unidades</small></p>
    <ul class="lista-reglas">
      <li>El precio es el parametrizado del producto y no se edita en la venta.</li>
      <li>Cada venta descuenta el inventario en el mismo instante; si no hay existencias suficientes, no se confirma.</li>
      <li>Una venta confirmada no se borra. Una devolución se registra en Inventario › Salidas y ajustes.</li>
    </ul>
  </aside>
</div>

<section class="tarjeta tarjeta-tabla">
  <header class="tarjeta-cab"><h2>Ventas de hoy</h2>
    <div class="cinta-mini"><span><b><?= numero($dia['unidades']) ?></b> unidades</span><span class="cinta-total">Total vendido hoy <b><?= money($dia['total']) ?></b></span></div></header>
  <div class="tabla-scroll">
    <table class="tabla">
      <thead><tr><th>N.º</th><th>Hora</th><th>Artículo</th><th class="num">Cant.</th><th class="num">Unitario</th><th class="num">Total</th><th>Registró</th></tr></thead>
      <tbody>
      <?php foreach ($recientes as $v): ?>
        <tr><td><span class="codigo"><?= (int) $v['id'] ?></span></td><td class="nowrap"><?= e(date('H:i:s', strtotime($v['creado_en']))) ?></td>
          <td><strong><?= e($v['nombre']) ?></strong> <span class="sub"><?= e($v['sku']) ?></span></td><td class="num"><?= numero($v['cantidad']) ?></td>
          <td class="num"><?= money($v['valor_unitario']) ?></td><td class="num"><b><?= money($v['valor_total']) ?></b></td><td><?= e($v['usuario']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$recientes): ?><tr><td colspan="7" class="vacio">Aún no hay ventas hoy.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ((int) $dia['n'] > count($recientes)): ?>
    <p class="pie-tabla">Se muestran las últimas <?= count($recientes) ?> de <?= numero($dia['n']) ?>.
      <a class="enlace" href="<?= e(url('productos/ventas', ['a' => 'historial', 'desde' => date('Y-m-d'), 'hasta' => date('Y-m-d')])) ?>">Ver todas las de hoy</a></p>
  <?php endif; ?>
</section>
