<form class="tarjeta filtros" method="get" action="<?= e(base_url() . '/index.php') ?>" role="search">
  <input type="hidden" name="r" value="seguridad/usuarios">
  <label class="campo campo-ancho"><span>Buscar</span>
    <input type="search" name="q" data-buscar-vivo value="<?= e($filtros['q']) ?>" maxlength="60" placeholder="Usuario, nombre o correo…"></label>
  <label class="campo"><span>Rol</span>
    <select name="rol"><option value="">Todos</option>
      <?php foreach ($roles as $r): ?><option value="<?= (int) $r['id'] ?>"<?= (string) $filtros['rol'] === (string) $r['id'] ? ' selected' : '' ?>><?= e($r['nombre']) ?></option><?php endforeach; ?>
    </select></label>
  <label class="campo"><span>Estado</span>
    <select name="estado"><option value="">Todos</option>
      <option value="1"<?= $filtros['estado'] === '1' ? ' selected' : '' ?>>Activo</option>
      <option value="0"<?= $filtros['estado'] === '0' ? ' selected' : '' ?>>Inactivo</option>
    </select></label>
  <div class="filtros-btn">
    <button class="btn btn-tinta" type="submit"><?= icon('search') ?>Buscar</button>
    <a class="btn btn-suave" href="<?= e(url('seguridad/usuarios')) ?>" title="Quita los filtros y la búsqueda">Limpiar</a>
    <?php if ($puedeCrear): ?><a data-modal="Nuevo usuario" class="btn btn-primario" href="<?= e(url('seguridad/usuarios', ['a' => 'nuevo'])) ?>"><?= icon('plus') ?>Nuevo usuario</a><?php endif; ?>
  </div>
</form>

<section class="tarjeta tarjeta-tabla">
  <div class="tabla-scroll">
    <table class="tabla">
      <thead><tr><?= Orden::th('usuario', 'Usuario') . Orden::th('rol', 'Rol') . Orden::th('acceso', 'Último acceso') . Orden::th('situacion', 'Situación') ?><th class="acciones-col">Acciones</th></tr></thead>
      <tbody>
      <?php foreach ($pag['filas'] as $x):
          $bloq = $x['bloqueado_hasta'] && strtotime($x['bloqueado_hasta']) > time(); ?>
        <tr class="<?= (int) $x['estado'] ? '' : 'fila-off' ?>">
          <td><div class="persona"><span class="avatar avatar-sm"><?= e(iniciales($x['nombre'])) ?></span>
            <div><strong><?= e($x['nombre']) ?><?= (int) $x['id'] === (int) $yo['id'] ? ' <span class="chip chip-oro">Usted</span>' : '' ?></strong>
              <small class="sub"><?= e($x['usuario']) ?><?= $x['correo'] ? ' · ' . e($x['correo']) : '' ?></small></div></div></td>
          <td><span class="chip chip-rol-<?= e(strtolower($x['rol_codigo'])) ?>"><?= e($x['rol_nombre']) ?></span></td>
          <td><?= $x['ultimo_acceso'] ? e(fecha_corta($x['ultimo_acceso'])) : '<span class="suave">Nunca</span>' ?></td>
          <td>
            <?php if (!(int) $x['estado']): ?><span class="estado estado-off">Inactivo</span>
            <?php elseif ($bloq): ?><span class="chip chip-rojo"><?= icon('lock', 'ico ico-xs') ?>Bloqueado</span>
            <?php elseif ((int) $x['debe_cambiar_clave']): ?><span class="chip chip-ambar">Clave temporal</span>
            <?php else: ?><span class="estado estado-on">Activo</span><?php endif; ?>
          </td>
          <td class="acciones-col">
            <a data-modal="Detalle del usuario" class="btn-ico" href="<?= e(url('seguridad/usuarios', ['a' => 'ver', 'id' => $x['id']])) ?>" title="Ver" aria-label="Ver"><?= icon('eye') ?></a>
            <?php if (Acl::puede('seguridad', 'editar')): ?><a data-modal="Editar usuario" class="btn-ico" href="<?= e(url('seguridad/usuarios', ['a' => 'editar', 'id' => $x['id']])) ?>" title="Editar" aria-label="Editar"><?= icon('edit') ?></a><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$pag['filas']): ?><tr><td colspan="5" class="vacio">No hay usuarios que coincidan.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?= paginador($pag, 'seguridad/usuarios', $f) ?>
</section>
