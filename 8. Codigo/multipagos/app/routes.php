<?php
/**
 * Rutas de la operación. Cada ruta indica el archivo controlador y el
 * módulo al que pertenece (para encendido/apagado y permisos).
 * 'publica' => no requiere sesión.
 */
return [
    'login'                      => ['archivo' => 'auth/login.php',                 'publica' => true],
    'salir'                      => ['archivo' => 'auth/salir.php'],
    'clave'                      => ['archivo' => 'auth/clave.php'],

    'inicio'                     => ['archivo' => 'inicio.php',                     'modulo' => 'inicio'],

    'parametrizacion/servicios'  => ['archivo' => 'parametrizacion/servicios.php',  'modulo' => 'parametrizacion'],
    'parametrizacion/productos'  => ['archivo' => 'parametrizacion/productos.php',  'modulo' => 'parametrizacion'],
    'parametrizacion/categorias' => ['archivo' => 'parametrizacion/categorias.php', 'modulo' => 'parametrizacion'],
    'parametrizacion/tipos'      => ['archivo' => 'parametrizacion/tipos.php',      'modulo' => 'parametrizacion'],
    'parametrizacion/plataformas' => ['archivo' => 'parametrizacion/plataformas.php', 'modulo' => 'parametrizacion'],
    'parametrizacion/conceptos'  => ['archivo' => 'parametrizacion/conceptos_arqueo.php', 'modulo' => 'parametrizacion'],

    'servicios/transacciones'    => ['archivo' => 'servicios/transacciones.php',    'modulo' => 'servicios'],
    'servicios/otros'            => ['archivo' => 'servicios/otros.php',            'modulo' => 'servicios'],
    'productos/ventas'           => ['archivo' => 'productos/ventas.php',           'modulo' => 'productos'],
    'inventario/existencias'     => ['archivo' => 'inventario/existencias.php',     'modulo' => 'inventario'],
    'inventario/entradas'        => ['archivo' => 'inventario/movimiento.php',      'modulo' => 'inventario', 'grupo' => 'entrada'],
    'inventario/salidas'         => ['archivo' => 'inventario/movimiento.php',      'modulo' => 'inventario', 'grupo' => 'salida'],
    'inventario/movimientos'     => ['archivo' => 'inventario/movimientos.php',     'modulo' => 'inventario'],

    'reportes/ventas'            => ['archivo' => 'reportes/reporte.php',           'modulo' => 'reportes', 'grupo' => 'ventas'],
    'reportes/utilidad'          => ['archivo' => 'reportes/reporte.php',           'modulo' => 'reportes', 'grupo' => 'utilidad'],
    'reportes/rotacion'          => ['archivo' => 'reportes/reporte.php',           'modulo' => 'reportes', 'grupo' => 'rotacion'],
    'reportes/inventario'        => ['archivo' => 'reportes/reporte.php',           'modulo' => 'reportes', 'grupo' => 'inventario'],
    'reportes/movimientos'       => ['archivo' => 'reportes/reporte.php',           'modulo' => 'reportes', 'grupo' => 'movimientos'],
    'arqueo/diario'              => ['archivo' => 'arqueo/diario.php',              'modulo' => 'arqueo'],
    'arqueo/historico'           => ['archivo' => 'arqueo/historico.php',           'modulo' => 'arqueo'],
    'pyg/consolidado'            => ['archivo' => 'pyg/consolidado.php',            'modulo' => 'pyg'],
    'pyg/gastos'                 => ['archivo' => 'pyg/gastos.php',                 'modulo' => 'pyg'],

    'seguridad/usuarios'       => ['archivo' => 'seguridad/usuarios.php',         'modulo' => 'seguridad'],
    'seguridad/roles'            => ['archivo' => 'seguridad/roles.php',            'modulo' => 'seguridad'],
    'seguridad/bitacora'         => ['archivo' => 'seguridad/bitacora.php',         'modulo' => 'seguridad'],
];
