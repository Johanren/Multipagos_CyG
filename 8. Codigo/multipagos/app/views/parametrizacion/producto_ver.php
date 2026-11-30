<?php
list($tono, $txt) = estado_stock($p['stock_actual'], $p['stock_minimo']);
$margen = (int) $p['precio'] - (int) $p['costo'];
$pct = (int) $p['precio'] > 0 ? round($margen * 100 / (int) $p['precio']) : 0;
// Traduce ids de categoría en el historial
foreach ($historial as &$h) {
    if ($h['detalle']) {
        $d = json_decode($h['detalle'], true);
        if (isset($d['categoria_id']['antes'])) {
            foreach (['antes', 'despues'] as $k) {
                $cid = (int) $d['categoria_id'][$k];
                $d['categoria_id'][$k] = isset($nombresCat[$cid]) ? $nombresCat[$cid] : $cid;
            }
            $h['detalle'] = json_encode($d, JSON_UNESCAPED_UNICODE);
        }
    }
}
unset($h);
?>
<div class="rejilla-form">
  <section class="tarjeta ficha">
    <header class="ficha-cab">
      <div class="ficha-ico ficha-rojo"><?= icon('bag') ?></div>
      <div><span class="codigo"><?= e($p['sku']) ?></span> <span class="suave">#<?= (int) $p['id'] ?></span><h2><?= e($p['nombre']) ?></h2></div>
      <span class="estado estado-<?= (int) $p['estado'] ? 'on' : 'off' ?>"><?= (int) $p['estado'] ? 'Activo' : 'Inactivo' ?></span>
    </header>

    <div class="stock-visor stock-<?= e($tono) ?>">
      <div><span>Stock actual</span><strong><?= numero($p['stock_actual']) ?></strong></div>
      <div><span>Mínimo</span><strong><?= numero($p['stock_minimo']) ?></strong></div>
      <div><span>Situación</span><strong class="chip chip-<?= e($tono) ?>"><?= e($txt) ?></strong></div>
    </div>

    <dl class="datos">
      <div><dt>Categoría</dt><dd><?= e($p['categoria']) ?><?= (int) $p['categoria_estado'] ? '' : ' <span class="chip chip-ambar">inactiva</span>' ?></dd></div>
      <div><dt>Costo unitario</dt><dd><?= money($p['costo']) ?></dd></div>
      <div><dt>Precio de venta</dt><dd><?= money($p['precio']) ?></dd></div>
      <div><dt>Margen bruto</dt><dd class="<?= $margen < 0 ? 't-rojo' : 't-verde' ?>"><?= money($margen) ?> (<?= (int) $pct ?> %)</dd></div>
      <div><dt>Stock inicial</dt><dd><?= numero($p['stock_inicial']) ?></dd></div>
      <div><dt>Valor en inventario</dt><dd><?= money((int) $p['stock_actual'] * (int) $p['costo']) ?></dd></div>
      <div><dt>Creado</dt><dd><?= e(fecha_corta($p['creado_en'])) ?></dd></div>
      <div><dt>Actualizado</dt><dd><?= e(fecha_corta($p['actualizado_en'])) ?></dd></div>
      <div class="datos-ancho"><dt>Descripción</dt><dd><?= $p['descripcion'] !== '' ? nl2br(e($p['descripcion'])) : '<span class="suave">Sin descripción</span>' ?></dd></div>
    </dl>

    <div class="form-botones">
      <a class="btn btn-suave" data-cancelar href="<?= e(url('parametrizacion/productos')) ?>"><?= icon('back') ?>Volver al catálogo</a>
      <?php if (Acl::puede('inventario', 'ver')): ?>
        <a class="btn btn-suave" href="<?= e(url('inventario/movimientos', ['producto' => $p['id']])) ?>"><?= icon('list') ?>Kárdex</a>
      <?php endif; ?>
      <?php if (Acl::puede('parametrizacion', 'editar')): ?>
        <a data-modal="Editar producto" class="btn btn-tinta" href="<?= e(url('parametrizacion/productos', ['a' => 'editar', 'id' => $p['id']])) ?>"><?= icon('edit') ?>Editar</a>
        <form method="post" action="<?= e(url('parametrizacion/productos', ['a' => 'estado'])) ?>" data-envio-unico
              data-confirmar="<?= (int) $p['estado'] ? '¿Desactivar este producto? No estará disponible para nuevas ventas ni entradas.' : '¿Activar este producto?' ?>">
          <?= Csrf::field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
          <button class="btn <?= (int) $p['estado'] ? 'btn-peligro' : 'btn-exito' ?>" type="submit"><?= icon('power') ?><?= (int) $p['estado'] ? 'Desactivar' : 'Activar' ?></button>
        </form>
      <?php endif; ?>
    </div>
  </section>
  <?php require APP_ROOT . '/app/views/partials/historial.php'; ?>
</div>
