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
// Corregir una venta ya registrada: solo el rol Administrador (ciclo de pruebas 1 del Sprint 2, 14/12/2026)
$esAdmin = (int) $u['es_admin'] === 1;
$categorias = Db::all('SELECT id, nombre FROM categorias ORDER BY nombre');

if ($accion === 'historial' || $accion === 'datos') {
    list($desde, $hasta, $errF) = Operacion::rangoFechas(get('desde'), get('hasta'));
    $f = ['desde' => $desde, 'hasta' => $hasta, 'categoria' => implode(',', ids_csv(get('categoria'))), 'q' => mb_substr(get('q'), 0, 100)];
    $where = ['v.fecha BETWEEN ? AND ?'];
    $params = [$desde, $hasta];
    if ($f['categoria'] !== '') { $where[] = 'v.producto_id IN (SELECT id FROM productos WHERE ' . sql_en('categoria_id', ids_csv($f['categoria']), $params) . ')'; }
    if ($f['q'] !== '') { $where[] = 'v.producto_id IN (SELECT id FROM productos WHERE nombre LIKE ? OR sku LIKE ?)'; array_push($params, Db::like($f['q']), Db::like($f['q'])); }
    $base = 'FROM ventas v WHERE ' . implode(' AND ', $where);
    $bloque = Bloques::consultar('v.id, v.creado_en, v.producto_id, v.cantidad, v.valor_unitario, v.valor_total, v.usuario_id, v.estado',
        $base, $params, Orden::sql(['numero' => 'v.id', 'fecha' => 'v.creado_en', 'articulo' => '(SELECT p.nombre FROM productos p WHERE p.id = v.producto_id)',
            'categoria' => '(SELECT c.nombre FROM productos p JOIN categorias c ON c.id = p.categoria_id WHERE p.id = v.producto_id)',
            'cantidad' => 'v.cantidad', 'unitario' => 'v.valor_unitario', 'total' => 'v.valor_total', 'registro' => '(SELECT u.nombre FROM usuarios u WHERE u.id = v.usuario_id)', 'estado' => 'v.estado'],
            'v.fecha DESC, v.id DESC', 'v.id'), $accion === 'datos' ? Bloques::numero() : 0);
    $prods = Operacion::mapa('productos', array_column($bloque['filas'], 'producto_id'), 'id, sku, nombre, categoria_id');
    $cats = array_column($categorias, 'nombre', 'id');
    $usuarios = Operacion::mapa('usuarios', array_column($bloque['filas'], 'usuario_id'));
    $bloque['filas'] = array_map(function ($v) use ($prods, $cats, $usuarios, $esAdmin) {
        $p = $prods[(int) $v['producto_id']];
        $v += ['sku' => $p['sku'], 'nombre' => $p['nombre'], 'categoria' => $cats[$p['categoria_id']], 'usuario' => $usuarios[(int) $v['usuario_id']]['nombre']];
        $d = [
            ['t' => 'codigo', 'v' => (string) $v['id']],
            ['t' => 'texto', 'v' => date('d/m/Y H:i:s', strtotime($v['creado_en']))],
            ['t' => 'fuerte', 'v' => $v['sku'] . ' · ' . $v['nombre']],
            ['t' => 'texto', 'v' => $v['categoria']],
            ['t' => 'num', 'v' => numero($v['cantidad'])],
            ['t' => 'num', 'v' => money($v['valor_unitario'])],
            ['t' => 'num', 'v' => money($v['valor_total']), 'b' => 1],
            ['t' => 'texto', 'v' => $v['usuario']],
            ['t' => 'estado', 'on' => (int) $v['estado'] === 1, 'v' => (int) $v['estado'] === 1 ? 'Vigente' : 'Anulada'],
        ];
        if ($esAdmin) {
            $acc = (int) $v['estado'] === 1 ? [['u' => url(RUTA_VTA, ['a' => 'editar', 'id' => $v['id']]), 'i' => 'edit', 'l' => 'Editar', 'm' => 'Editar venta N.º ' . $v['id']]] : [];
            $acc[] = Anulacion::accion(RUTA_VTA, $v['id'], $v['estado'], 'venta N.º ' . $v['id']);
            $d[] = ['t' => 'acciones', 'a' => $acc];
        }
        return ['c' => (int) $v['estado'] === 1 ? '' : 'fila-off', 'd' => $d];
    }, $bloque['filas']);
    if ($accion === 'datos') {
        Bloques::responder($bloque);
    }
    $totales = Db::one('SELECT COALESCE(SUM(v.n), 0) n, COALESCE(SUM(v.cantidad), 0) unidades, COALESCE(SUM(v.total), 0) total
        FROM resumen_ventas v WHERE ' . implode(' AND ', $where), $params);
    view('productos/ventas_historial', [
        'tituloPagina' => 'Historial de ventas', 'subtitulo' => 'Productos · Ventas de artículos por período',
        'bloque' => $bloque, 'filtros' => $f, 'errF' => $errF, 'totales' => $totales, 'categorias' => $categorias, 'esAdmin' => $esAdmin,
        'urlDatos' => url(RUTA_VTA, ['a' => 'datos'] + array_filter($f, 'strlen')),
    ]);
    return;
}

// --------------------------------------------------------------------- editar (solo Administrador)
if ($accion === 'editar') {
    if (!$esAdmin) {
        abort(403, 'Solo el rol Administrador puede editar ventas registradas.');
    }
    $id = get_int('id');
    $actual = $id > 0 ? Db::one('SELECT * FROM ventas WHERE id = ?', [$id]) : null;
    if (!$actual) {
        abort(404, 'La venta solicitada no existe.');
    }
    if ((int) $actual['estado'] !== 1) {
        abort(409, 'La venta está anulada: habilítela antes de editarla.');
    }
    $errores = [];
    $form = ['producto_id' => (int) $actual['producto_id'], 'cantidad' => (string) $actual['cantidad'], 'motivo' => ''];
    if (is_post()) {
        Csrf::exigir(url(RUTA_VTA, ['a' => 'historial']));
        $form = ['producto_id' => (int) post('producto_id', '0'), 'cantidad' => post('cantidad'), 'motivo' => mb_substr(post('motivo'), 0, 300)];
        $cantidad = parse_entero($form['cantidad'], Inventario::MAX_CANTIDAD);
        if (!$form['producto_id']) {
            $errores['producto_id'] = 'Seleccione el artículo.';
        }
        if ($cantidad === null || $cantidad <= 0) {
            $errores['cantidad'] = 'La cantidad debe ser un número entero entre 1 y ' . numero(Inventario::MAX_CANTIDAD) . '.';
        }
        if (mb_strlen(trim($form['motivo'])) < 5) {
            $errores['motivo'] = 'Escriba el motivo de la corrección (mínimo 5 caracteres): queda en la bitácora.';
        }
        if (!$errores && $form['producto_id'] === (int) $actual['producto_id'] && $cantidad === (int) $actual['cantidad']) {
            flash('exito', 'No hubo cambios para guardar.');
            terminar_formulario(url(RUTA_VTA, ['a' => 'historial']), true);
        }
        if (!$errores) {
            try {
                $r = Inventario::editarVenta($id, $form['producto_id'], $cantidad, $u['id'], trim($form['motivo']));
                $antes = $r['antes'];
                $despues = $r['despues'];
                $cambios = Audit::diff($antes, $despues, ['producto_id', 'cantidad', 'valor_unitario', 'valor_total']);
                if (isset($cambios['producto_id'])) {   // en la bitácora, el artículo y no su código interno
                    $pa = Db::one('SELECT sku, nombre FROM productos WHERE id = ?', [$antes['producto_id']]);
                    $cambios = ['articulo' => ['antes' => $pa['sku'] . ' · ' . $pa['nombre'], 'despues' => $r['producto']['sku'] . ' · ' . $r['producto']['nombre']]] + $cambios;
                    unset($cambios['producto_id']);
                }
                $cambios['motivo'] = trim($form['motivo']);
                $cambios['movimientos'] = array_map(function ($m) {
                    return ['id' => $m['id'], 'tipo' => $m['etiqueta'], 'producto' => $m['producto']['sku'], 'cantidad' => $m['cantidad'],
                        'stock' => ['antes' => $m['stock_anterior'], 'despues' => $m['stock_nuevo']]];
                }, $r['movimientos']);
                Audit::log('editar', 'productos', 'venta', $id, 'Corrección de la venta N.º ' . $id . ': ' . trim($form['motivo']), $cambios);
                flash('exito', 'Venta N.º ' . $id . ' actualizada: ' . numero($cantidad) . ' × ' . $r['producto']['nombre'] . ' = ' . money($despues['valor_total'])
                    . '. El inventario se ajustó con ' . count($r['movimientos']) . ' movimiento(s).');
                terminar_formulario(url(RUTA_VTA, ['a' => 'historial']), true);
            } catch (InventarioError $ex) {
                $errores[$ex->campo === 'venta' ? 'producto_id' : $ex->campo] = $ex->getMessage();
            }
        }
    }
    // Artículos activos y el de la venta (aunque hoy esté inactivo). Para el de la venta, las unidades vendidas
    // cuentan como disponibles y se conserva su precio de venta.
    $productosEd = Db::all('SELECT p.id, p.sku, p.nombre, p.precio, p.stock_actual, p.stock_minimo FROM productos p
        WHERE p.estado = 1 OR p.id = ? ORDER BY p.nombre', [$actual['producto_id']]);
    foreach ($productosEd as &$p) {
        if ((int) $p['id'] === (int) $actual['producto_id']) {
            $p['stock_actual'] = (int) $p['stock_actual'] + (int) $actual['cantidad'];
            $p['precio'] = (int) $actual['valor_unitario'];
        }
    }
    unset($p);
    view('productos/venta_editar', [
        'tituloPagina' => 'Editar venta N.º ' . $id, 'subtitulo' => 'Productos · Corrección por el Administrador',
        'form' => $form, 'errores' => $errores, 'actual' => $actual, 'productos' => $productosEd,
        'historial' => historial_registro('venta', $id),
    ]);
    return;
}

// --------------------------------------------------------------------- anular / habilitar (solo Administrador)
if ($accion === 'estado') {
    if (!$esAdmin) {
        abort(403, 'Solo el rol Administrador puede anular ventas.');
    }
    $id = get_int('id');
    $actual = $id > 0 ? Db::one('SELECT v.*, p.sku, p.nombre FROM ventas v JOIN productos p ON p.id = v.producto_id WHERE v.id = ?', [$id]) : null;
    if (!$actual) {
        abort(404, 'La venta solicitada no existe.');
    }
    $errores = [];
    $motivo = '';
    if (is_post()) {
        Csrf::exigir(url(RUTA_VTA, ['a' => 'historial']));
        $motivo = mb_substr(post('motivo'), 0, 300);
        if ($m = Anulacion::validarMotivo($motivo)) {
            $errores['motivo'] = $m;
        } else {
            try {
                $r = Inventario::alternarVenta($id, $u['id'], trim($motivo));
                $mov = $r['movimiento'];
                Anulacion::registrar('venta', 'productos', $id, $r['estado'], $motivo, 'la venta N.º ' . $id . ' (' . $actual['sku'] . ' · ' . $actual['nombre'] . ')',
                    ['stock' => ['antes' => $mov['stock_anterior'], 'despues' => $mov['stock_nuevo']], 'movimiento_id' => $mov['id']]);
                flash('exito', 'Venta N.º ' . $id . ($r['estado'] ? ' habilitada' : ' anulada') . '. Stock de ' . $actual['nombre'] . ': '
                    . numero($mov['stock_anterior']) . ' → ' . numero($mov['stock_nuevo']) . '.');
                terminar_formulario(url(RUTA_VTA, ['a' => 'historial']), true);
            } catch (InventarioError $ex) {
                $errores['estado'] = $ex->getMessage();
            }
        }
    }
    view('operacion_estado', [
        'tituloPagina' => ((int) $actual['estado'] ? 'Anular' : 'Habilitar') . ' venta N.º ' . $id, 'subtitulo' => 'Productos · Venta de artículos',
        'accionUrl' => url(RUTA_VTA, ['a' => 'estado', 'id' => $id]), 'volver' => url(RUTA_VTA, ['a' => 'historial']), 'estado' => $actual['estado'],
        'campos' => ['Venta' => 'N.º ' . $id, 'Fecha' => date('d/m/Y H:i:s', strtotime($actual['creado_en'])), 'Artículo' => $actual['sku'] . ' · ' . $actual['nombre'],
            'Total' => numero($actual['cantidad']) . ' × ' . money($actual['valor_unitario']) . ' = ' . money($actual['valor_total'])],
        'aviso' => (int) $actual['estado'] ? 'Al anular, las ' . numero($actual['cantidad']) . ' unidades vuelven al inventario con un ajuste positivo.'
            : 'Al habilitar, las ' . numero($actual['cantidad']) . ' unidades salen de nuevo del inventario (debe haber existencias).',
        'errores' => $errores, 'motivo' => $motivo, 'historial' => historial_registro('venta', $id),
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
$dia = Db::one('SELECT COUNT(*) n, COALESCE(SUM(cantidad), 0) unidades, COALESCE(SUM(valor_total), 0) total FROM ventas WHERE fecha = ? AND estado = 1', [$hoy]);
$recientes = Db::all('SELECT v.id, v.creado_en, p.sku, p.nombre, v.cantidad, v.valor_unitario, v.valor_total, us.nombre usuario
    FROM ventas v JOIN productos p ON p.id = v.producto_id JOIN usuarios us ON us.id = v.usuario_id
    WHERE v.fecha = ? AND v.estado = 1 ORDER BY v.id DESC LIMIT 15', [$hoy]);

view('productos/ventas', [
    'tituloPagina' => 'Venta de artículos', 'subtitulo' => 'Productos · Venta integrada con inventario',
    'form' => $form, 'errores' => $errores, 'productos' => $productos, 'dia' => $dia, 'recientes' => $recientes,
    'puedeCrear' => $puedeCrear,
]);
