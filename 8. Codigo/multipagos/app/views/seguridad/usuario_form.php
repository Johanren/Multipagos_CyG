<?php
$destino = $editando ? url('seguridad/usuarios', ['a' => 'editar', 'id' => $actual['id']]) : url('seguridad/usuarios', ['a' => 'nuevo']);
$soyYo = $editando && (int) $actual['id'] === (int) $yo['id'];
?>
<div class="rejilla-form">
  <form class="tarjeta formulario" method="post" action="<?= e($destino) ?>" novalidate data-envio-unico
        data-confirmar="<?= $editando ? '¿Guardar los cambios de este usuario?' : '¿Crear este usuario? Se generará una contraseña temporal.' ?>">
    <?= Csrf::field() ?>
    <header class="tarjeta-cab"><h2><?= $editando ? 'Datos del usuario' : 'Nuevo usuario' ?></h2><span class="req-nota">* Obligatorio</span></header>
    <div class="fila-2">
      <label class="campo<?= $editando ? ' campo-ro' : '' ?><?= err_clase($errores, 'usuario') ?>"><span>Usuario <?= $editando ? '' : '*' ?></span>
        <input type="text" name="usuario" value="<?= e($form['usuario']) ?>" maxlength="40" <?= $editando ? 'readonly tabindex="-1"' : 'required data-minus' ?> autocomplete="off" autocapitalize="none" spellcheck="false" placeholder="ej. maria.lopez">
        <?= err_msg($errores, 'usuario') ?>
        <?php if (!$editando): ?><small class="ayuda">Minúsculas, números, punto o guion. No se puede cambiar después.</small><?php endif; ?></label>
      <div class="campo<?= err_clase($errores, 'estado') ?>"><span>Estado</span>
        <div class="segmentado">
          <label><input type="radio" name="estado" value="1"<?= (int) $form['estado'] === 1 ? ' checked' : '' ?>><span>Activo</span></label>
          <label><input type="radio" name="estado" value="0"<?= (int) $form['estado'] === 0 ? ' checked' : '' ?><?= $soyYo ? ' disabled' : '' ?>><span>Inactivo</span></label>
        </div>
        <?= err_msg($errores, 'estado') ?></div>
    </div>
    <label class="campo<?= err_clase($errores, 'nombre') ?>"><span>Nombre completo *</span>
      <input type="text" name="nombre" value="<?= e($form['nombre']) ?>" maxlength="100" required autocomplete="off">
      <?= err_msg($errores, 'nombre') ?></label>
    <label class="campo<?= err_clase($errores, 'correo') ?>"><span>Correo electrónico</span>
      <input type="email" name="correo" value="<?= e($form['correo']) ?>" maxlength="120" autocomplete="off">
      <?= err_msg($errores, 'correo') ?></label>

    <div class="campo<?= err_clase($errores, 'rol_id') ?>"><span>Rol *</span>
      <div class="opciones-rol">
        <?php foreach ($roles as $r): ?>
          <label class="opcion-rol">
            <input type="radio" name="rol_id" value="<?= (int) $r['id'] ?>"<?= (int) $form['rol_id'] === (int) $r['id'] ? ' checked' : '' ?><?= $soyYo && (int) $form['rol_id'] !== (int) $r['id'] ? ' disabled' : '' ?>>
            <span><b><?= e($r['nombre']) ?></b><small><?= e($r['descripcion']) ?></small></span>
          </label>
        <?php endforeach; ?>
      </div>
      <?= err_msg($errores, 'rol_id') ?></div>

    <div class="form-botones">
      <button class="btn btn-primario" type="submit"><?= icon('check') ?><?= $editando ? 'Guardar cambios' : 'Crear usuario' ?></button>
      <a class="btn btn-suave" data-cancelar href="<?= e($editando ? url('seguridad/usuarios', ['a' => 'ver', 'id' => $actual['id']]) : url('seguridad/usuarios')) ?>">Cancelar</a>
    </div>
  </form>
  <aside class="tarjeta nota-lateral">
    <h3>Buenas prácticas</h3>
    <ul class="lista-reglas">
      <li>Cada persona debe tener su propio usuario: la bitácora registra quién hace cada operación.</li>
      <li>Al crear el usuario se genera una contraseña temporal que se muestra <b>una sola vez</b>.</li>
      <li>El usuario debe cambiarla en su primer ingreso.</li>
      <li>Si alguien deja de trabajar en el local, desactive su usuario (no se borra, para conservar la trazabilidad).</li>
    </ul>
  </aside>
</div>
