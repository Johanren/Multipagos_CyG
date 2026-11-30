<div class="rejilla-form">
  <section class="tarjeta ficha">
    <header class="ficha-cab">
      <div class="ficha-ico ficha-<?= $s['tipo'] === 'Billetera' ? 'azul' : 'rojo' ?>"><?= icon($s['tipo'] === 'Billetera' ? 'wallet' : 'printer') ?></div>
      <div>
        <span class="codigo"><?= e(codigo_servicio($s['id'])) ?></span>
        <h2><?= e($s['nombre']) ?></h2>
      </div>
      <span class="estado estado-<?= (int) $s['estado'] ? 'on' : 'off' ?>"><?= (int) $s['estado'] ? 'Activo' : 'Inactivo' ?></span>
    </header>
    <dl class="datos">
      <div><dt>Tipo</dt><dd><span class="chip chip-<?= $s['tipo'] === 'Billetera' ? 'azul' : 'rojo' ?>"><?= e($s['tipo']) ?></span></dd></div>
      <div><dt>Precio unitario</dt><dd><?= $s['tipo'] === 'Billetera' ? 'Calculado por tarifa' : money($s['precio_unitario']) ?></dd></div>
      <div><dt>Creado</dt><dd><?= e(fecha_corta($s['creado_en'])) ?></dd></div>
      <div><dt>Última actualización</dt><dd><?= e(fecha_corta($s['actualizado_en'])) ?></dd></div>
      <div class="datos-ancho"><dt>Descripción</dt><dd><?= $s['descripcion'] !== '' ? nl2br(e($s['descripcion'])) : '<span class="suave">Sin descripción</span>' ?></dd></div>
    </dl>
    <div class="form-botones">
      <a class="btn btn-suave" data-cancelar href="<?= e(url('parametrizacion/servicios')) ?>"><?= icon('back') ?>Volver al listado</a>
      <?php if (Acl::puede('parametrizacion', 'editar')): ?>
        <a data-modal="Editar servicio" class="btn btn-tinta" href="<?= e(url('parametrizacion/servicios', ['a' => 'editar', 'id' => $s['id']])) ?>"><?= icon('edit') ?>Editar</a>
        <form method="post" action="<?= e(url('parametrizacion/servicios', ['a' => 'estado'])) ?>" data-envio-unico
              data-confirmar="<?= (int) $s['estado'] ? '¿Desactivar este servicio? No estará disponible para nuevos registros.' : '¿Activar este servicio?' ?>">
          <?= Csrf::field() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
          <button class="btn <?= (int) $s['estado'] ? 'btn-peligro' : 'btn-exito' ?>" type="submit"><?= icon('power') ?><?= (int) $s['estado'] ? 'Desactivar' : 'Activar' ?></button>
        </form>
      <?php endif; ?>
    </div>
  </section>
  <?php require APP_ROOT . '/app/views/partials/historial.php'; ?>
</div>
