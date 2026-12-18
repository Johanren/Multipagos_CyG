<?php
$campos = $catalogo[$id][3];
$fmt = function ($v, $tipo) {
    if ($v === '' || $v === null) { return ''; }
    if ($tipo === 'dinero') { return money($v); }
    if ($tipo === 'entero') { return numero($v); }
    if ($tipo === 'porcentaje') { return str_replace('.', ',', number_format((float) $v, 1, '.', '')) . ' %'; }
    return (string) $v;
};
$enlace = function ($extra = []) use ($id, $f, $grupo) {
    return url('reportes/' . $grupo, ['rep' => $id] + array_filter($f, 'strlen') + $extra);
};
$sel = function ($nombre, $lista, $todos) use ($f) {
    $h = '<select name="' . e($nombre) . '"' . (count($lista) > 8 ? ' data-autocompletar="' . e($todos) . '"' : '') . '><option value="">' . e($todos) . '</option>';
    foreach ($lista as $x) {
        $h .= '<option value="' . (int) $x['id'] . '"' . ((string) $f[$nombre] === (string) $x['id'] ? ' selected' : '') . '>' . e($x['nombre']) . '</option>';
    }
    return $h . '</select>';
};
?>
<nav class="pestanas" aria-label="Reportes de <?= e(Reportes::grupos()[$grupo]) ?>">
  <?php foreach ($delGrupo as $k): ?>
    <a class="pestana<?= $k === $id ? ' activa' : '' ?>" href="<?= e(url('reportes/' . $grupo, ['rep' => $k])) ?>"<?= $k === $id ? ' aria-current="page"' : '' ?>>
      <small><?= e($catalogo[$k][0]) ?></small><?= e($catalogo[$k][1]) ?></a>
  <?php endforeach; ?>
</nav>

<form class="tarjeta filtros" method="get" action="<?= e(base_url() . '/index.php') ?>" role="search">
  <input type="hidden" name="r" value="reportes/<?= e($grupo) ?>"><input type="hidden" name="rep" value="<?= e($id) ?>">
  <?php if (in_array('rango', $campos, true)): $filtros = $f; require APP_ROOT . '/app/views/partials/filtro_fechas.php'; endif; ?>
  <?php if (in_array('corte', $campos, true)): ?>
    <label class="campo campo-corto<?= err_clase($errF, 'corte') ?>"><span>Fecha de corte</span>
      <input type="date" name="corte" value="<?= e($f['corte']) ?>" max="<?= e(date('Y-m-d')) ?>"><?= err_msg($errF, 'corte') ?></label>
  <?php endif; ?>
  <?php if (in_array('anio', $campos, true)): ?>
    <label class="campo campo-corto"><span>Año</span>
      <select name="anio"><?php for ($a = (int) date('Y'); $a >= 2026; $a--): ?><option value="<?= $a ?>"<?= $f['anio'] === $a ? ' selected' : '' ?>><?= $a ?></option><?php endfor; ?></select></label>
  <?php endif; ?>
  <?php if (in_array('tipo', $campos, true)): ?><label class="campo"><span>Tipo de transacción</span><?= $sel('tipo', $tipos, 'Todos los tipos') ?></label><?php endif; ?>
  <?php if (in_array('plataforma', $campos, true)): ?><label class="campo campo-corto"><span>Plataforma</span><?= $sel('plataforma', $plataformas, 'Todas') ?></label><?php endif; ?>
  <?php if (in_array('servicio', $campos, true)): ?><label class="campo"><span>Otro servicio</span><?= $sel('servicio', $servicios, 'Todos') ?></label><?php endif; ?>
  <?php if (in_array('q', $campos, true)): ?>
    <label class="campo"><span>Artículo (nombre o código)</span><input type="search" name="q" value="<?= e($f['q']) ?>" maxlength="100" placeholder="Llavero, LLA-001…" autocomplete="off"></label>
  <?php endif; ?>
  <?php if (in_array('categoria', $campos, true)): ?><label class="campo"><span>Categoría</span><?= $sel('categoria', $categorias, 'Todas las categorías') ?></label><?php endif; ?>
  <?php if (in_array('metrica', $campos, true)): ?>
    <label class="campo campo-corto"><span>Ordenar por</span><select name="metrica">
      <option value="cantidad"<?= $f['metrica'] === 'cantidad' ? ' selected' : '' ?>>Cantidad</option>
      <option value="valor"<?= $f['metrica'] === 'valor' ? ' selected' : '' ?>>Valor</option></select></label>
  <?php endif; ?>
  <?php if (in_array('tipo_mov', $campos, true)): ?>
    <label class="campo"><span>Tipo de movimiento</span><select name="tipo_mov"><option value="">Todos</option>
      <option value="entradas"<?= $f['tipo_mov'] === 'entradas' ? ' selected' : '' ?>>Todas las entradas (+)</option>
      <option value="salidas"<?= $f['tipo_mov'] === 'salidas' ? ' selected' : '' ?>>Todas las salidas (−)</option>
      <?php foreach (Inventario::tipos() as $k => $t): ?><option value="<?= e($k) ?>"<?= $f['tipo_mov'] === $k ? ' selected' : '' ?>><?= e($t[0]) ?></option><?php endforeach; ?>
    </select></label>
  <?php endif; ?>
  <?php if (in_array('agrupar', $campos, true)): ?>
    <label class="campo campo-corto"><span>Agrupar por</span><select name="agrupar">
      <?php foreach (['dia' => 'Día', 'semana' => 'Semana', 'mes' => 'Mes'] as $k => $etq): ?><option value="<?= $k ?>"<?= $f['agrupar'] === $k ? ' selected' : '' ?>><?= $etq ?></option><?php endforeach; ?>
    </select></label>
  <?php endif; ?>
  <div class="filtros-btn">
    <button class="btn btn-tinta" type="submit"><?= icon('filter') ?>Generar</button>
    <a class="btn btn-suave" href="<?= e(url('reportes/' . $grupo, ['rep' => $id])) ?>" title="Quita los filtros y vuelve al período por defecto">Limpiar</a>
    <a class="btn btn-exito-solido" href="<?= e($enlace(['exportar' => 'xlsx'])) ?>" data-descarga><?= icon('copy') ?>Exportar a Excel</a>
  </div>
