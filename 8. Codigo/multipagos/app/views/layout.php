<?php
/** @var string $contenido */
$u = Auth::user();
$ruta = isset($GLOBALS['RUTA_ACTUAL']) ? $GLOBALS['RUTA_ACTUAL'] : '';
$tituloPagina = isset($tituloPagina) ? $tituloPagina : 'Multipagos C&G';
$subtitulo = isset($subtitulo) ? $subtitulo : '';
$barraAcciones = isset($barraAcciones) ? $barraAcciones : '';

// Menú: se construye desde los módulos encendidos y los permisos del rol.
$submenus = [
    'parametrizacion' => [
        ['parametrizacion/servicios', 'Servicios', 'wallet'],
        ['parametrizacion/categorias', 'Categorías', 'tag'],
        ['parametrizacion/productos', 'Productos', 'bag'],
        ['parametrizacion/plataformas', 'Plataformas', 'grid'],
        ['parametrizacion/tipos', 'Tipos de transacción', 'sliders'],
        ['parametrizacion/conceptos', 'Conceptos de arqueo', 'cash'],
    ],
    'servicios' => [
        ['servicios/transacciones', 'Transacciones', 'wallet'],
        ['servicios/otros', 'Otros servicios', 'printer'],
    ],
    'productos' => [
        ['productos/ventas', 'Venta de artículos', 'bag'],
    ],
    'inventario' => [
        ['inventario/existencias', 'Existencias', 'boxes'],
        ['inventario/entradas', 'Entradas', 'plus', 'crear'],
        ['inventario/salidas', 'Salidas y ajustes', 'edit', 'editar'],
        ['inventario/movimientos', 'Movimientos', 'list'],
    ],
    'reportes' => [
        ['reportes/ventas', 'Ventas', 'chart'],
        ['reportes/utilidad', 'Utilidad', 'chart'],
        ['reportes/rotacion', 'Rotación', 'chart'],
        ['reportes/inventario', 'Inventario', 'chart'],
        ['reportes/movimientos', 'Movimientos', 'chart'],
    ],
    'arqueo' => [
        ['arqueo/diario', 'Arqueo diario', 'cash', 'crear'],
        ['arqueo/historico', 'Histórico', 'list'],
    ],
    'pyg' => [
        ['pyg/consolidado', 'Consolidado mensual', 'scale'],
        ['pyg/gastos', 'Registro de gastos', 'plus'],
    ],
    'seguridad' => [
        ['seguridad/usuarios', 'Usuarios', 'users'],
        ['seguridad/roles', 'Roles y permisos', 'key'],
        ['seguridad/bitacora', 'Bitácora', 'list'],
    ],
];
$moduloActual = strpos($ruta, '/') !== false ? strstr($ruta, '/', true) : $ruta;
// Subopciones que requieren un permiso distinto de «ver» se ocultan a quien no lo tiene.
foreach ($submenus as $mod => $items) {
    $submenus[$mod] = array_values(array_filter($items, function ($i) use ($mod) {
        return !isset($i[3]) || Acl::puede($mod, $i[3]);
    }));
}
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($tituloPagina) ?> · Multipagos C&amp;G</title>
<link rel="icon" type="image/png" href="<?= e(asset('img/favicon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:ital,wght@0,600;0,700;0,800;0,900;1,700;1,800;1,900&family=Manrope:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body class="app">
<div class="shell">
  <aside class="side" id="menu-lateral">
    <a class="brand" href="<?= e(url('inicio')) ?>">
      <img src="<?= e(asset('img/logo.png')) ?>" alt="Multipagos C&amp;G" width="92" height="92">
      <span class="brand-txt"><span class="brand-top">Multipagos C&amp;G</span><span class="brand-cg">Seguro, fácil y rápido</span></span>
    </a>
    <nav class="nav" aria-label="Menú principal">
      <?php foreach (Acl::modulos() as $codigo => $m):
          if (!Acl::puede($codigo, 'ver')) { continue; }
          $activo = $moduloActual === $codigo;
          $subs = isset($submenus[$codigo]) ? $submenus[$codigo] : null;
          $destino = $subs ? $subs[0][0] : $codigo; ?>
        <div class="nav-grupo<?= $activo ? ' abierto' : '' ?>">
          <a class="nav-item<?= $activo ? ' activo' : '' ?>" href="<?= e(url($destino)) ?>"<?= $activo && !$subs ? ' aria-current="page"' : '' ?>>
            <?= icon($m['icono']) ?><span><?= e($m['nombre']) ?></span>
          </a>
          <?php if ($subs && $activo): ?>
            <div class="nav-sub">
              <?php foreach ($subs as $s): ?>
                <a class="<?= $ruta === $s[0] ? 'activo' : '' ?>" href="<?= e(url($s[0])) ?>"<?= $ruta === $s[0] ? ' aria-current="page"' : '' ?>><?= e($s[1]) ?></a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </nav>
    <div class="side-pie">
      <div class="franja" aria-hidden="true"></div>
      <span>Sistema de gestión operativa</span>
      <span class="ver">v<?= e(config('app.version')) ?><?= Ambientes::activo() !== 'prod' ? ' · ' . e(Ambientes::lista()[Ambientes::activo()]['corto']) : '' ?></span>
    </div>
  </aside>
  <div class="velo" data-cerrar-menu></div>

  <div class="main">
    <header class="top">
      <button class="btn-menu" type="button" data-abrir-menu aria-controls="menu-lateral" aria-label="Abrir menú"><?= icon('menu') ?></button>
      <div class="top-titulo">
        <h1><?= e($tituloPagina) ?></h1>
        <?php if ($subtitulo): ?><p><?= e($subtitulo) ?></p><?php endif; ?>
      </div>
      <div class="top-der">
        <div class="reloj" data-reloj title="Hora del servidor: <?= e(date('d/m/Y H:i')) ?>">
          <?= icon('clock') ?><span data-reloj-txt><?= e(date('d/m/Y · H:i')) ?></span>
        </div>
        <div class="yo">
          <span class="avatar"><?= e(iniciales($u['nombre'])) ?></span>
          <span class="yo-txt"><strong><?= e($u['nombre']) ?></strong><small><?= e($u['rol_nombre']) ?></small></span>
          <div class="yo-menu">
            <a href="<?= e(url('clave')) ?>"><?= icon('key') ?>Cambiar contraseña</a>
            <form method="post" action="<?= e(url('salir')) ?>" data-normal>
              <?= Csrf::field() ?>
              <button type="submit"><?= icon('logout') ?>Cerrar sesión</button>
            </form>
          </div>
        </div>
      </div>
    </header>
    <div class="franja-top" aria-hidden="true"></div>

    <main class="contenido" id="contenido" data-contenido>
      <?php foreach (flashes() as $f): ?>
        <div class="aviso aviso-<?= e($f['tipo']) ?>" role="status" data-flash>
          <?= icon($f['tipo'] === 'exito' ? 'check' : ($f['tipo'] === 'error' ? 'x' : 'alert')) ?>
          <span><?= e($f['mensaje']) ?></span>
          <button type="button" class="aviso-x" data-cerrar-aviso aria-label="Cerrar"><?= icon('x') ?></button>
        </div>
      <?php endforeach; ?>
      <?php if ($barraAcciones): ?><div class="barra-acciones"><?= $barraAcciones ?></div><?php endif; ?>
      <?= $contenido ?>
    </main>
  </div>
</div>

<div class="modal" id="modal-confirmar" role="dialog" aria-modal="true" aria-labelledby="modal-titulo" hidden>
  <div class="modal-caja">
    <div class="modal-icono"><?= icon('alert') ?></div>
    <h2 id="modal-titulo">Confirmar acción</h2>
    <p data-modal-texto>¿Desea continuar?</p>
    <div class="modal-botones">
      <button type="button" class="btn btn-suave" data-modal-cancelar>Cancelar</button>
      <button type="button" class="btn btn-primario" data-modal-aceptar>Sí, confirmar</button>
    </div>
  </div>
</div>
</body>
</html>
