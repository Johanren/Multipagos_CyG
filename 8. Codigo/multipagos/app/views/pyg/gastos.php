<?php
$valorTxt = ctype_digit((string) $form['valor']) ? numero($form['valor']) : $form['valor'];
$activos = array_filter($gastos, function ($g) { return (int) $g['estado'] === 1; });
$total = array_sum(array_column($activos, 'valor'));
?>
<form class="tarjeta filtros" method="get" action="<?= e(base_url() . '/index.php') ?>">
  <input type="hidden" name="r" value="pyg/gastos">
  <label class="campo"><span>Mes</span>
    <select name="mes"><?php foreach ($meses as $k => $etq): ?><option value="<?= e($k) ?>"<?= $k === $mesSel ? ' selected' : '' ?>><?= e($etq) ?></option><?php endforeach; ?></select></label>
  <div class="filtros-btn">
    <button class="btn btn-tinta" type="submit"><?= icon('filter') ?>Ver mes</button>
    <?= Exportar::boton() ?>
    <a class="btn btn-suave" href="<?= e(url('pyg/gastos')) ?>" title="Quita los filtros y vuelve al mes en curso">Limpiar</a>
    <a class="btn btn-suave" href="<?= e(url('pyg/consolidado', ['mes' => $mesSel])) ?>"><?= icon('scale') ?>Consolidado del mes</a>
  </div>
</form>

<div class="rejilla-form">
  <?php if ($puede): ?>
  <form class="tarjeta formulario" method="post" action="<?= e(url('pyg/gastos', ['mes' => $mesSel])) ?>" novalidate data-envio-unico data-en-linea
        data-operacion="gasto" data-confirmar="¿Registrar este gasto en el PYG de <?= e(Consolidado::nombreMes($mes) . ' ' . $anio) ?>?">
    <?= Csrf::field() ?><input type="hidden" name="mes" value="<?= e($mesSel) ?>">
    <header class="tarjeta-cab"><h2>Nuevo gasto · <?= e(ucfirst(Consolidado::nombreMes($mes)) . ' ' . $anio) ?></h2><span class="req-nota">* Obligatorio</span></header>
    <?= err_msg($errores, 'mes') ?>
    <div class="fila-2">
      <label class="campo<?= err_clase($errores, 'semana') ?>"><span>Semana *</span>
        <select name="semana" data-resumen="Semana">
          <?php foreach ($semanas as $s): ?><option value="<?= (int) $s[0] ?>"<?= (int) $form['semana'] === (int) $s[0] ? ' selected' : '' ?>><?= e($s[1] . ' (' . $s[4] . ')') ?></option><?php endforeach; ?>
        </select><?= err_msg($errores, 'semana') ?></label>
      <label class="campo<?= err_clase($errores, 'concepto') ?>"><span>Concepto *</span>
        <select name="concepto" required data-concepto-gasto data-resumen="Concepto"><option value="">Seleccione…</option>
          <?php foreach (Pyg::conceptos() as $k => $etq): ?><option value="<?= e($k) ?>"<?= $form['concepto'] === $k ? ' selected' : '' ?>><?= e($etq) ?></option><?php endforeach; ?>
        </select><?= err_msg($errores, 'concepto') ?></label>
    </div>
    <label class="campo<?= err_clase($errores, 'valor') ?>"><span>Valor (COP) *</span>
      <span class="con-prefijo"><b>$</b><input type="text" name="valor" value="<?= e($valorTxt) ?>" inputmode="numeric" maxlength="13" required data-dinero data-resumen="Valor"></span>
      <?= err_msg($errores, 'valor') ?></label>
    <label class="campo<?= err_clase($errores, 'descripcion') ?>" data-descripcion-otros><span>Descripción (obligatoria para «Otros») *</span>
      <input type="text" name="descripcion" value="<?= e($form['descripcion']) ?>" maxlength="200" data-contador>
      <?= err_msg($errores, 'descripcion') ?></label>
    <div class="form-botones">
      <button class="btn btn-exito-solido" type="submit"><?= icon('check') ?>Guardar</button>
      <button class="btn btn-suave" type="reset" data-limpiar>Limpiar</button>
    </div>
  </form>
  <?php else: ?>
  <section class="tarjeta"><header class="tarjeta-cab"><h2>Consulta</h2></header><p class="suave">Su rol puede consultar los gastos, pero no registrarlos.</p></section>
  <?php endif; ?>

  <aside class="tarjeta nota-lateral">
    <h3>Gastos del mes</h3>
    <p class="cifra-dia cifra-roja"><?= money($total) ?><small><?= count($activos) ?> registro(s) vigentes</small></p>
    <ul class="lista-reglas">
      <li>Los gastos se capturan por semana y se suman en el consolidado mensual (PD-07).</li>
      <li>La descripción solo se habilita para «Otros».</li>
      <li>Un gasto no se borra: si hubo un error, el administrador lo anula con su motivo y se registra de nuevo.</li>
    </ul>
  </aside>
</div>

<section class="tarjeta tarjeta-tabla">
  <header class="tarjeta-cab"><h2>Gastos registrados · <?= e(ucfirst(Consolidado::nombreMes($mes)) . ' ' . $anio) ?></h2>
    <div class="cinta-mini"><span>Total vigente <b><?= money($total) ?></b></span></div></header>
  <div class="tabla-scroll">
    <table class="tabla">
      <thead><tr><th>Semana</th><th>Concepto</th><th>Descripción</th><th class="num">Valor</th><th>Registró</th><th>Estado</th><?= $puedeAnular ? '<th class="acciones-col">Anular</th>' : '' ?></tr></thead>
      <tbody>
      <?php foreach ($gastos as $g): $vig = (int) $g['estado'] === 1; ?>
        <tr class="<?= $vig ? '' : 'fila-off' ?>"><td>Semana <?= (int) $g['semana'] ?></td><td><strong><?= e(Pyg::conceptos()[$g['concepto']]) ?></strong></td>
          <td><?= e($g['descripcion']) ?></td><td class="num"><?= $vig ? '<b>' . money($g['valor']) . '</b>' : '<del>' . money($g['valor']) . '</del>' ?></td>
          <td><?= e($g['usuario']) ?><small class="sub"><?= e(fecha_corta($g['creado_en'])) ?></small></td>
          <td><?= $vig ? '<span class="estado estado-on">Vigente</span>' : '<span class="chip chip-gris" title="' . e($g['motivo_anulacion']) . '">Anulado</span><small class="sub">' . e($g['motivo_anulacion']) . '</small>' ?></td>
          <?php if ($puedeAnular): ?><td class="acciones-col">
            <?php if ($vig): ?>
              <form class="form-anular" method="post" action="<?= e(url('pyg/gastos', ['a' => 'anular', 'mes' => $mesSel])) ?>" data-envio-unico
                    data-confirmar="¿Anular este gasto? Dejará de sumar en el PYG.">
                <?= Csrf::field() ?><input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
                <input type="text" name="motivo" maxlength="200" placeholder="Motivo" required aria-label="Motivo de la anulación">
                <button class="btn-ico" type="submit" title="Anular" aria-label="Anular gasto"><?= icon('x') ?></button>
              </form>
            <?php endif; ?></td><?php endif; ?>
        </tr>
      <?php endforeach; ?>
      <?php if (!$gastos): ?><tr><td colspan="7" class="vacio">No hay gastos registrados en el mes.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
