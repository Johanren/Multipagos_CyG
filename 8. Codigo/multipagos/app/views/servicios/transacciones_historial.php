<form class="tarjeta filtros" method="get" action="<?= e(base_url() . '/index.php') ?>" role="search">
  <input type="hidden" name="r" value="servicios/transacciones"><input type="hidden" name="a" value="historial">
  <?php require APP_ROOT . '/app/views/partials/filtro_fechas.php'; ?>
  <label class="campo"><span>Tipo de transacción</span>
    <select name="tipo" data-autocompletar="Todos los tipos"><option value="">Todos los tipos</option>
      <?php foreach ($tipos as $t): ?><option value="<?= (int) $t['id'] ?>"<?= (string) $filtros['tipo'] === (string) $t['id'] ? ' selected' : '' ?>><?= e($t['nombre']) ?></option><?php endforeach; ?>
    </select></label>
  <label class="campo campo-corto"><span>Plataforma</span>
    <select name="plataforma"><option value="">Todas</option>
      <?php foreach ($plataformas as $p): ?><option value="<?= (int) $p['id'] ?>"<?= (string) $filtros['plataforma'] === (string) $p['id'] ? ' selected' : '' ?>><?= e($p['nombre']) ?></option><?php endforeach; ?>
    </select></label>
  <div class="filtros-btn">
    <button class="btn btn-tinta" type="submit"><?= icon('filter') ?>Filtrar</button>
    <?= Exportar::boton() ?>
    <a class="btn btn-suave" href="<?= e(url('servicios/transacciones', ['a' => 'historial'])) ?>" title="Quita los filtros y vuelve al mes en curso">Limpiar</a>
    <a class="btn btn-primario" href="<?= e(url('servicios/transacciones')) ?>"><?= icon('plus') ?>Registrar</a>
  </div>
</form>

<div class="cinta-resumen">
  <div><span>Transacciones</span><strong><?= numero($totales['n']) ?></strong></div>
  <div><span>Valor transado</span><strong><?= money($totales['transado']) ?></strong></div>
  <div class="cinta-destacada"><span>Valor de servicios</span><strong><?= money($totales['servicio']) ?></strong></div>
</div>

<section class="tarjeta tarjeta-tabla">
  <?= Bloques::tabla($urlDatos, array_merge([
      ['etq' => 'N.º', 'o' => 'numero'], ['etq' => 'Fecha y hora', 'o' => 'fecha'], ['etq' => 'Tipo', 'o' => 'tipo'], ['etq' => 'Plataforma', 'o' => 'plataforma'],
      ['etq' => 'Valor', 'clase' => 'num', 'o' => 'valor'], ['etq' => 'Servicio', 'clase' => 'num', 'o' => 'servicio'], ['etq' => 'Registró', 'o' => 'registro'],
      ['etq' => 'Estado', 'o' => 'estado'],
  ], $esAdmin ? [['etq' => 'Acciones', 'clase' => 'acciones-col']] : []), $bloque, 'No hay transacciones en el período y filtros seleccionados.') ?>
</section>
<p class="nota-pie"><?= icon('lock') ?>Las transacciones no se eliminan. Solo el rol Administrador puede corregirlas o anularlas; una transacción anulada no suma en los totales y la acción queda en la bitácora con su motivo.</p>
