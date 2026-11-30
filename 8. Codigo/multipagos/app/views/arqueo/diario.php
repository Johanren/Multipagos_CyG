<?php
$valorDe = function ($cod) use ($form) {
    $v = isset($form['valor'][$cod]) ? $form['valor'][$cod] : '0';
    return ctype_digit((string) $v) ? numero($v) : $v;
};
$extras = $form['extra'] ?: [];
$filasExtra = max(2, count($extras));
$grupoActual = null;
?>
<?php if ($puede): ?>
<form class="arqueo" method="post" action="<?= e(url('arqueo/diario')) ?>" novalidate data-envio-unico data-en-linea data-arqueo
      data-meta="<?= (int) Arqueo::META ?>" data-tolerancia="<?= (int) Arqueo::TOLERANCIA ?>"
      data-confirmar="¿Guardar y conciliar este arqueo? Quedará registrado con su estado y no se podrá modificar.">
  <?= Csrf::field() ?>
  <div class="rejilla-form">
    <section class="tarjeta tarjeta-tabla">
      <header class="tarjeta-cab">
        <h2>Valores del arqueo</h2>
        <label class="campo campo-ro campo-fecha"><span>Fecha (automática)</span>
          <input type="text" value="<?= e(date('d/m/Y H:i:s')) ?>" readonly tabindex="-1" data-ahora></label>
      </header>
      <div class="tabla-scroll">
        <table class="tabla tabla-arqueo">
          <thead><tr><th>Concepto</th><th class="num">Valor (COP)</th><th>Observaciones</th></tr></thead>
          <tbody>
          <?php foreach (Arqueo::conceptos() as $cod => $etq): $g = Arqueo::grupo($cod); ?>
            <?php if ($g !== $grupoActual): $grupoActual = $g; ?>
              <tr class="fila-grupo"><td colspan="3"><?= e($g) ?></td></tr>
            <?php endif; ?>
            <tr<?= $cod === 'ventas_dia' ? ' class="fila-calculada"' : '' ?>>
              <td><strong><?= e($etq) ?></strong><?= $cod === 'ventas_dia' ? '<small class="sub">Servicios financieros + otros servicios + artículos de hoy · calculado</small>' : '' ?></td>
              <td class="num<?= err_clase($errores, 'valor_' . $cod) ?>">
                <?php if ($cod === 'ventas_dia'): ?>
                  <span class="con-prefijo campo-ro"><b>$</b><input type="text" value="<?= e(numero($ventas['total'])) ?>" readonly tabindex="-1" data-arqueo-valor aria-label="<?= e($etq) ?>"></span>
                <?php else: ?>
                  <span class="con-prefijo"><b>$</b><input type="text" name="valor[<?= e($cod) ?>]" value="<?= e($valorDe($cod)) ?>" inputmode="numeric" maxlength="13" data-dinero data-arqueo-valor aria-label="<?= e($etq) ?>"></span>
                <?php endif; ?>
                <?= err_msg($errores, 'valor_' . $cod) ?>
              </td>
              <td class="<?= trim(err_clase($errores, 'obs_' . $cod)) ?>"><input class="obs" type="text" name="obs[<?= e($cod) ?>]" value="<?= e(isset($form['obs'][$cod]) ? $form['obs'][$cod] : '') ?>" maxlength="500" aria-label="Observaciones de <?= e($etq) ?>" placeholder="Opcional"><?= err_msg($errores, 'obs_' . $cod) ?></td>
            </tr>
          <?php endforeach; ?>
            <tr class="fila-grupo"><td colspan="3">Conceptos adicionales <small>(opcional, hasta <?= (int) Arqueo::MAX_EXTRAS ?>)</small></td></tr>
          <?php for ($i = 0; $i < $filasExtra; $i++): $x = isset($extras[$i]) ? $extras[$i] : ['concepto' => '', 'valor' => '', 'observacion' => '']; ?>
            <tr data-fila-extra>
              <td class="<?= trim(err_clase($errores, 'extra_concepto_' . $i)) ?>"><input class="obs" type="text" name="extra[<?= $i ?>][concepto]" value="<?= e($x['concepto']) ?>" maxlength="200" placeholder="Concepto" aria-label="Concepto adicional"><?= err_msg($errores, 'extra_concepto_' . $i) ?></td>
              <td class="num<?= err_clase($errores, 'extra_valor_' . $i) ?>"><span class="con-prefijo"><b>$</b><input type="text" name="extra[<?= $i ?>][valor]" value="<?= e(ctype_digit((string) $x['valor']) && $x['valor'] !== '' ? numero($x['valor']) : $x['valor']) ?>" inputmode="numeric" maxlength="13" data-dinero data-arqueo-valor aria-label="Valor adicional"></span><?= err_msg($errores, 'extra_valor_' . $i) ?></td>
              <td><input class="obs" type="text" name="extra[<?= $i ?>][observacion]" value="<?= e($x['observacion']) ?>" maxlength="500" placeholder="Opcional" aria-label="Observaciones del concepto adicional"></td>
            </tr>
          <?php endfor; ?>
          </tbody>
        </table>
      </div>
      <div class="form-botones form-botones-pie">
        <button class="btn btn-suave" type="button" data-agregar-extra><?= icon('plus') ?>Agregar concepto</button>
        <?= err_msg($errores, 'extras') ?>
      </div>
    </section>

    <aside class="tarjeta nota-lateral arqueo-total">
      <h3>Valor total arqueo del día</h3>
      <p class="arqueo-cifra" data-arqueo-total>$0</p>
      <p class="arqueo-estado" data-arqueo-estado>—</p>
      <div class="aviso aviso-error" data-arqueo-alerta hidden><?= icon('alert') ?><span data-arqueo-alerta-txt></span></div>
      <table class="tabla tabla-mini">
        <tr><td>Meta</td><td class="num"><b><?= money(Arqueo::META) ?></b></td></tr>
        <tr><td>Rango válido</td><td class="num"><?= money(Arqueo::META) ?> a <?= money(Arqueo::META + Arqueo::TOLERANCIA) ?></td></tr>
        <tr><td>Ventas del día</td><td class="num"><?= money($ventas['total']) ?></td></tr>
      </table>
      <p class="suave">El total suma todos los conceptos y lo recalcula el servidor al guardar. Verde: cuadrado. Rojo: con diferencia.</p>
      <button class="btn btn-exito-solido btn-bloque" type="submit"><?= icon('check') ?>Guardar arqueo</button>
      <a class="btn btn-suave btn-bloque" href="<?= e(url('arqueo/historico')) ?>"><?= icon('list') ?>Histórico</a>
    </aside>
  </div>
