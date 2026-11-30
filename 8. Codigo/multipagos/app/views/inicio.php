<section class="bienvenida">
  <div>
    <span class="sobre"><?= e(ucfirst(fecha_larga())) ?></span>
    <h2><?= e($saludo) ?>, <?= e(explode(' ', $u['nombre'])[0]) ?>.</h2>
    <p>
      <?php if ($previo && $previo['fecha']): ?>
        Su acceso anterior fue el <?= e(fecha_corta($previo['fecha'])) ?> desde <?= e($previo['ip']) ?>.
        Si no lo reconoce, cambie su contraseña.
      <?php else: ?>
        Este es su primer ingreso al sistema. ¡Bienvenido!
      <?php endif; ?>
    </p>
  </div>
  <div class="sello-rol"><?= icon('shield') ?><span><?= e($u['rol_nombre']) ?></span></div>
</section>

<section class="kpis" aria-label="Resumen del día">
  <?php if ($dia['servicios']): ?>
  <a class="kpi kpi-azul" href="<?= e(url('servicios/transacciones')) ?>">
    <span class="kpi-etq">Servicios financieros</span>
    <strong><?= money($dia['servicios']['total']) ?></strong>
    <small>Hoy · <?= numero($dia['servicios']['n']) ?> transacciones · <?= money($dia['servicios']['transado']) ?> transado</small>
    <?= icon('wallet', 'kpi-ico') ?>
  </a>
  <a class="kpi kpi-oro" href="<?= e(url('servicios/otros')) ?>">
    <span class="kpi-etq">Otros servicios</span>
    <strong><?= money($dia['otros']['total']) ?></strong>
    <small>Hoy · <?= numero($dia['otros']['n']) ?> registros</small>
    <?= icon('printer', 'kpi-ico') ?>
  </a>
  <?php endif; ?>
  <?php if ($dia['ventas']): ?>
  <a class="kpi kpi-rojo" href="<?= e(url('productos/ventas')) ?>">
    <span class="kpi-etq">Venta de productos</span>
    <strong><?= money($dia['ventas']['total']) ?></strong>
    <small>Hoy · <?= numero($dia['ventas']['n']) ?> ventas · <?= numero($dia['ventas']['unidades']) ?> unidades</small>
    <?= icon('bag', 'kpi-ico') ?>
  </a>
  <?php endif; ?>
  <article class="kpi kpi-tinta">
    <span class="kpi-etq">Productos activos</span>
    <strong><?= numero($prod['activos']) ?></strong>
    <small>Valor a costo <?= money($prod['valor_inventario']) ?></small>
    <?= icon('boxes', 'kpi-ico') ?>
  </article>
</section>

<div class="rejilla-2">
  <section class="tarjeta">
    <header class="tarjeta-cab">
      <h2>Accesos rápidos</h2>
    </header>
    <div class="accesos">
      <?php foreach ($accesos as $a): ?>
        <a<?= !empty($a['modal']) ? ' data-modal="' . e($a['txt']) . '"' : '' ?> class="acceso acceso-<?= e($a['tono']) ?>" href="<?= e($a['url']) ?>">
          <?= icon($a['ico'], 'acceso-ico') ?>
          <span class="acceso-etq"><?= e($a['etq']) ?></span>
          <strong><?= e($a['txt']) ?></strong>
          <?= icon('arrow', 'acceso-flecha') ?>
        </a>
      <?php endforeach; ?>
      <?php if (!$accesos): ?><p class="vacio">Su rol no tiene accesos de registro en este sprint.</p><?php endif; ?>
    </div>
  </section>

  <section class="tarjeta">
    <header class="tarjeta-cab">
      <h2>Alertas activas <span class="insignia-reponer"><?= numero($prod['por_reponer']) ?> por reponer</span></h2>
      <?php if ($alertas && (Acl::puede('inventario') || Acl::puede('parametrizacion'))): ?>
        <a class="enlace" href="<?= e(Acl::puede('inventario') ? url('inventario/existencias', ['reponer' => 1]) : url('parametrizacion/productos', ['reponer' => 1])) ?>">Ver todas</a>
      <?php endif; ?>
    </header>
    <ul class="alertas">
      <?php foreach ($alertas as $a): list($tono, $txt) = estado_stock($a['stock_actual'], $a['stock_minimo']); ?>
        <li class="alerta alerta-<?= e($tono) ?>">
          <?= icon('alert') ?>
          <span><strong><?= e($a['nombre']) ?></strong> <em><?= e($a['sku']) ?></em></span>
          <b>stock <?= numero($a['stock_actual']) ?> / mín. <?= numero($a['stock_minimo']) ?></b>
        </li>
      <?php endforeach; ?>
      <?php if (!$alertas): ?>
        <li class="alerta alerta-verde"><?= icon('check') ?><span>Todo el inventario está sobre el mínimo.</span></li>
      <?php endif; ?>
    </ul>
  </section>
</div>

<div class="rejilla-2">
  <section class="tarjeta">
    <header class="tarjeta-cab"><h2>Inventario por categoría</h2></header>
    <?php $maxValor = 1; foreach ($porCategoria as $c) { $maxValor = max($maxValor, (int) $c['valor']); } ?>
    <ul class="barras">
      <?php foreach ($porCategoria as $c): $pct = (int) round(((int) $c['valor'] / $maxValor) * 100); ?>
        <li>
          <span class="barras-nom"><b><?= e($c['codigo']) ?></b><?= e($c['nombre']) ?></span>
          <span class="barras-pista"><i class="ancho-<?= (int) (round($pct / 5) * 5) ?>"></i></span>
          <span class="barras-val"><?= money($c['valor']) ?><small><?= numero($c['productos']) ?> prod.</small></span>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <section class="tarjeta">
    <header class="tarjeta-cab">
      <h2><?= $verBitacora ? 'Actividad reciente' : 'Mi actividad reciente' ?></h2>
      <?php if ($verBitacora): ?><a class="enlace" href="<?= e(url('seguridad/bitacora')) ?>">Bitácora</a><?php endif; ?>
    </header>
    <ol class="linea-tiempo">
      <?php foreach ($actividad as $a): ?>
        <li class="lt-<?= e(accion_tono($a['accion'])) ?>">
          <span class="lt-punto"></span>
          <div>
            <strong><?= e(accion_etiqueta($a['accion'])) ?></strong>
            <span><?= e($a['descripcion']) ?></span>
            <small><?= e($a['usuario_nombre'] ?: 'Sistema') ?> · <?= e(hace($a['creado_en'])) ?></small>
          </div>
        </li>
      <?php endforeach; ?>
      <?php if (!$actividad): ?><li class="vacio">Sin actividad registrada.</li><?php endif; ?>
    </ol>
  </section>
</div>
