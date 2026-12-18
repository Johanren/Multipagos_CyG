<form class="tarjeta filtros" method="get" action="<?= e(base_url() . '/index.php') ?>" role="search">
  <input type="hidden" name="r" value="arqueo/historico">
  <?php require APP_ROOT . '/app/views/partials/filtro_fechas.php'; ?>
  <label class="campo campo-corto"><span>Estado</span>
    <select name="estado"><option value="">Todos</option>
      <option value="cuadrado"<?= $filtros['estado'] === 'cuadrado' ? ' selected' : '' ?>>Cuadrado</option>
      <option value="diferencia"<?= $filtros['estado'] === 'diferencia' ? ' selected' : '' ?>>Con diferencia</option>
    </select></label>
  <div class="filtros-btn">
    <button class="btn btn-tinta" type="submit"><?= icon('filter') ?>Filtrar</button>
    <?= Exportar::boton() ?>
    <a class="btn btn-suave" href="<?= e(url('arqueo/historico')) ?>" title="Quita los filtros y vuelve al mes en curso">Limpiar</a>
    <?php if (Acl::puede('arqueo', 'crear')): ?><a class="btn btn-primario" href="<?= e(url('arqueo/diario')) ?>"><?= icon('plus') ?>Nuevo arqueo</a><?php endif; ?>
  </div>
</form>

<div class="cinta-resumen">
  <div><span>Arqueos</span><strong><?= numero($totales['n']) ?></strong></div>
  <div><span>Cuadrados</span><strong class="t-verde"><?= numero($totales['cuadrados']) ?></strong></div>
  <div<?= (int) $totales['diferencias'] > 0 ? ' class="cinta-alerta"' : '' ?>><span>Con diferencia</span><strong class="t-rojo"><?= numero($totales['diferencias']) ?></strong></div>
</div>

<section class="tarjeta tarjeta-tabla">
  <?= Bloques::tabla($urlDatos, [
      ['etq' => 'N.º', 'o' => 'numero'], ['etq' => 'Fecha y hora', 'o' => 'fecha'], ['etq' => 'Ventas del día', 'clase' => 'num', 'o' => 'ventas'], ['etq' => 'Total arqueo', 'clase' => 'num', 'o' => 'total'],
      ['etq' => 'Estado', 'o' => 'estado'], ['etq' => 'Diferencia', 'clase' => 'num', 'o' => 'diferencia'], ['etq' => 'Registró', 'o' => 'registro'], ['etq' => 'Detalle', 'clase' => 'acciones-col'],
  ], $bloque, 'No hay arqueos en el período seleccionado.') ?>
</section>
<p class="nota-pie"><?= icon('lock') ?>Un arqueo guardado no se modifica. Si se detecta un error, registre un nuevo arqueo: queda el historial completo.</p>
