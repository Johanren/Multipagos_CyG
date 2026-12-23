<?php
$accion = isset($accionForm) ? $accionForm : url('clave');
$ambitoClave = isset($ambitoClave) ? $ambitoClave : 'app';
?>
<div class="<?= $forzado ? 'clave-solo' : 'clave-pag' ?>">
  <form method="post" action="<?= e($accion) ?>" class="tarjeta tarjeta-clave" novalidate data-envio-unico data-normal>
    <?php if ($forzado): ?>
      <img class="clave-logo" src="<?= e(asset('img/logo.png')) ?>" alt="" width="72" height="72">
      <span class="sobre">Primer ingreso</span>
      <h2>Defina su contraseña</h2>
      <p class="suave">Por seguridad, la contraseña temporal debe reemplazarse antes de continuar.</p>
    <?php else: ?>
      <h2 class="tarjeta-titulo">Nueva contraseña</h2>
    <?php endif; ?>

    <?php foreach ($avisos as $f): ?>
      <div class="aviso aviso-<?= e($f['tipo']) ?>"><?= icon('alert') ?><span><?= e($f['mensaje']) ?></span></div>
    <?php endforeach; ?>

    <?= Csrf::field() ?>
    <label class="campo<?= isset($errores['actual']) ? ' con-error' : '' ?>">
      <span>Contraseña actual <?= $forzado ? '(temporal)' : '' ?> *</span>
      <span class="con-boton"><input type="password" name="actual" maxlength="128" autocomplete="current-password" required>
        <button type="button" class="ver-clave" data-ver-clave aria-label="Mostrar contraseña" title="Mostrar contraseña"><?= icon('eye') ?></button></span>
      <?php if (isset($errores['actual'])): ?><small class="error-campo"><?= e($errores['actual']) ?></small><?php endif; ?>
    </label>
    <label class="campo<?= isset($errores['nueva']) ? ' con-error' : '' ?>">
      <span>Nueva contraseña *</span>
      <span class="con-boton"><input type="password" name="nueva" maxlength="128" autocomplete="new-password" required data-medidor data-clave-nueva>
        <button type="button" class="ver-clave" data-ver-clave aria-label="Mostrar contraseña" title="Mostrar contraseña"><?= icon('eye') ?></button></span>
      <span class="medidor" data-medidor-barra><i></i></span>
      <?php if (isset($errores['nueva'])): ?><small class="error-campo"><?= e($errores['nueva']) ?></small><?php endif; ?>
    </label>
    <label class="campo<?= isset($errores['confirma']) ? ' con-error' : '' ?>">
      <span>Confirmar nueva contraseña *</span>
      <span class="con-boton"><input type="password" name="confirma" maxlength="128" autocomplete="new-password" required data-clave-confirma>
        <button type="button" class="ver-clave" data-ver-clave aria-label="Mostrar contraseña" title="Mostrar contraseña"><?= icon('eye') ?></button></span>
      <?php if (isset($errores['confirma'])): ?><small class="error-campo"><?= e($errores['confirma']) ?></small><?php endif; ?>
    </label>
    <ul class="reglas" data-reglas-clave data-minimo="<?= (int) $minimo ?>" data-simbolo="<?= $ambitoClave === 'consola' ? 1 : 0 ?>">
      <li data-regla="largo">Mínimo <?= e($minimo) ?> caracteres</li>
      <li data-regla="mezcla">Mayúsculas, minúsculas y números<?= $ambitoClave === 'consola' ? ' y un símbolo' : '' ?></li>
      <li data-regla="igual">Las dos contraseñas nuevas coinciden</li>
      <li>Sin su nombre de usuario ni palabras comunes</li>
    </ul>
    <button class="btn btn-primario btn-bloque" type="submit"><?= icon('check') ?>Guardar contraseña</button>
  </form>
  <?php if ($forzado): ?>
    <form method="post" action="<?= e(isset($accionSalir) ? $accionSalir : url('salir')) ?>" class="salir-alt" data-normal>
      <?= Csrf::field() ?>
      <button type="submit" class="enlace">Salir sin cambiar</button>
    </form>
  <?php endif; ?>
</div>