</form>
<?php else: ?>
  <section class="tarjeta"><header class="tarjeta-cab"><h2>Consulta</h2></header>
    <p class="suave">Su rol puede consultar los arqueos, pero no registrarlos.</p>
    <a class="btn btn-suave" href="<?= e(url('arqueo/historico')) ?>"><?= icon('list') ?>Ver histórico</a></section>
<?php endif; ?>

<section class="tarjeta tarjeta-tabla">
  <header class="tarjeta-cab"><h2>Arqueos de hoy</h2><a class="enlace" href="<?= e(url('arqueo/historico')) ?>">Histórico</a></header>
  <div class="tabla-scroll">
    <table class="tabla">
      <thead><tr><th>N.º</th><th>Hora</th><th class="num">Total</th><th>Estado</th><th>Registró</th><th class="acciones-col"></th></tr></thead>
      <tbody>
      <?php foreach ($deHoy as $a): ?>
        <tr><td><span class="codigo"><?= (int) $a['id'] ?></span></td><td><?= e(date('H:i:s', strtotime($a['creado_en']))) ?></td>
          <td class="num"><b class="<?= $a['estado'] === 'cuadrado' ? 't-verde' : 't-rojo' ?>"><?= money($a['total']) ?></b></td>
          <td><span class="chip chip-<?= $a['estado'] === 'cuadrado' ? 'verde' : 'rojo' ?>"><?= $a['estado'] === 'cuadrado' ? 'Cuadrado' : 'Con diferencia' ?></span></td>
          <td><?= e($a['usuario']) ?></td>
          <td class="acciones-col"><a class="btn-ico" data-modal="Detalle del arqueo" href="<?= e(url('arqueo/historico', ['a' => 'ver', 'id' => $a['id']])) ?>" title="Ver detalle" aria-label="Ver detalle"><?= icon('eye') ?></a></td></tr>
      <?php endforeach; ?>
      <?php if (!$deHoy): ?><tr><td colspan="6" class="vacio">Aún no hay arqueos registrados hoy.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
