<?php
$valorTxt = ctype_digit((string) $form['valor']) ? numero($form['valor']) : $form['valor'];
$servTxt = ctype_digit((string) $form['valor_servicio']) ? numero($form['valor_servicio']) : $form['valor_servicio'];
$registro = Db::one('SELECT nombre FROM usuarios WHERE id = ?', [$actual['usuario_id']]);
?>
<div class="rejilla-form">
  <form class="tarjeta formulario" method="post" action="<?= e(url('servicios/transacciones', ['a' => 'editar', 'id' => $actual['id']])) ?>" novalidate data-envio-unico
        data-operacion="transaccion" data-confirmar="¿Guardar la corrección de la transacción N.º <?= (int) $actual['id'] ?>? Quedará registrada en la bitácora.">
    <?= Csrf::field() ?>
    <header class="tarjeta-cab"><h2>Transacción N.º <?= (int) $actual['id'] ?></h2><span class="req-nota">* Obligatorio</span></header>

    <div class="fila-2">
      <label class="campo campo-ro"><span>Fecha y hora del registro</span>
        <input type="text" value="<?= e(date('d/m/Y H:i:s', strtotime($actual['creado_en']))) ?>" readonly tabindex="-1"></label>
      <label class="campo campo-ro"><span>Registró</span>
        <input type="text" value="<?= e($registro ? $registro['nombre'] : '') ?>" readonly tabindex="-1"></label>
    </div>

    <label class="campo<?= err_clase($errores, 'plataforma_id') ?>"><span>Plataforma *</span>
      <select name="plataforma_id" required data-autocompletar="Escriba para buscar la plataforma…" data-filtrar="tipo_id" data-todas-claves="<?= e(Plataformas::todasLasClaves($plataformas)) ?>">
        <option value="">Seleccione…</option>
        <?php foreach ($plataformas as $p): ?><option value="<?= (int) $p['id'] ?>" data-claves="<?= e($p['palabra_clave']) ?>"<?= (string) $form['plataforma_id'] === (string) $p['id'] ? ' selected' : '' ?>><?= e($p['nombre']) ?></option><?php endforeach; ?>
      </select><?= err_msg($errores, 'plataforma_id') ?></label>

    <label class="campo<?= err_clase($errores, 'tipo_id') ?>"><span>Tipo de transacción *</span>
      <select name="tipo_id" required data-autocompletar="Escriba para buscar el tipo…">
        <option value="">Seleccione…</option>
        <?php foreach ($tipos as $t): ?><option value="<?= (int) $t['id'] ?>" data-regla="<?= e($t['regla']) ?>" data-porcentaje="<?= e((float) $t['porcentaje']) ?>" data-regla-txt="<?= e(Tarifa::descripcionTipo($t)) ?>"<?= (string) $form['tipo_id'] === (string) $t['id'] ? ' selected' : '' ?>><?= e($t['nombre']) ?></option><?php endforeach; ?>
      </select><?= err_msg($errores, 'tipo_id') ?></label>

    <div class="fila-2">
      <label class="campo<?= err_clase($errores, 'valor') ?>"><span>Valor de transacción *</span>
        <span class="con-prefijo"><b>$</b><input type="text" name="valor" value="<?= e($valorTxt) ?>" inputmode="numeric" maxlength="13"
          required data-dinero data-valor-transaccion></span><?= err_msg($errores, 'valor') ?></label>
      <label class="campo campo-ro campo-calc<?= err_clase($errores, 'valor_servicio') ?>" data-campo-servicio><span data-etq-servicio>Valor del servicio (calculado)</span>
        <span class="con-prefijo"><b>$</b><input type="text" name="valor_servicio" value="<?= e($servTxt) ?>" inputmode="numeric" maxlength="13" readonly tabindex="-1" data-valor-servicio data-dinero></span>
        <small class="ayuda" data-regla-servicio>Según la tabla por rangos.</small><?= err_msg($errores, 'valor_servicio') ?></label>
    </div>
    <div class="aviso aviso-error" data-alerta-maximo hidden><?= icon('alert') ?><span><?= e(Tarifa::MENSAJE_MAXIMO) ?></span></div>

    <label class="campo<?= err_clase($errores, 'motivo') ?>"><span>Motivo de la corrección *</span>
      <textarea name="motivo" rows="2" maxlength="300" required data-contador placeholder="Ej. Se registró con la plataforma equivocada"><?= e($form['motivo']) ?></textarea>
      <?= err_msg($errores, 'motivo') ?></label>

    <!-- Tarifa por rangos para el cálculo en pantalla (el servidor recalcula al guardar) -->
    <table hidden data-tarifa data-maximo="<?= (int) Tarifa::MAXIMO ?>"><tbody>
      <?php foreach (Tarifa::rangos() as $r): ?><tr data-desde="<?= (int) $r[0] ?>" data-hasta="<?= (int) $r[1] ?>" data-valor="<?= (int) $r[2] ?>"><td></td></tr><?php endforeach; ?>
      <tr data-desde="<?= (int) Tarifa::MAXIMO + 1 ?>" data-hasta="999999999999" data-valor="-1"><td></td></tr>
    </tbody></table>

    <div class="form-botones">
      <button class="btn btn-primario" type="submit"><?= icon('check') ?>Guardar cambios</button>
      <a class="btn btn-suave" data-cancelar href="<?= e(url('servicios/transacciones', ['a' => 'historial'])) ?>">Cancelar</a>
    </div>
    <p class="suave">Solo el rol Administrador puede corregir transacciones. El cambio y su motivo quedan en la bitácora.</p>
  </form>
  <?php require APP_ROOT . '/app/views/partials/historial.php'; ?>
</div>
