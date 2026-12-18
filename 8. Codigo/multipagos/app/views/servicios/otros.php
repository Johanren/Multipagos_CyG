<?php
$sel = null;
foreach ($servicios as $s) {
    if ((string) $form['servicio_id'] === (string) $s['id']) { $sel = $s; }
}
?>
<div class="rejilla-form">
  <?php if ($puedeCrear): ?>
  <form class="tarjeta formulario" method="post" action="<?= e(url('servicios/otros')) ?>" novalidate data-envio-unico data-en-linea
        data-operacion="otro" data-confirmar="¿Registrar este servicio?">
    <?= Csrf::field() ?>
    <header class="tarjeta-cab"><h2>Nuevo registro</h2><span class="req-nota">* Obligatorio</span></header>

    <label class="campo campo-ro"><span>Fecha y hora (automática)</span>
      <input type="text" value="<?= e(date('d/m/Y H:i:s')) ?>" readonly tabindex="-1" data-ahora></label>

    <div class="campo<?= err_clase($errores, 'servicio_id') ?>">
      <span>Tipo de servicio *</span>
      <div class="opciones-servicio">
        <?php foreach ($servicios as $s): ?>
          <label class="opcion-servicio">
            <input type="radio" name="servicio_id" value="<?= (int) $s['id'] ?>" data-precio="<?= (int) $s['precio_unitario'] ?>"<?= $s['tipo'] === 'Otro' ? ' data-libre="1"' : '' ?>
                   data-resumen-radio="Servicio" data-nombre="<?= e($s['nombre']) ?>"<?= $sel && (int) $sel['id'] === (int) $s['id'] ? ' checked' : '' ?>>
            <span><?= icon($s['tipo'] === 'Otro' ? 'grid' : ($s['nombre'] === 'Escáner' ? 'copy' : 'printer')) ?><b><?= e($s['nombre']) ?></b><small><?= $s['tipo'] === 'Otro' ? 'Valor a digitar' : money($s['precio_unitario']) . ' c/u' ?></small></span>
          </label>
        <?php endforeach; ?>
        <?php if (!$servicios): ?><p class="suave">No hay servicios de papelería ni de tipo «Otro» activos. El administrador los crea en Parametrización › Servicios.</p><?php endif; ?>
      </div>
      <?= err_msg($errores, 'servicio_id') ?>
    </div>

    <div class="fila-3">
      <label class="campo<?= err_clase($errores, 'cantidad') ?>"><span>Cantidad *</span>
        <input type="text" name="cantidad" value="<?= e($form['cantidad']) ?>" inputmode="numeric" maxlength="4" required data-entero data-cantidad data-resumen="Cantidad">
        <?= err_msg($errores, 'cantidad') ?></label>
      <label class="campo campo-ro campo-calc<?= err_clase($errores, 'valor_unitario') ?>"><span data-etq-unitario>Valor unitario</span>
        <span class="con-prefijo"><b>$</b><input type="text" name="valor_unitario" value="<?= e(ctype_digit((string) $form['valor_unitario']) ? numero($form['valor_unitario']) : $form['valor_unitario']) ?>"
          inputmode="numeric" maxlength="13" readonly tabindex="-1" data-unitario data-dinero data-resumen="Valor unitario"></span>
        <?= err_msg($errores, 'valor_unitario') ?></label>
      <label class="campo campo-ro campo-calc"><span>Valor total</span>
        <span class="con-prefijo"><b>$</b><input type="text" value="0" readonly tabindex="-1" data-total data-resumen="Total"></span></label>
    </div>

    <?php if (isset($errores['duplicado'])): ?>
      <div class="aviso aviso-aviso aviso-duplicado"><?= icon('alert') ?><div><span><?= e($errores['duplicado']) ?></span>
        <label class="check"><input type="checkbox" name="confirmar_duplicado" value="1"><span>Sí, es otra operación: registrarla</span></label></div></div>
    <?php endif; ?>

    <div class="form-botones">
      <button class="btn btn-exito-solido" type="submit"><?= icon('check') ?>Guardar</button>
      <button class="btn btn-suave" type="reset" data-limpiar>Limpiar</button>
      <a class="btn btn-suave" href="<?= e(url('servicios/otros', ['a' => 'historial'])) ?>"><?= icon('list') ?>Historial</a>
    </div>
  </form>
  <?php else: ?>
  <section class="tarjeta"><header class="tarjeta-cab"><h2>Consulta</h2></header>
    <p class="suave">Su rol puede consultar estos registros, pero no crearlos.</p>
    <a class="btn btn-suave" href="<?= e(url('servicios/otros', ['a' => 'historial'])) ?>"><?= icon('list') ?>Ver historial</a></section>
  <?php endif; ?>

  <aside class="tarjeta nota-lateral">
    <h3>Venta de hoy</h3>
    <p class="cifra-dia"><?= money($dia['total']) ?><small><?= numero($dia['n']) ?> registros</small></p>
    <table class="tabla tabla-mini">
      <?php foreach ($porServicio as $p): ?>
        <tr><td><?= e($p['nombre']) ?> <span class="suave">× <?= numero($p['cantidad']) ?></span></td><td class="num"><b><?= money($p['total']) ?></b></td></tr>
      <?php endforeach; ?>
      <?php if (!$porServicio): ?><tr><td class="suave">Sin registros hoy.</td></tr><?php endif; ?>
    </table>
    <p class="suave">Papelería: el valor unitario viene de la parametrización. Servicios de tipo «Otro»: el valor unitario se digita en cada registro.</p>
  </aside>
</div>

<section class="tarjeta tarjeta-tabla">
  <header class="tarjeta-cab"><h2>Registros de hoy</h2>
    <div class="cinta-mini"><span class="cinta-total">Total <b><?= money($dia['total']) ?></b></span></div></header>
  <div class="tabla-scroll">
    <table class="tabla">
      <thead><tr><th>N.º</th><th>Hora</th><th>Servicio</th><th class="num">Cantidad</th><th class="num">Unitario</th><th class="num">Total</th><th>Registró</th></tr></thead>
      <tbody>
      <?php foreach ($recientes as $v): ?>
        <tr><td><span class="codigo"><?= (int) $v['id'] ?></span></td><td class="nowrap"><?= e(date('H:i:s', strtotime($v['creado_en']))) ?></td>
          <td><strong><?= e($v['servicio']) ?></strong></td><td class="num"><?= numero($v['cantidad']) ?></td>
          <td class="num"><?= money($v['valor_unitario']) ?></td><td class="num"><b><?= money($v['valor_total']) ?></b></td><td><?= e($v['usuario']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$recientes): ?><tr><td colspan="7" class="vacio">Aún no hay registros hoy.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ((int) $dia['n'] > count($recientes)): ?>
    <p class="pie-tabla">Se muestran los últimos <?= count($recientes) ?> de <?= numero($dia['n']) ?>.
      <a class="enlace" href="<?= e(url('servicios/otros', ['a' => 'historial', 'desde' => date('Y-m-d'), 'hasta' => date('Y-m-d')])) ?>">Ver todos los de hoy</a></p>
  <?php endif; ?>
</section>
