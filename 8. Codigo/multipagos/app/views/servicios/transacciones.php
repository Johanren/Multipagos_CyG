<?php
$valorTxt = ctype_digit((string) $form['valor']) ? numero($form['valor']) : $form['valor'];
$servTxt = ctype_digit((string) $form['valor_servicio']) ? numero($form['valor_servicio']) : $form['valor_servicio'];
?>
<div class="rejilla-form">
  <?php if ($puedeCrear): ?>
  <form class="tarjeta formulario" method="post" action="<?= e(url('servicios/transacciones')) ?>" novalidate data-envio-unico data-en-linea
        data-operacion="transaccion" data-confirmar="¿Registrar esta transacción financiera?">
    <?= Csrf::field() ?>
    <header class="tarjeta-cab"><h2>Nuevo registro</h2><span class="req-nota">* Obligatorio</span></header>

    <div class="fila-2">
      <label class="campo campo-ro"><span>Fecha y hora (automática)</span>
        <input type="text" value="<?= e(date('d/m/Y H:i:s')) ?>" readonly tabindex="-1" data-ahora></label>
      <label class="campo<?= err_clase($errores, 'plataforma_id') ?>"><span>Plataforma *</span>
        <select name="plataforma_id" required data-resumen="Plataforma" data-autocompletar="Escriba para buscar la plataforma…" data-filtrar="tipo_id" data-todas-claves="<?= e(Plataformas::todasLasClaves($plataformas)) ?>">
          <option value="">Seleccione…</option>
          <?php foreach ($plataformas as $p): ?><option value="<?= (int) $p['id'] ?>" data-claves="<?= e($p['palabra_clave']) ?>"<?= (string) $form['plataforma_id'] === (string) $p['id'] ? ' selected' : '' ?>><?= e($p['nombre']) ?></option><?php endforeach; ?>
        </select><?= err_msg($errores, 'plataforma_id') ?></label>
    </div>

    <label class="campo<?= err_clase($errores, 'tipo_id') ?>"><span>Tipo de transacción *</span>
      <select name="tipo_id" required data-autocompletar="Escriba para buscar el tipo…" data-resumen="Tipo">
        <option value="">Seleccione…</option>
        <?php foreach ($tipos as $t): ?><option value="<?= (int) $t['id'] ?>" data-regla="<?= e($t['regla']) ?>" data-porcentaje="<?= e((float) $t['porcentaje']) ?>" data-regla-txt="<?= e(Tarifa::descripcionTipo($t)) ?>"<?= (string) $form['tipo_id'] === (string) $t['id'] ? ' selected' : '' ?>><?= e($t['nombre']) ?></option><?php endforeach; ?>
      </select><?= err_msg($errores, 'tipo_id') ?></label>

    <div class="fila-2">
      <label class="campo<?= err_clase($errores, 'valor') ?>"><span>Valor de transacción *</span>
        <span class="con-prefijo"><b>$</b><input type="text" name="valor" value="<?= e($valorTxt) ?>" inputmode="numeric" maxlength="13"
          required data-dinero data-valor-transaccion data-resumen="Valor"></span><?= err_msg($errores, 'valor') ?></label>
      <label class="campo campo-ro campo-calc<?= err_clase($errores, 'valor_servicio') ?>" data-campo-servicio><span data-etq-servicio>Valor del servicio (calculado)</span>
        <span class="con-prefijo"><b>$</b><input type="text" name="valor_servicio" value="<?= e($servTxt) ?>" inputmode="numeric" maxlength="13" readonly tabindex="-1" data-valor-servicio data-dinero data-resumen="Valor del servicio"></span>
        <small class="ayuda" data-regla-servicio>Según la tabla por rangos.</small><?= err_msg($errores, 'valor_servicio') ?></label>
    </div>
    <div class="aviso aviso-error" data-alerta-maximo hidden><?= icon('alert') ?><span><?= e(Tarifa::MENSAJE_MAXIMO) ?></span></div>

    <label class="campo campo-ro campo-calc"><span>Total del día (calculado)</span>
      <span class="con-prefijo"><b>$</b><input type="text" value="<?= e(numero($dia['servicio'])) ?>" readonly tabindex="-1"></span>
      <small class="ayuda">Suma de los valores de servicio registrados hoy (<?= numero($dia['n']) ?> transacciones).</small></label>

    <?php if (isset($errores['duplicado'])): ?>
      <div class="aviso aviso-aviso aviso-duplicado"><?= icon('alert') ?><div><span><?= e($errores['duplicado']) ?></span>
        <label class="check"><input type="checkbox" name="confirmar_duplicado" value="1"><span>Sí, es otra operación: registrarla</span></label></div></div>
    <?php endif; ?>

    <div class="form-botones">
      <button class="btn btn-exito-solido" type="submit"><?= icon('check') ?>Guardar</button>
      <button class="btn btn-suave" type="reset" data-limpiar>Limpiar</button>
      <a class="btn btn-suave" href="<?= e(url('servicios/transacciones', ['a' => 'historial'])) ?>"><?= icon('list') ?>Historial</a>
    </div>
  </form>
  <?php else: ?>
  <section class="tarjeta">
    <header class="tarjeta-cab"><h2>Consulta</h2></header>
    <p class="suave">Su rol puede consultar las transacciones, pero no registrarlas.</p>
    <a class="btn btn-suave" href="<?= e(url('servicios/transacciones', ['a' => 'historial'])) ?>"><?= icon('list') ?>Ver historial</a>
  </section>
  <?php endif; ?>

  <aside class="tarjeta nota-lateral tarifa">
    <h3>Tarifa del servicio</h3>
    <table class="tabla tabla-mini tabla-tarifa" data-tarifa data-maximo="<?= (int) Tarifa::MAXIMO ?>">
      <thead><tr><th>Valor de transacción</th><th class="num">Valor del servicio</th></tr></thead>
      <tbody>
      <?php foreach (Tarifa::rangos() as $r): ?>
        <tr data-desde="<?= (int) $r[0] ?>" data-hasta="<?= (int) $r[1] ?>" data-valor="<?= (int) $r[2] ?>">
          <td><?= $r[0] === 0 ? 'Menor a $10.000' : e(money($r[0]) . ' – ' . money($r[1])) ?></td>
          <td class="num"><b><?= e(money($r[2])) ?></b></td>
        </tr>
      <?php endforeach; ?>
        <tr data-desde="<?= (int) Tarifa::MAXIMO + 1 ?>" data-hasta="999999999999" data-valor="-1">
          <td>Mayor a $1.000.000</td><td class="num"><span class="chip chip-rojo">Alerta: no se registra</span></td>
        </tr>
      </tbody>
    </table>
    <?php if ($especiales): ?>
    <h3>Tipos con regla propia</h3>
    <table class="tabla tabla-mini">
      <thead><tr><th>Tipo</th><th class="num">Valor del servicio</th></tr></thead>
      <tbody>
      <?php foreach ($especiales as $t): ?>
        <tr><td><?= e($t['nombre']) ?></td><td class="num"><b><?= e($t['regla'] === 'cero' ? '$0' : ($t['regla'] === 'manual' ? 'Lo digita el usuario' : Tarifa::descripcionTipo($t))) ?></b></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
    <p class="suave">Los campos calculados son de solo lectura. El servidor recalcula el valor del servicio al guardar.</p>
  </aside>
