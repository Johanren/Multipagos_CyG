<section class="cinta-resumen">
  <div><span>Total</span><strong><?= numero($resumen['total']) ?></strong></div>
  <div><span>Activos</span><strong><?= numero($resumen['activos']) ?></strong></div>
  <div><span>Billetera</span><strong class="t-azul"><?= numero($resumen['billetera']) ?></strong></div>
  <div><span>Papelería</span><strong class="t-rojo"><?= numero($resumen['papeleria']) ?></strong></div>
  <div><span>Otro</span><strong><?= numero($resumen['otro']) ?></strong></div>
  <?php if ($puedeCrear): ?>
    <a data-modal="Nuevo servicio" class="btn btn-primario" href="<?= e(url('parametrizacion/servicios', ['a' => 'nuevo'])) ?>"><?= icon('plus') ?>Nuevo servicio</a>
  <?php endif; ?>
</section>

<form class="tarjeta filtros" method="get" action="<?= e(base_url() . '/index.php') ?>" role="search">
  <input type="hidden" name="r" value="parametrizacion/servicios">
  <label class="campo campo-ancho"><span>Buscar por nombre o código</span>
    <input type="search" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Nequi, fotocopia, 0012…" autocomplete="off" data-bloques-buscar></label>
  <label class="campo"><span>Tipo</span>
    <select name="tipo"><option value="">Todos</option>
      <?php foreach ($tipos as $t): ?><option value="<?= e($t) ?>"<?= $filtros['tipo'] === $t ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
    </select></label>
  <label class="campo"><span>Estado</span>
    <select name="estado"><option value="">Todos</option>
      <option value="1"<?= $filtros['estado'] === '1' ? ' selected' : '' ?>>Activo</option>
      <option value="0"<?= $filtros['estado'] === '0' ? ' selected' : '' ?>>Inactivo</option>
    </select></label>
  <div class="filtros-btn">
    <button class="btn btn-tinta" type="submit"><?= icon('filter') ?>Filtrar</button>
    <?= Exportar::boton() ?>
    <a class="btn btn-suave" href="<?= e(url('parametrizacion/servicios')) ?>" title="Quita los filtros y la búsqueda">Limpiar</a>
  </div>
</form>

<section class="tarjeta tarjeta-tabla">
  <?= Bloques::tabla($urlDatos, [
      ['etq' => 'Código', 'o' => 'codigo'], ['etq' => 'Servicio', 'o' => 'servicio'], ['etq' => 'Tipo', 'o' => 'tipo'], ['etq' => 'Precio unitario', 'clase' => 'num', 'o' => 'precio'],
      ['etq' => 'Estado', 'o' => 'estado'], ['etq' => 'Acciones', 'clase' => 'acciones-col'],
  ], $bloque, 'No hay servicios que coincidan con la búsqueda.') ?>
</section>
