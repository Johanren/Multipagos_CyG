<?php
$bloq = $obj['bloqueado_hasta'] && strtotime($obj['bloqueado_hasta']) > time();
$soyYo = (int) $obj['id'] === (int) $yo['id'];
?>
<?php if ($temporal): ?>
  <section class="clave-temporal" role="alert">
    <div><?= icon('key') ?></div>
    <div>
      <h3>Contraseña temporal de <?= e($obj['usuario']) ?></h3>
      <p>Cópiela y entréguela personalmente. <b>No se volverá a mostrar.</b> El usuario deberá cambiarla en su primer ingreso.</p>
      <div class="clave-caja"><code data-copiar-origen><?= e($temporal) ?></code>
        <button type="button" class="btn btn-tinta btn-sm" data-copiar><?= icon('copy') ?>Copiar</button></div>
    </div>
  </section>
<?php endif; ?>

<div class="rejilla-form">
  <section class="tarjeta ficha">
    <header class="ficha-cab">
      <span class="avatar avatar-lg"><?= e(iniciales($obj['nombre'])) ?></span>
      <div><span class="codigo"><?= e($obj['usuario']) ?></span><h2><?= e($obj['nombre']) ?></h2></div>
      <?php if (!(int) $obj['estado']): ?><span class="estado estado-off">Inactivo</span>
      <?php elseif ($bloq): ?><span class="chip chip-rojo">Bloqueado</span>
      <?php else: ?><span class="estado estado-on">Activo</span><?php endif; ?>
    </header>
    <dl class="datos">
      <div><dt>Rol</dt><dd><?= e($obj['rol_nombre']) ?></dd></div>
      <div><dt>Correo</dt><dd><?= $obj['correo'] ? e($obj['correo']) : '<span class="suave">—</span>' ?></dd></div>
      <div><dt>Último acceso</dt><dd><?= $obj['ultimo_acceso'] ? e(fecha_corta($obj['ultimo_acceso'])) . ' · ' . e($obj['ultimo_ip']) : 'Nunca' ?></dd></div>
      <div><dt>Contraseña</dt><dd><?= (int) $obj['debe_cambiar_clave'] ? '<span class="chip chip-ambar">Temporal, pendiente de cambio</span>' : 'Cambiada el ' . e(fecha_corta($obj['clave_cambiada_en'])) ?></dd></div>
      <div><dt>Creado</dt><dd><?= e(fecha_corta($obj['creado_en'])) ?></dd></div>
      <?php if ($bloq): ?><div><dt>Bloqueado hasta</dt><dd class="t-rojo"><?= e(fecha_corta($obj['bloqueado_hasta'])) ?></dd></div><?php endif; ?>
    </dl>
    <div class="form-botones">
      <a class="btn btn-suave" data-cancelar href="<?= e(url('seguridad/usuarios')) ?>"><?= icon('back') ?>Volver</a>
      <?php if ($puedeEditar): ?>
        <a data-modal="Editar usuario" class="btn btn-tinta" href="<?= e(url('seguridad/usuarios', ['a' => 'editar', 'id' => $obj['id']])) ?>"><?= icon('edit') ?>Editar</a>
        <?php if (!$soyYo): ?>
          <form method="post" action="<?= e(url('seguridad/usuarios', ['a' => 'restablecer'])) ?>" data-envio-unico
                data-confirmar="¿Generar una nueva contraseña temporal para <?= e($obj['usuario']) ?>? La actual dejará de funcionar.">
            <?= Csrf::field() ?><input type="hidden" name="id" value="<?= (int) $obj['id'] ?>">
            <button class="btn btn-suave" type="submit"><?= icon('key') ?>Restablecer contraseña</button>
          </form>
          <?php if ($bloq): ?>
            <form method="post" action="<?= e(url('seguridad/usuarios', ['a' => 'desbloquear'])) ?>" data-envio-unico data-confirmar="¿Desbloquear esta cuenta?">
              <?= Csrf::field() ?><input type="hidden" name="id" value="<?= (int) $obj['id'] ?>">
              <button class="btn btn-exito" type="submit"><?= icon('unlock') ?>Desbloquear</button>
            </form>
          <?php endif; ?>
          <form method="post" action="<?= e(url('seguridad/usuarios', ['a' => 'estado'])) ?>" data-envio-unico
                data-confirmar="<?= (int) $obj['estado'] ? '¿Desactivar este usuario? No podrá ingresar al sistema.' : '¿Activar este usuario?' ?>">
            <?= Csrf::field() ?><input type="hidden" name="id" value="<?= (int) $obj['id'] ?>">
            <button class="btn <?= (int) $obj['estado'] ? 'btn-peligro' : 'btn-exito' ?>" type="submit"><?= icon('power') ?><?= (int) $obj['estado'] ? 'Desactivar' : 'Activar' ?></button>
          </form>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </section>

  <aside class="tarjeta historial">
    <header class="tarjeta-cab"><h2>Actividad del usuario</h2></header>
    <ol class="linea-tiempo">
      <?php foreach ($actividad as $a): ?>
        <li class="lt-<?= e(accion_tono($a['accion'])) ?>"><span class="lt-punto"></span>
          <div><strong><?= e(accion_etiqueta($a['accion'])) ?></strong><span><?= e($a['descripcion']) ?></span>
            <small><?= e(fecha_corta($a['creado_en'])) ?> · <?= e($a['ip']) ?></small></div></li>
      <?php endforeach; ?>
      <?php if (!$actividad): ?><li class="vacio">Sin actividad registrada.</li><?php endif; ?>
    </ol>
  </aside>
</div>
