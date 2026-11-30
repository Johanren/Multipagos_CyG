<?php $seccion = 'ambientes'; ?>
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
    <nav class="c-pestanas" aria-label="Secciones de la consola">
      <a href="<?= e(consola_url()) ?>"><?= icon('grid') ?>Módulos</a>
      <a href="<?= e(consola_url('ambientes')) ?>" aria-current="page"><?= icon('sliders') ?>Ambientes y base de datos</a>
      <span class="c-amb c-amb-<?= e($activo) ?>">Ambiente: <b><?= e($ambientes[$activo]['corto']) ?></b></span>
    </nav>
    <?php foreach ($avisos as $f): ?><div class="c-aviso c-aviso-<?= e($f['tipo']) ?>" data-flash><?= e($f['mensaje']) ?></div><?php endforeach; ?>

    <section class="c-resumen">
      <div>
        <h1>Ambientes y base de datos</h1>
        <p>Los tres ambientes viven en la <b>misma base de datos</b> (<?= e(config('db.nombre')) ?>), con la <b>misma estructura</b> y <b>datos distintos</b>: cada uno usa su propio prefijo de tablas. El ambiente lo define la dirección:
          <b>producción</b> es la dirección normal y <b>QA</b>, <b>UAT</b> y <b>DEV</b> llevan <b>/qa</b>, <b>/uat</b> o <b>/dev</b>. Cada dirección tiene sus propias sesiones.</p>
        <p class="c-suave">Scripts de estructura disponibles: <?= count($scripts) ?> (carpeta bd/ del código).
          <?php if (!$scripts): ?><b>No se encontraron: verifique que la carpeta bd/ se subió con el código.</b><?php endif; ?></p>
      </div>
    </section>

    <section class="c-ambientes">
      <?php foreach ($ambientes as $k => $a): $e = $estados[$k]; $esActivo = $k === $activo;
          $alDia = $e['instalada'] && !$e['pendientes']; ?>
        <article class="c-ambiente<?= $esActivo ? ' c-ambiente-activo' : '' ?>">
          <header>
            <h2><?= e($a['etiqueta']) ?> <small>(<?= e($a['corto']) ?>)</small></h2>
            <?php if ($esActivo): ?><span class="c-chip c-chip-ok">Esta dirección</span>
            <?php elseif (!$e['accesible']): ?><span class="c-chip c-chip-no">Sin base</span>
            <?php elseif (!$e['instalada']): ?><span class="c-chip c-chip-pend">Sin instalar</span>
            <?php else: ?><span class="c-chip">Disponible</span><?php endif; ?>
          </header>
          <p class="c-nota"><?= e($a['descripcion']) ?></p>
          <code><?= e($a['db']) ?> · <?= $a['prefijo'] === '' ? 'tablas sin prefijo' : 'tablas ' . e($a['prefijo']) . '*' ?></code>

          <?php if ($e['error']): ?>
            <p class="c-nota"><b><?= e($e['error']) ?></b>
              <?php if (!$e['accesible']): ?> Revise la conexión en config.local.php.<?php endif; ?></p>
          <?php endif; ?>

          <?php if ($e['instalada']): ?>
            <dl>
              <dt>Usuarios de la operación</dt><dd><?= numero($e['usuarios']) ?></dd>
              <dt>Cuentas de consola</dt><dd><?= numero($e['consola']) ?></dd>
              <?php foreach ($e['conteos'] as $etq => $n): ?><dt><?= e($etq) ?></dt><dd><?= numero($n) ?></dd><?php endforeach; ?>
              <dt>Estructura</dt><dd><?= $alDia ? 'Al día' : 'Faltan ' . count($e['pendientes']) . ' tablas' ?></dd>
            </dl>
          <?php endif; ?>

          <form method="post" action="<?= e(consola_url('ambiente')) ?>" data-envio-unico
                data-confirmar="<?= $e['instalada']
                    ? '¿Actualizar la base de ' . e($a['etiqueta']) . '? Se aplican los cambios de estructura y de datos base de los scripts. No se borran registros.'
                    : '¿Instalar ' . e($a['etiqueta']) . '? Se crea la estructura completa' . ($k === 'prod' ? ' vacía, solo con su usuario administrador y las cuentas de la consola (mismas contraseñas).' : ' y se copian las cuentas del ambiente activo.') ?>">
            <?= Csrf::field() ?><input type="hidden" name="op" value="instalar"><input type="hidden" name="ambiente" value="<?= e($k) ?>">
            <button class="c-btn <?= $e['instalada'] ? 'c-btn-fantasma' : 'c-btn-oro' ?>" type="submit"><?= icon('refresh') ?><?= $e['instalada'] ? 'Actualizar base de datos' : 'Instalar ambiente' ?></button>
          </form>

          <p class="c-nota">Dirección: <a class="c-enlace" href="<?= e(Ambientes::url($k)) ?>/" target="_blank" rel="noopener"><?= e(Ambientes::url($k)) ?>/</a>
            · <a class="c-enlace" href="<?= e(Ambientes::url($k)) ?>/consola/" target="_blank" rel="noopener">consola</a></p>

          <?php if ($e['instalada']): ?>
          <details>
            <summary>Restablecer (borrar todo menos usuarios)</summary>
            <form method="post" action="<?= e(consola_url('ambiente')) ?>" data-envio-unico
                  data-confirmar="¿RESTABLECER <?= e($a['etiqueta']) ?>? Se borran TODOS los registros (ventas, transacciones, inventario, arqueos, gastos, bitácora…) y se recargan los catálogos iniciales. Solo se conservan los usuarios. Antes se guarda un respaldo.">
              <?= Csrf::field() ?><input type="hidden" name="op" value="restablecer"><input type="hidden" name="ambiente" value="<?= e($k) ?>">
              <p class="c-nota">Se guarda un respaldo en storage/respaldos/ antes de borrar.</p>
              <label>Escriba <b><?= e($a['corto']) ?></b> para confirmar
                <input type="text" name="confirmar_codigo" autocomplete="off" maxlength="10" required></label>
              <label>Contraseña de la consola
                <input type="password" name="clave" autocomplete="current-password" required></label>
              <button class="c-btn c-btn-peligro" type="submit"><?= icon('alert') ?>Restablecer <?= e($a['corto']) ?></button>
            </form>
          </details>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </section>
  </main>
</div>

<div class="modal" id="modal-confirmar" role="dialog" aria-modal="true" aria-labelledby="modal-titulo" hidden>
  <div class="modal-caja">
    <div class="modal-icono"><?= icon('alert') ?></div>
    <h2 id="modal-titulo">Confirmar operación</h2>
    <p data-modal-texto>¿Desea continuar?</p>
    <div class="modal-botones">
      <button type="button" class="c-btn c-btn-fantasma" data-modal-cancelar>Cancelar</button>
      <button type="button" class="c-btn c-btn-oro" data-modal-aceptar>Sí, confirmar</button>
    </div>
  </div>
</div>
