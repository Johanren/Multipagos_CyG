<section class="roles-tarjetas">
  <?php foreach ($roles as $r): ?>
    <a class="rol-tarjeta rol-<?= e(strtolower($r['codigo'])) ?><?= (int) $r['id'] === $seleccionado ? ' activo' : '' ?>" href="<?= e(url('seguridad/roles', ['rol' => $r['id']])) ?>">
      <span class="rol-cod"><?= e($r['codigo']) ?></span>
      <h3><?= e($r['nombre']) ?></h3>
      <p><?= e($r['descripcion']) ?></p>
      <small><?= numero($r['usuarios']) ?> usuario(s) activo(s)</small>
    </a>
  <?php endforeach; ?>
</section>

<?php foreach ($roles as $r): if ((int) $r['id'] !== $seleccionado) { continue; } $esAdmin = (int) $r['es_admin'] === 1; $editable = $puedeEditar && !$esAdmin; ?>
<form class="tarjeta tarjeta-tabla" method="post" action="<?= e(url('seguridad/roles')) ?>" data-envio-unico
      data-confirmar="¿Guardar los permisos del rol «<?= e($r['nombre']) ?>»? Aplican de inmediato a todos sus usuarios.">
  <?= Csrf::field() ?><input type="hidden" name="rol_id" value="<?= (int) $r['id'] ?>">
  <header class="tarjeta-cab"><h2>Permisos de <?= e($r['nombre']) ?></h2>
    <?php if ($esAdmin): ?><span class="chip chip-oro">Acceso completo · no editable</span><?php endif; ?></header>
  <div class="tabla-scroll">
    <table class="tabla matriz">
      <thead><tr><th>Módulo</th><th class="centro">Consultar</th><th class="centro">Registrar</th><th class="centro">Editar</th><th>Situación del módulo</th></tr></thead>
      <tbody>
      <?php foreach ($modulos as $codigo => $m): $p = isset($permisos[(int) $r['id']][$codigo]) ? $permisos[(int) $r['id']][$codigo] : null; ?>
        <tr>
          <td><div class="persona"><?= icon($m['icono']) ?><div><strong><?= e($m['nombre']) ?></strong><small class="sub"><?= e($m['descripcion']) ?></small></div></div></td>
          <?php foreach ($acciones as $a):
              $marcado = $esAdmin || ($p && (int) $p[$a] === 1);
              $na = in_array($codigo, $soloVer, true) && $a !== 'ver'; ?>
            <td class="centro">
              <?php if ($na): ?><span class="suave">—</span>
              <?php else: ?>
                <label class="interruptor-mini"><input type="checkbox" name="p[<?= e($codigo) ?>][<?= e($a) ?>]" value="1"<?= $marcado ? ' checked' : '' ?><?= $editable ? '' : ' disabled' ?> aria-label="<?= e($a . ' ' . $m['nombre']) ?>"><span></span></label>
              <?php endif; ?>
            </td>
          <?php endforeach; ?>
          <td>
            <?php if (!(int) $m['construido']): ?><span class="chip chip-gris">Sprint <?= (int) $m['sprint'] ?></span>
            <?php elseif (!(int) $m['habilitado']): ?><span class="chip chip-rojo"><?= icon('power', 'ico ico-xs') ?>Apagado</span>
            <?php else: ?><span class="chip chip-verde">Disponible</span><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="nota-pie nota-roles"><?= icon('alert') ?>Servicios y Productos: «Registrar» permite registrar transacciones, otros servicios y ventas.
    Inventario: «Registrar» permite entradas de mercancía y «Editar» permite salidas, pérdidas y ajustes (PD-10).</p>
  <?php if ($editable): ?>
    <div class="form-botones form-botones-pie">
      <button class="btn btn-primario" type="submit"><?= icon('check') ?>Guardar permisos</button>
      <span class="suave">«Registrar» o «Editar» incluyen automáticamente «Consultar».</span>
    </div>
  <?php endif; ?>
</form>
<?php endforeach; ?>
<p class="nota-pie"><?= icon('power') ?>Los módulos apagados por el propietario del sistema no están disponibles para ningún rol, aunque tengan permiso.</p>
