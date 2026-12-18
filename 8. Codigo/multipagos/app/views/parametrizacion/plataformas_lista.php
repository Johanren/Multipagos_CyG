<?php
$plataformas = $pag['filas'];
?>
<section class="cinta-resumen">
  <div><span>Plataformas</span><strong><?= numero($resumen['total']) ?></strong></div>
  <div><span>Activas</span><strong><?= numero($resumen['activas']) ?></strong></div>
  <?php if ($puedeCrear): ?>
    <a data-modal="Nueva plataforma" class="btn btn-primario" href="<?= e(url('parametrizacion/plataformas', ['a' => 'nuevo'])) ?>"><?= icon('plus') ?>Nueva plataforma</a>
  <?php endif; ?>
</section>

<form class="tarjeta filtros" method="get" action="<?= e(base_url() . '/index.php') ?>" role="search">
  <input type="hidden" name="r" value="parametrizacion/plataformas">
  <label class="campo campo-ancho"><span>Buscar por nombre o palabra clave</span>
    <input type="search" name="q" data-buscar-vivo value="<?= e($filtros['q']) ?>" maxlength="40" placeholder="Puntored, PTM…" autocomplete="off"></label>
  <label class="campo"><span>Estado</span>
    <select name="estado"><option value="">Todos</option>
      <option value="1"<?= $filtros['estado'] === '1' ? ' selected' : '' ?>>Activo</option>
      <option value="0"<?= $filtros['estado'] === '0' ? ' selected' : '' ?>>Inactivo</option>
    </select></label>
  <div class="filtros-btn">
    <button class="btn btn-tinta" type="submit"><?= icon('filter') ?>Filtrar</button>
    <?= Exportar::boton() ?>
    <a class="btn btn-suave" href="<?= e(url('parametrizacion/plataformas')) ?>" title="Quita los filtros y la búsqueda">Limpiar</a>
  </div>
</form>

<section class="tarjeta tarjeta-tabla">
  <header class="tarjeta-cab"><h2>Plataformas del registro de transacciones</h2></header>
  <div class="tabla-scroll">
    <table class="tabla">
      <thead><tr><?= Orden::th('orden', 'Orden') . Orden::th('plataforma', 'Plataforma') . Orden::th('clave', 'Palabra clave')
        ?><th class="num">Tipos que muestra</th><?= Orden::th('usos', 'Transacciones', 'num') . Orden::th('estado', 'Estado') ?><th class="acciones-col">Acciones</th></tr></thead>
      <tbody>
      <?php foreach ($plataformas as $p): ?>
        <tr<?= (int) $p['estado'] ? '' : ' class="fila-off"' ?>>
          <td><span class="codigo"><?= (int) $p['orden'] ?></span></td>
          <td><strong><?= e($p['nombre']) ?></strong></td>
          <td><?= $p['palabra_clave'] !== '' ? '<span class="chip chip-azul">' . e($p['palabra_clave']) . '</span>' : '<span class="chip chip-gris">Sin palabra clave · tipos sin plataforma</span>' ?></td>
          <td class="num"><?= numero($p['n_tipos']) ?> de <?= numero($totalTipos) ?></td>
          <td class="num"><?= numero($p['usos']) ?></td>
          <td><span class="estado estado-<?= (int) $p['estado'] ? 'on' : 'off' ?>"><?= (int) $p['estado'] ? 'Activo' : 'Inactivo' ?></span></td>
          <td class="acciones-col">
            <?php if ($puedeEditar): ?>
              <a class="btn-ico" data-modal="Editar plataforma" href="<?= e(url('parametrizacion/plataformas', ['a' => 'editar', 'id' => $p['id']])) ?>" title="Editar" aria-label="Editar <?= e($p['nombre']) ?>"><?= icon('edit') ?></a>
              <button form="acciones-plataformas" formaction="<?= e(url('parametrizacion/plataformas', ['a' => 'estado'])) ?>" name="id" value="<?= (int) $p['id'] ?>" class="btn-ico" type="submit"
                      data-confirmar="<?= (int) $p['estado'] ? '¿Desactivar «' . e($p['nombre']) . '»? Dejará de aparecer en el registro de transacciones.' : '¿Activar «' . e($p['nombre']) . '»? Aparecerá en el registro de transacciones.' ?>" title="<?= (int) $p['estado'] ? 'Desactivar' : 'Activar' ?>" aria-label="<?= (int) $p['estado'] ? 'Desactivar' : 'Activar' ?> <?= e($p['nombre']) ?>"><?= icon('power') ?></button>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$plataformas): ?><tr><td colspan="7" class="vacio"><?= $f ? 'No hay plataformas que coincidan con los filtros.' : 'Aún no hay plataformas.' ?></td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <form id="acciones-plataformas" method="post" action="<?= e(url('parametrizacion/plataformas')) ?>" data-envio-unico hidden><?= Csrf::field() ?></form>
  <?= paginador($pag, 'parametrizacion/plataformas', $f) ?>
  <p class="pie-tabla">Al registrar una transacción, el tipo solo muestra los que contienen la palabra clave de la plataforma elegida; una plataforma sin palabra clave muestra los tipos que no son de ninguna otra. Las plataformas no se eliminan: se desactivan.</p>
</section>