</form>

<section class="tarjeta reporte-cab">
  <div><span class="sobre"><?= e($r['codigo']) ?></span><h2><?= e($r['titulo']) ?></h2><p><?= e($r['descripcion']) ?></p></div>
  <div class="reporte-meta"><span><?= icon('filter') ?><?= e($filtrosTxt) ?></span><span><?= icon('clock') ?>Generado el <?= e($generado) ?></span></div>
</section>

<?php if ($r['resumen']): ?>
<div class="cinta-resumen">
  <?php foreach ($r['resumen'] as $s): ?>
    <div class="<?= !empty($s[3]) ? 'cinta-destacada' : '' ?><?= !empty($s[4]) ? ' cinta-' . e($s[4]) : '' ?>"><span><?= e($s[0]) ?></span><strong><?= e($fmt($s[1], $s[2])) ?></strong></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php foreach ($r['secciones'] as $s): $tipos = array_values($s['columnas']); $n = count($s['filas']); ?>
<section class="tarjeta tarjeta-tabla">
  <header class="tarjeta-cab"><h2><?= e($s['titulo']) ?></h2><span class="suave"><?= numero($n) ?> fila(s)</span></header>
  <div class="tabla-scroll">
    <table class="tabla tabla-reporte">
      <thead><tr><?php foreach ($s['columnas'] as $etq => $t): ?><th<?= $t !== 'texto' ? ' class="num"' : '' ?>><?= e($etq) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
      <?php foreach (array_slice($s['filas'], 0, Reportes::MAX_PANTALLA) as $fila): $fila = array_values($fila); ?>
        <tr><?php foreach ($fila as $i => $v):
            $cls = $tipos[$i] !== 'texto' ? 'num' : '';
            if (isset($s['semaforo']) && $s['semaforo'] === $i && is_numeric($v)) { $cls .= $v < 0 ? ' t-rojo' : ' t-verde'; } ?>
          <td class="<?= e(trim($cls)) ?>"><?= $i === 0 && $tipos[$i] === 'texto' ? '<strong>' . e($fmt($v, $tipos[$i])) . '</strong>' : e($fmt($v, $tipos[$i])) ?></td>
        <?php endforeach; ?></tr>
      <?php endforeach; ?>
      <?php if (!$n): ?><tr><td colspan="<?= count($tipos) ?>" class="vacio">No hay datos para los filtros seleccionados.</td></tr><?php endif; ?>
      </tbody>
      <?php if (!empty($s['total']) && $n): ?>
        <tfoot><tr><?php foreach (array_values($s['total']) as $i => $v):
            $cls = $tipos[$i] !== 'texto' ? 'num' : '';
            if (isset($s['semaforo']) && $s['semaforo'] === $i && is_numeric($v)) { $cls .= $v < 0 ? ' t-rojo' : ' t-verde'; } ?>
          <td class="<?= e(trim($cls)) ?>"><?= e($fmt($v, $tipos[$i])) ?></td><?php endforeach; ?></tr></tfoot>
      <?php endif; ?>
    </table>
  </div>
  <?php if ($n > Reportes::MAX_PANTALLA): ?>
    <p class="pie-tabla">Se muestran las primeras <?= numero(Reportes::MAX_PANTALLA) ?> de <?= numero($n) ?> filas. Exporte a Excel para ver todas (los totales incluyen todas).</p>
  <?php endif; ?>
  <?php if (!empty($s['nota'])): ?><p class="nota-pie nota-tabla"><?= icon('alert') ?><?= e($s['nota']) ?></p><?php endif; ?>
</section>
<?php endforeach; ?>
<?php if ($r['detalle']): ?>
  <p class="nota-pie"><?= icon('copy') ?>El archivo de Excel incluye además el detalle registro por registro del período.</p>
<?php endif; ?>
