<?php
$u = Auth::user();

$prod = Db::one("SELECT COUNT(*) total,
        SUM(estado = 1) activos,
        SUM(estado = 1 AND stock_actual <= stock_minimo) por_reponer,
        SUM(CASE WHEN estado = 1 THEN stock_actual * costo ELSE 0 END) valor_inventario,
        SUM(CASE WHEN estado = 1 THEN stock_actual ELSE 0 END) unidades
    FROM productos");
$serv = Db::one("SELECT SUM(estado = 1) activos,
        SUM(estado = 1 AND tipo = 'Billetera') billetera,
        SUM(estado = 1 AND tipo = 'Papelería') papeleria
    FROM servicios");
$cats = Db::one('SELECT COUNT(*) total, SUM(estado = 1) activas FROM categorias');

$alertas = Db::all("SELECT p.id, p.sku, p.nombre, p.stock_actual, p.stock_minimo, c.nombre categoria
    FROM productos p JOIN categorias c ON c.id = p.categoria_id
    WHERE p.estado = 1 AND p.stock_actual <= p.stock_minimo
    ORDER BY (CAST(p.stock_actual AS SIGNED) - CAST(p.stock_minimo AS SIGNED)), p.nombre LIMIT 6");

$porCategoria = Db::all("SELECT c.nombre, c.codigo, COUNT(p.id) productos,
        COALESCE(SUM(CASE WHEN p.estado = 1 THEN p.stock_actual * p.costo END), 0) valor
    FROM categorias c LEFT JOIN productos p ON p.categoria_id = c.id
    WHERE c.estado = 1 GROUP BY c.id ORDER BY c.nombre");

$verBitacora = Acl::puede('seguridad', 'ver');
$actividad = $verBitacora
    ? Db::all("SELECT usuario_nombre, accion, modulo, descripcion, creado_en FROM bitacora
               WHERE ambito = 'app' ORDER BY id DESC LIMIT 7")
    : Db::all("SELECT usuario_nombre, accion, modulo, descripcion, creado_en FROM bitacora
               WHERE ambito = 'app' AND usuario_id = ? ORDER BY id DESC LIMIT 7", [(int) $u['id']]);

// Operación del día (Sprint 2): solo lo que el rol puede ver
$hoy = Operacion::hoy();
$dia = ['servicios' => null, 'otros' => null, 'ventas' => null];
if (Acl::puede('servicios', 'ver')) {
    $dia['servicios'] = Db::one('SELECT COUNT(*) n, COALESCE(SUM(valor_servicio), 0) total, COALESCE(SUM(valor_transaccion), 0) transado FROM transacciones WHERE fecha = ? AND estado = 1', [$hoy]);
    $dia['otros'] = Db::one('SELECT COUNT(*) n, COALESCE(SUM(valor_total), 0) total FROM ventas_servicios WHERE fecha = ? AND estado = 1', [$hoy]);
}
if (Acl::puede('productos', 'ver')) {
    $dia['ventas'] = Db::one('SELECT COUNT(*) n, COALESCE(SUM(cantidad), 0) unidades, COALESCE(SUM(valor_total), 0) total FROM ventas WHERE fecha = ? AND estado = 1', [$hoy]);
}
// Accesos rápidos: la operación diaria primero, en el mismo orden de las tarjetas
$accesos = [];
if (Acl::puede('servicios', 'crear')) {
    $accesos[] = ['url' => url('servicios/transacciones'), 'etq' => 'Registrar', 'txt' => 'Transacción financiera', 'ico' => 'wallet', 'tono' => 'azul'];
    $accesos[] = ['url' => url('servicios/otros'), 'etq' => 'Registrar', 'txt' => 'Fotocopias e impresiones', 'ico' => 'printer', 'tono' => 'oro'];
}
if (Acl::puede('productos', 'crear')) {
    $accesos[] = ['url' => url('productos/ventas'), 'etq' => 'Registrar', 'txt' => 'Venta de artículo', 'ico' => 'bag', 'tono' => 'rojo'];
}
if (Acl::puede('inventario', 'crear')) {
    $accesos[] = ['url' => url('inventario/entradas'), 'etq' => 'Inventario', 'txt' => 'Entrada de mercancía', 'ico' => 'boxes', 'tono' => 'tinta'];
}
if (Acl::puede('arqueo', 'ver')) {
    $accesos[] = ['url' => url('arqueo/diario'), 'etq' => 'Cierre', 'txt' => 'Arqueo de caja del día', 'ico' => 'cash', 'tono' => 'azul'];
}
if (Acl::puede('inventario', 'ver')) {
    $accesos[] = ['url' => url('inventario/existencias', ['reponer' => 1]), 'etq' => 'Consultar', 'txt' => 'Productos por reponer', 'ico' => 'alert', 'tono' => 'oro'];
} elseif (Acl::puede('parametrizacion', 'ver')) {
    $accesos[] = ['url' => url('parametrizacion/productos', ['reponer' => 1]), 'etq' => 'Consultar', 'txt' => 'Productos por reponer', 'ico' => 'alert', 'tono' => 'oro'];
}
if (Acl::puede('parametrizacion', 'crear')) {
    $accesos[] = ['url' => url('parametrizacion/productos', ['a' => 'nuevo']), 'etq' => 'Registrar', 'txt' => 'Nuevo producto', 'ico' => 'bag', 'tono' => 'rojo', 'modal' => 1];
}
if (Acl::puede('reportes', 'ver')) {
    $accesos[] = ['url' => url('reportes/ventas'), 'etq' => 'Consultar', 'txt' => 'Reportes de ventas', 'ico' => 'chart', 'tono' => 'tinta'];
}
if (Acl::puede('seguridad', 'crear')) {
    $accesos[] = ['url' => url('seguridad/usuarios', ['a' => 'nuevo']), 'etq' => 'Administrar', 'txt' => 'Nuevo usuario', 'ico' => 'users', 'tono' => 'tinta', 'modal' => 1];
}
$accesos = array_slice($accesos, 0, 6);

$hora = (int) date('G');
$saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');

view('inicio', [
    'tituloPagina' => 'Panel principal',
    'subtitulo' => 'Resumen del día y accesos rápidos',
    'u' => $u, 'prod' => $prod, 'serv' => $serv, 'cats' => $cats, 'alertas' => $alertas,
    'porCategoria' => $porCategoria, 'actividad' => $actividad, 'verBitacora' => $verBitacora,
    'accesos' => $accesos, 'saludo' => $saludo, 'dia' => $dia,
    'previo' => isset($_SESSION['acceso_previo']) ? $_SESSION['acceso_previo'] : null,
]);
