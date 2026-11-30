<?php
/** Historial de cambios del registro (desde la bitácora). Requiere $historial. */
$etiquetasCampo = [
    'nombre' => 'Nombre', 'tipo' => 'Tipo', 'precio_unitario' => 'Precio unitario', 'estado' => 'Estado',
    'descripcion' => 'Descripción', 'categoria_id' => 'Categoría', 'costo' => 'Costo', 'precio' => 'Precio',
    'stock_minimo' => 'Stock mínimo', 'stock_inicial' => 'Stock inicial', 'codigo' => 'Código',
    'rol_id' => 'Rol', 'correo' => 'Correo', 'usuario' => 'Usuario',
];
$monetarios = ['precio_unitario', 'costo', 'precio'];
?>
<aside class="tarjeta historial">
  <header class="tarjeta-cab"><h2>Historial de cambios</h2></header>
  <ol class="linea-tiempo">
    <?php foreach ($historial as $h): $det = $h['detalle'] ? json_decode($h['detalle'], true) : []; ?>
      <li class="lt-<?= e(accion_tono($h['accion'])) ?>">
        <span class="lt-punto"></span>
        <div>
          <strong><?= e(accion_etiqueta($h['accion'])) ?></strong>
          <small><?= e($h['usuario_nombre'] ?: 'Sistema') ?> · <?= e(fecha_corta($h['creado_en'])) ?></small>
          <?php if (is_array($det) && $h['accion'] !== 'crear'): ?>
            <ul class="cambios">
              <?php foreach ($det as $campo => $c): if (!is_array($c) || !array_key_exists('antes', $c)) { continue; }
                  $fmt = function ($v) use ($campo, $monetarios) {
                      if ($campo === 'estado') { return (int) $v ? 'Activo' : 'Inactivo'; }
                      if (in_array($campo, $monetarios, true)) { return money($v); }
                      return $v === null || $v === '' ? '—' : (string) $v;
                  }; ?>
                <li><b><?= e(isset($etiquetasCampo[$campo]) ? $etiquetasCampo[$campo] : $campo) ?>:</b>
                  <del><?= e(mb_strimwidth($fmt($c['antes']), 0, 60, '…')) ?></del> → <ins><?= e(mb_strimwidth($fmt($c['despues']), 0, 60, '…')) ?></ins></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </li>
    <?php endforeach; ?>
    <?php if (!$historial): ?><li class="vacio">Registro cargado inicialmente; sin cambios desde entonces.</li><?php endif; ?>
  </ol>
</aside>
