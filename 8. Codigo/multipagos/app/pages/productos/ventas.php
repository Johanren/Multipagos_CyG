<?php
/**
 * RF-PRO-VTA-01 a 05: venta de artículos integrada con inventario.
 * Cada venta genera su salida de inventario en la misma transacción (RN-INV-09)
 * y se bloquea si no hay existencias suficientes (RN-INV-01 / CA-10).
 */
const RUTA_VTA = 'productos/ventas';
$accion = get('a', 'registro');
$u = Auth::user();
$hoy = Operacion::hoy();
$categorias = Db::all('SELECT id, nombre FROM categorias ORDER BY nombre');

if ($accion === 'historial' || $accion === 'datos') {
    list($desde, $hasta, $errF) = Operacion::rangoFechas(get('desde'), get('hasta'));
    $f = ['desde' => $desde, 'hasta' => $hasta, 'categoria' => get_int('categoria') ?: '', 'q' => mb_substr(get('q'), 0, 100)];
    $where = ['v.fecha BETWEEN ? AND ?'];
    $params = [$desde, $hasta];
    if ($f['categoria'] !== '') { $where[] = 'v.producto_id IN (SELECT id FROM productos WHERE categoria_id = ?)'; $params[] = (int) $f['categoria']; }
    if ($f['q'] !== '') { $where[] = 'v.producto_id IN (SELECT id FROM productos WHERE nombre LIKE ? OR sku LIKE ?)'; array_push($params, Db::like($f['q']), Db::like($f['q'])); }
    $base = 'FROM ventas v WHERE ' . implode(' AND ', $where);
    $bloque = Bloques::consultar('v.id, v.creado_en, v.producto_id, v.cantidad, v.valor_unitario, v.valor_total, v.usuario_id',
        $base, $params, Orden::sql(['numero' => 'v.id', 'fecha' => 'v.creado_en', 'articulo' => '(SELECT p.nombre FROM productos p WHERE p.id = v.producto_id)',
            'categoria' => '(SELECT c.nombre FROM productos p JOIN categorias c ON c.id = p.categoria_id WHERE p.id = v.producto_id)',
            'cantidad' => 'v.cantidad', 'unitario' => 'v.valor_unitario', 'total' => 'v.valor_total', 'registro' => '(SELECT u.nombre FROM usuarios u WHERE u.id = v.usuario_id)'],
            'v.fecha DESC, v.id DESC', 'v.id'), $accion === 'datos' ? Bloques::numero() : 0);
    $prods = Operacion::mapa('productos', array_column($bloque['filas'], 'producto_id'), 'id, sku, nombre, categoria_id');
    $cats = array_column($categorias, 'nombre', 'id');
    $usuarios = Operacion::mapa('usuarios', array_column($bloque['filas'], 'usuario_id'));
    $bloque['filas'] = array_map(function ($v) use ($prods, $cats, $usuarios) {
        $p = $prods[(int) $v['producto_id']];
        $v += ['sku' => $p['sku'], 'nombre' => $p['nombre'], 'categoria' => $cats[$p['categoria_id']], 'usuario' => $usuarios[(int) $v['usuario_id']]['nombre']];
        return ['d' => [
            ['t' => 'codigo', 'v' => (string) $v['id']],
            ['t' => 'texto', 'v' => date('d/m/Y H:i:s', strtotime($v['creado_en']))],
            ['t' => 'fuerte', 'v' => $v['sku'] . ' · ' . $v['nombre']],
            ['t' => 'texto', 'v' => $v['categoria']],
            ['t' => 'num', 'v' => numero($v['cantidad'])],
            ['t' => 'num', 'v' => money($v['valor_unitario'])],
            ['t' => 'num', 'v' => money($v['valor_total']), 'b' => 1],
            ['t' => 'texto', 'v' => $v['usuario']],
        ]];
    }, $bloque['filas']);
    if ($accion === 'datos') {
        Bloques::responder($bloque);
    }
    $totales = Db::one('SELECT COALESCE(SUM(v.n), 0) n, COALESCE(SUM(v.cantidad), 0) unidades, COALESCE(SUM(v.total), 0) total
        FROM resumen_ventas v WHERE ' . implode(' AND ', $where), $params);
    view('productos/ventas_historial', [
        'tituloPagina' => 'Historial de ventas', 'subtitulo' => 'Productos · Ventas de artículos por período',
        'bloque' => $bloque, 'filtros' => $f, 'errF' => $errF, 'totales' => $totales, 'categorias' => $categorias,
        'urlDatos' => url(RUTA_VTA, ['a' => 'datos'] + array_filter($f, 'strlen')),
    ]);
    return;
}

$puedeCrear = Acl::puede('productos', 'crear');
$errores = [];
$form = ['producto_id' => get_int('producto') ?: '', 'cantidad' => '0'];

if (is_post()) {
    Acl::exigir('productos', 'crear');
    Csrf::exigir(url(RUTA_VTA));
    $form = ['producto_id' => (int) post('producto_id', '0'), 'cantidad' => post('cantidad')];
    $cantidad = parse_entero($form['cantidad'], Inventario::MAX_CANTIDAD);
    if (!$form['producto_id']) {
        $errores['producto_id'] = 'Seleccione el artículo.';
    }
    if ($cantidad === null) {
        $errores['cantidad'] = 'La cantidad debe ser un número entero entre 1 y ' . numero(Inventario::MAX_CANTIDAD) . '.';
    } elseif ($cantidad <= 0) {
        $errores['cantidad'] = 'La cantidad debe ser mayor que cero para confirmar la venta.';
    }
    if (!$errores) {
        $previo = Operacion::duplicado('ventas', ['producto_id' => $form['producto_id'], 'cantidad' => $cantidad], $u['id']);
        if ($previo && post('confirmar_duplicado') !== '1') {
            $errores['duplicado'] = Operacion::mensajeDuplicado($previo);
        } else {
            try {
                $r = Inventario::vender($form['producto_id'], $cantidad, $u['id']);
                $m = $r['movimiento'];
                Audit::log($previo ? 'duplicado_confirmado' : 'venta', 'productos', 'venta', $r['venta_id'],
                    'Venta ' . $m['producto']['sku'] . ' · ' . $m['producto']['nombre'] . ' × ' . $cantidad . ' = ' . money($m['total']),
                    ['cantidad' => $cantidad, 'valor_unitario' => $m['precio_unitario'], 'valor_total' => $m['total'],
                     'stock' => ['antes' => $m['stock_anterior'], 'despues' => $m['stock_nuevo']], 'movimiento_id' => $m['id']]);
                flash('exito', 'Venta N.º ' . $r['venta_id'] . ' registrada: ' . numero($cantidad) . ' × ' . $m['producto']['nombre']
                    . ' = ' . money($m['total']) . '. Stock: ' . numero($m['stock_anterior']) . ' → ' . numero($m['stock_nuevo']) . '.');
                if ($m['stock_nuevo'] <= (int) Db::val('SELECT stock_minimo FROM productos WHERE id = ?', [$m['producto']['id']])) {
                    flash('aviso', 'Alerta de reposición: «' . $m['producto']['nombre'] . '» quedó en ' . numero($m['stock_nuevo'])
                        . ' unidades, igual o por debajo del mínimo (RN-INV-04).');
                }
                terminar_formulario(url(RUTA_VTA));
            } catch (InventarioError $ex) {
                $errores[$ex->campo] = $ex->getMessage();
            }
        }
    }
}

// Artículos disponibles para vender: activos (RN-INV-10)
$productos = Db::all('SELECT p.id, p.sku, p.nombre, p.precio, p.stock_actual, p.stock_minimo, c.nombre categoria
    FROM productos p JOIN categorias c ON c.id = p.categoria_id WHERE p.estado = 1 ORDER BY p.nombre');
$dia = Db::one('SELECT COUNT(*) n, COALESCE(SUM(cantidad), 0) unidades, COALESCE(SUM(valor_total), 0) total FROM ventas WHERE fecha = ?', [$hoy]);
$recientes = Db::all('SELECT v.id, v.creado_en, p.sku, p.nombre, v.cantidad, v.valor_unitario, v.valor_total, us.nombre usuario
    FROM ventas v JOIN productos p ON p.id = v.producto_id JOIN usuarios us ON us.id = v.usuario_id
    WHERE v.fecha = ? ORDER BY v.id DESC LIMIT 15', [$hoy]);

view('productos/ventas', [
    'tituloPagina' => 'Venta de artículos', 'subtitulo' => 'Productos · Venta integrada con inventario',
    'form' => $form, 'errores' => $errores, 'productos' => $productos, 'dia' => $dia, 'recientes' => $recientes,
    'puedeCrear' => $puedeCrear,
]);
