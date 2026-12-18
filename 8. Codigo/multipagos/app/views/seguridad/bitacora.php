<?php if ($alertasSeg > 0): ?>
  <div class="aviso aviso-aviso"><?= icon('shield') ?><span><b><?= numero($alertasSeg) ?></b> evento(s) de seguridad en las últimas 24 horas (accesos fallidos, bloqueos o accesos denegados).
    <a class="enlace" href="<?= e(url('seguridad/bitacora', ['accion' => 'login_fallido', 'desde' => date('Y-m-d', strtotime('-1 day'))])) ?>">Revisar</a></span></div>
<?php endif; ?>

<form class="tarjeta filtros" method="get" action="<?= e(base_url() . '/index.php') ?>" role="search">
  <input type="hidden" name="r" value="seguridad/bitacora">
  <label class="campo campo-corto"><span>Desde</span><input type="date" name="desde" value="<?= e($filtros['desde']) ?>" max="<?= e(date('Y-m-d')) ?>"></label>
  <label class="campo campo-corto"><span>Hasta</span><input type="date" name="hasta" value="<?= e($filtros['hasta']) ?>" max="<?= e(date('Y-m-d')) ?>"></label>
  <label class="campo"><span>Usuario</span>
    <select name="usuario"><option value="">Todos</option>
      <?php foreach ($usuarios as $x): ?><option value="<?= (int) $x['id'] ?>"<?= (string) $filtros['usuario'] === (string) $x['id'] ? ' selected' : '' ?>><?= e($x['nombre']) ?></option><?php endforeach; ?>
    </select></label>
  <label class="campo"><span>Módulo</span>
    <select name="modulo"><option value="">Todos</option>
      <?php foreach ($modulos as $c => $m): ?><option value="<?= e($c) ?>"<?= $filtros['modulo'] === $c ? ' selected' : '' ?>><?= e($m['nombre']) ?></option><?php endforeach; ?>
    </select></label>
  <label class="campo"><span>Acción</span>
    <select name="accion"><option value="">Todas</option>
      <?php foreach ($acciones as $cod => $etq): if (in_array($cod, ['modulo_encendido', 'modulo_apagado', 'ip_no_permitida'], true)) { continue; } ?><option value="<?= e($cod) ?>"<?= $filtros['accion'] === $cod ? ' selected' : '' ?>><?= e($etq) ?></option><?php endforeach; ?>
    </select></label>
  <label class="campo campo-ancho"><span>Texto</span><input type="search" name="q" data-buscar-vivo value="<?= e($filtros['q']) ?>" maxlength="80" placeholder="Descripción, usuario o IP…"></label>
  <div class="filtros-btn">
    <button class="btn btn-tinta" type="submit"><?= icon('filter') ?>Filtrar</button>
    <?= Exportar::boton() ?>
    <a class="btn btn-suave" href="<?= e(url('seguridad/bitacora')) ?>" title="Quita los filtros y vuelve a los últimos 7 días">Limpiar</a>
  </div>
</form>

<section class="tarjeta tarjeta-tabla">
  <div class="tabla-scroll">
    <table class="tabla tabla-bitacora">
      <thead><tr><?= Orden::th('fecha', 'Fecha y hora') . Orden::th('usuario', 'Usuario') . Orden::th('accion', 'Acción') ?><th>Detalle</th><?= Orden::th('ip', 'IP') ?></tr></thead>
      <tbody>
      <?php foreach ($pag['filas'] as $b): $det = $b['detalle'] ? json_decode($b['detalle'], true) : null; ?>
        <tr>
          <td class="nowrap"><b><?= e(date('d/m/Y', strtotime($b['creado_en']))) ?></b> <span class="suave"><?= e(date('H:i:s', strtotime($b['creado_en']))) ?></span></td>
          <td><?= $b['usuario_nombre'] !== '' ? e($b['usuario_nombre']) : '<span class="suave">Anónimo</span>' ?></td>
          <td><span class="chip chip-<?= e(accion_tono($b['accion'])) ?>"><?= e(accion_etiqueta($b['accion'])) ?></span>
            <?php if ($b['modulo']): ?><small class="sub"><?= e(isset($modulos[$b['modulo']]) ? $modulos[$b['modulo']]['nombre'] : $b['modulo']) ?></small><?php endif; ?></td>
          <td>
            <?= e($b['descripcion']) ?>
            <?php if (is_array($det) && $det): ?>
              <details class="detalle-json"><summary>Ver valores</summary>
                <table class="tabla tabla-mini">
                  <?php foreach ($det as $k => $v): ?>
                    <tr><th><?= e($k) ?></th>
                      <td><?php if (is_array($v) && array_key_exists('antes', $v)): ?><del><?= e(is_scalar($v['antes']) || $v['antes'] === null ? (string) $v['antes'] : json_encode($v['antes'])) ?></del> → <ins><?= e(is_scalar($v['despues']) || $v['despues'] === null ? (string) $v['despues'] : json_encode($v['despues'])) ?></ins>
                      <?php else: ?><?= e(is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE)) ?><?php endif; ?></td></tr>
                  <?php endforeach; ?>
                </table>
              </details>
            <?php endif; ?>
          </td>
          <td class="nowrap"><span class="codigo codigo-gris"><?= e($b['ip']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$pag['filas']): ?><tr><td colspan="5" class="vacio">No hay registros para los filtros seleccionados.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?= paginador($pag, 'seguridad/bitacora', $f) ?>
</section>
<p class="nota-pie"><?= icon('lock') ?>La bitácora es inmutable: la base de datos rechaza cualquier modificación o borrado de sus registros.</p>
