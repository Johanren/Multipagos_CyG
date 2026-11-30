<?php
$encendidos = 0;
$disponibles = 0;
foreach ($modulos as $m) {
    if ((int) $m['construido']) { $disponibles++; }
    if ((int) $m['construido'] && (int) $m['habilitado']) { $encendidos++; }
}
?>
<div class="c-app">
  <header class="c-top">
    <div class="c-top-izq"><span class="c-yo"><?= icon('shield') ?><?= e($yo['nombre']) ?></span></div>
    <div class="c-sello c-sello-sm">
      <img src="<?= e(asset('img/logo.png')) ?>" alt="Multipagos C&amp;G" width="58" height="58">
      <div><span>Multipagos C&amp;G</span><strong>Consola del propietario</strong></div>
    </div>
    <div class="c-top-der">
      <a class="c-btn c-btn-fantasma" href="<?= e(consola_url('clave')) ?>"><?= icon('key') ?><span>Contraseña</span></a>
      <form method="post" action="<?= e(consola_url('salir')) ?>" data-normal><?= Csrf::field() ?>
        <button class="c-btn c-btn-fantasma" type="submit"><?= icon('logout') ?><span>Salir</span></button></form>
    </div>
  </header>

  <main class="c-main" data-contenido>
<?php $seccion = 'modulos'; ?>
    <nav class="c-pestanas" aria-label="Secciones de la consola">
      <a href="<?= e(consola_url()) ?>"<?= $seccion === 'modulos' ? ' aria-current="page"' : '' ?>><?= icon('grid') ?>Módulos</a>
      <a href="<?= e(consola_url('ambientes')) ?>"<?= $seccion === 'ambientes' ? ' aria-current="page"' : '' ?>><?= icon('sliders') ?>Ambientes y base de datos</a>
      <span class="c-amb c-amb-<?= e(Ambientes::activo()) ?>">Ambiente: <b><?= e(Ambientes::lista()[Ambientes::activo()]['corto']) ?></b></span>
    </nav>
    <?php foreach ($avisos as $f): ?><div class="c-aviso c-aviso-<?= e($f['tipo']) ?>" data-flash><?= e($f['mensaje']) ?></div><?php endforeach; ?>

    <section class="c-resumen">
      <div>
        <h1>Módulos del sistema</h1>
        <p>Encienda o apague cada módulo. Un módulo apagado desaparece del menú y queda bloqueado para todos los usuarios de la operación, incluido el administrador.</p>
        <?php if ($previo && $previo['fecha']): ?><p class="c-suave">Acceso anterior: <?= e(fecha_corta($previo['fecha'])) ?> desde <?= e($previo['ip']) ?>.</p><?php endif; ?>
      </div>
      <div class="c-cifras">
        <div><strong><?= (int) $encendidos ?>/<?= (int) $disponibles ?></strong><span>módulos encendidos</span></div>
        <div><strong><?= numero($usuariosApp['activos']) ?></strong><span>usuarios activos en la operación</span></div>
      </div>
    </section>

    <section class="c-modulos">
      <?php foreach ($modulos as $codigo => $m):
          $construido = (int) $m['construido'] === 1;
          $on = (int) $m['habilitado'] === 1;
          $fijo = (int) $m['fijo'] === 1;
          $clase = !$construido ? 'pendiente' : ($on ? 'on' : 'off'); ?>
        <article class="c-modulo c-modulo-<?= e($clase) ?>">
          <div class="c-modulo-ico"><?= icon($m['icono']) ?></div>
          <div class="c-modulo-txt">
            <h2><?= e($m['nombre']) ?></h2>
            <p><?= e($m['descripcion']) ?></p>
            <small>
              <?php if (!$construido): ?>En construcción · llega en el Sprint <?= (int) $m['sprint'] ?>
              <?php elseif ($m['actualizado_en']): ?>Último cambio: <?= e(fecha_corta($m['actualizado_en'])) ?> · <?= e($m['actualizado_por']) ?>
              <?php else: ?>Entregado en el Sprint <?= (int) $m['sprint'] ?><?php endif; ?>
            </small>
          </div>
          <div class="c-modulo-ctrl">
            <span class="c-estado"><?= !$construido ? 'Pendiente' : ($on ? 'Encendido' : 'Apagado') ?></span>
            <form method="post" action="<?= e(consola_url('alternar')) ?>" data-envio-unico
                  data-confirmar="<?= $on ? '¿Apagar el módulo «' . e($m['nombre']) . '»? Los usuarios dejarán de verlo de inmediato.' : '¿Encender el módulo «' . e($m['nombre']) . '»?' ?>">
              <?= Csrf::field() ?><input type="hidden" name="modulo" value="<?= e($codigo) ?>">
              <button type="submit" class="c-switch<?= $on ? ' c-switch-on' : '' ?>" role="switch" aria-checked="<?= $on ? 'true' : 'false' ?>"
                      aria-label="<?= ($on ? 'Apagar ' : 'Encender ') . e($m['nombre']) ?>"<?= $fijo ? ' disabled title="Módulo esencial: siempre encendido"' : '' ?>><span></span></button>
            </form>
            <?php if ($fijo): ?><small class="c-fijo"><?= icon('lock', 'ico ico-xs') ?>Esencial</small><?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </section>

    <section class="c-historial">
      <h2>Historial de la consola</h2>
      <ol>
        <?php foreach ($historial as $h): ?>
          <li class="c-h-<?= e(accion_tono($h['accion'])) ?>">
            <span class="c-h-fecha"><?= e(fecha_corta($h['creado_en'])) ?></span>
            <strong><?= e(accion_etiqueta($h['accion'])) ?></strong>
            <span><?= e($h['descripcion']) ?></span>
            <span class="c-suave"><?= e($h['usuario_nombre'] ?: 'Anónimo') ?> · <?= e($h['ip']) ?></span>
          </li>
        <?php endforeach; ?>
        <?php if (!$historial): ?><li>Sin registros.</li><?php endif; ?>
      </ol>
    </section>
  </main>
</div>

<div class="modal" id="modal-confirmar" role="dialog" aria-modal="true" aria-labelledby="modal-titulo" hidden>
  <div class="modal-caja">
    <div class="modal-icono"><?= icon('power') ?></div>
    <h2 id="modal-titulo">Confirmar cambio</h2>
    <p data-modal-texto>¿Desea continuar?</p>
    <div class="modal-botones">
      <button type="button" class="c-btn c-btn-fantasma" data-modal-cancelar>Cancelar</button>
      <button type="button" class="c-btn c-btn-oro" data-modal-aceptar>Sí, confirmar</button>
    </div>
  </div>
</div>
