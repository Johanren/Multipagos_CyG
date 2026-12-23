<?php
$destino = $editando
    ? url('parametrizacion/servicios', ['a' => 'editar', 'id' => $actual['id']])
    : url('parametrizacion/servicios', ['a' => 'nuevo']);
$precio = is_numeric($form['precio_unitario']) ? numero($form['precio_unitario']) : $form['precio_unitario'];
?>
<div class="rejilla-form">
  <form class="tarjeta formulario" method="post" action="<?= e($destino) ?>" novalidate data-envio-unico
        data-confirmar="<?= $editando ? '¿Guardar los cambios de este servicio?' : '¿Crear este servicio en el catálogo?' ?>">
    <?= Csrf::field() ?>
    <header class="tarjeta-cab"><h2><?= $editando ? 'Datos del servicio' : 'Nuevo registro' ?></h2><span class="req-nota">* Obligatorio</span></header>

    <div class="fila-2">
      <label class="campo campo-ro">
        <span>Código</span>
        <input type="text" value="<?= $editando ? e(codigo_servicio($actual['id'])) : 'Automático' ?>" readonly tabindex="-1">
      </label>
      <div class="campo">
        <span>Estado</span>
        <div class="segmentado">
          <label><input type="radio" name="estado" value="1"<?= (int) $form['estado'] === 1 ? ' checked' : '' ?>><span>Activo</span></label>
          <label><input type="radio" name="estado" value="0"<?= (int) $form['estado'] === 0 ? ' checked' : '' ?>><span>Inactivo</span></label>
        </div>
      </div>
    </div>

    <label class="campo<?= err_clase($errores, 'nombre') ?>">
      <span>Nombre del servicio *</span>
      <input type="text" name="nombre" value="<?= e($form['nombre']) ?>" maxlength="100" required data-contador>
      <?= err_msg($errores, 'nombre') ?>
    </label>

    <div class="campo<?= err_clase($errores, 'tipo') ?>">
      <span>Tipo *</span>
      <div class="opciones-tipo<?= count($tipos) > 2 ? ' tres' : '' ?>">
        <?php foreach ($tipos as $t): ?>
          <label class="opcion-tipo opcion-<?= $t === 'Billetera' ? 'azul' : ($t === 'Otro' ? 'oro' : 'rojo') ?>">
            <input type="radio" name="tipo" value="<?= e($t) ?>"<?= $form['tipo'] === $t ? ' checked' : '' ?> data-tipo-servicio>
            <span><?= icon($t === 'Billetera' ? 'wallet' : ($t === 'Otro' ? 'grid' : 'printer')) ?><b><?= e($t) ?></b>
              <small><?= $t === 'Billetera' ? 'Nequi, Daviplata, bancos, recargas… su valor se calcula por tarifa' : ($t === 'Otro' ? 'Un servicio diferente de billetera o papelería; el precio es opcional' : 'Fotocopias, impresiones y escáner con precio fijo') ?></small></span>
          </label>
        <?php endforeach; ?>
      </div>
      <?= err_msg($errores, 'tipo') ?>
    </div>

    <label class="campo<?= err_clase($errores, 'precio_unitario') ?>" data-precio-papeleria>
      <span>Precio unitario (COP) <i class="marca-precio" data-precio-obligatorio<?= $form['tipo'] === 'Otro' ? ' hidden' : '' ?>>*</i><small class="etq-ayuda" data-precio-opcional<?= $form['tipo'] === 'Otro' ? '' : ' hidden' ?>>· opcional</small></span>
      <span class="con-prefijo"><b>$</b><input type="text" name="precio_unitario" value="<?= e($precio) ?>" inputmode="numeric" maxlength="13" data-dinero></span>
      <?= err_msg($errores, 'precio_unitario') ?>
    </label>

    <label class="campo<?= err_clase($errores, 'descripcion') ?>">
      <span>Descripción</span>
      <textarea name="descripcion" rows="3" maxlength="500" data-contador><?= e($form['descripcion']) ?></textarea>
      <?= err_msg($errores, 'descripcion') ?>
    </label>

    <div class="form-botones">
      <button class="btn btn-primario" type="submit"><?= icon('check') ?><?= $editando ? 'Guardar cambios' : 'Crear servicio' ?></button>
      <a class="btn btn-suave" data-cancelar href="<?= e($editando ? url('parametrizacion/servicios', ['a' => 'ver', 'id' => $actual['id']]) : url('parametrizacion/servicios')) ?>">Cancelar</a>
    </div>
  </form>

  <?php if ($editando): ?>
  <?php require APP_ROOT . '/app/views/partials/historial.php'; ?>
  <?php else: ?>
  <aside class="tarjeta nota-lateral">
    <h3>Sobre los servicios</h3>
    <p>Los servicios de <b class="t-azul">Billetera</b> alimentan el registro de transacciones financieras; su valor se calcula con la tarifa por rangos:</p>
    <table class="tabla tabla-mini">
      <tr><td>Menor a $10.000</td><td class="num">$0</td></tr>
      <tr><td>$10.000 – $399.999</td><td class="num">$1.000</td></tr>
      <tr><td>$400.000 – $599.999</td><td class="num">$1.500</td></tr>
      <tr><td>$600.000 – $799.999</td><td class="num">$2.000</td></tr>
      <tr><td>$800.000 – $1.000.000</td><td class="num">$3.000</td></tr>
    </table>
    <p>Los de <b class="t-rojo">Papelería</b> usan el precio unitario definido aquí en cada venta (Servicios › Otros servicios).</p>
    <p>En los de tipo <b>Otro</b> el precio es opcional: el valor unitario se digita en cada registro.</p>
    <p class="suave">El código se asigna automáticamente y no se puede modificar.</p>
  </aside>
  <?php endif; ?>
</div>
