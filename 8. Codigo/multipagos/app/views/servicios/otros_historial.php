<form class="tarjeta filtros" method="get" action="<?= e(base_url() . '/index.php') ?>" role="search">
  <input type="hidden" name="r" value="servicios/otros"><input type="hidden" name="a" value="historial">
  <?php require APP_ROOT . '/app/views/partials/filtro_fechas.php'; ?>
  <label class="campo"><span>Tipo de servicio</span>
    <select name="servicio"><option value="">Todos</option>
      <?php foreach ($servicios as $s): ?><option value="<?= (int) $s['id'] ?>"<?= (string) $filtros['servicio'] === (string) $s['id'] ? ' selected' : '' ?>><?= e($s['nombre']) ?></option><?php endforeach; ?>
    </select></label>
  <div class="filtros-btn">
    <button class="btn btn-tinta" type="submit"><?= icon('filter') ?>Filtrar</button>
    <a class="btn btn-suave" href="<?= e(url('servicios/otros', ['a' => 'historial'])) ?>">Mes en curso</a>
    <a class="btn btn-primario" href="<?= e(url('servicios/otros')) ?>"><?= icon('plus') ?>Registrar</a>
  </div>
</form>

<div class="cinta-resumen">
  <div><span>Registros</span><strong><?= numero($totales['n']) ?></strong></div>
  <div><span>Unidades</span><strong><?= numero($totales['cantidad']) ?></strong></div>
  <div class="cinta-destacada"><span>Total vendido</span><strong><?= money($totales['total']) ?></strong></div>
</div>

<section class="tarjeta tarjeta-tabla">
  <?= Bloques::tabla($urlDatos, [
      ['etq' => 'N.º'], ['etq' => 'Fecha y hora'], ['etq' => 'Servicio'], ['etq' => 'Cantidad', 'clase' => 'num'],
      ['etq' => 'Unitario', 'clase' => 'num'], ['etq' => 'Total', 'clase' => 'num'], ['etq' => 'Registró'],
  ], $bloque, 'No hay registros en el período y filtros seleccionados.') ?>
</section>