</div>

<section class="tarjeta tarjeta-tabla">
  <header class="tarjeta-cab">
    <h2>Transacciones de hoy</h2>
    <div class="cinta-mini">
      <span><b><?= numero($dia['n']) ?></b> registros</span>
      <span>Transado <b><?= money($dia['transado']) ?></b></span>
      <span class="cinta-total">Servicio <b><?= money($dia['servicio']) ?></b></span>
    </div>
  </header>
  <div class="tabla-scroll">
    <table class="tabla">
      <thead><tr><th>N.º</th><th>Hora</th><th>Tipo</th><th>Plataforma</th><th class="num">Valor</th><th class="num">Servicio</th><th>Registró</th></tr></thead>
      <tbody>
      <?php foreach ($recientes as $t): ?>
        <tr>
          <td><span class="codigo"><?= (int) $t['id'] ?></span></td>
          <td class="nowrap"><?= e(date('H:i:s', strtotime($t['creado_en']))) ?></td>
          <td><strong><?= e($t['tipo']) ?></strong></td>
          <td><?= e($t['plataforma']) ?></td>
          <td class="num"><?= money($t['valor_transaccion']) ?></td>
          <td class="num"><b><?= money($t['valor_servicio']) ?></b></td>
          <td><?= e($t['usuario']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$recientes): ?><tr><td colspan="7" class="vacio">Aún no hay transacciones registradas hoy.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ((int) $dia['n'] > count($recientes)): ?>
    <p class="pie-tabla">Se muestran las últimas <?= count($recientes) ?> de <?= numero($dia['n']) ?>.
      <a class="enlace" href="<?= e(url('servicios/transacciones', ['a' => 'historial', 'desde' => date('Y-m-d'), 'hasta' => date('Y-m-d')])) ?>">Ver todas las de hoy</a></p>
  <?php endif; ?>
</section>
