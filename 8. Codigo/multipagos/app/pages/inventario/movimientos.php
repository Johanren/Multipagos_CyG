<?php
/**
 * Historial de entradas y salidas (RN-INV-06) y kárdex por producto.
 */
const RUTA_MOV = 'inventario/movimientos';
$accion = get('a', 'lista');
// Corregir o anular un movimiento mal ingresado: solo el rol Administrador (ciclo de pruebas 2 del Sprint 2, 17/12/2026)
$esAdmin = (int) Auth::user()['es_admin'] === 1;

function movimiento_o_404($id)
{
    $m = $id > 0 ? Db::one('SELECT m.*, p.sku, p.nombre, p.stock_actual FROM movimientos m JOIN productos p ON p.id = m.producto_id WHERE m.id = ?', [$id]) : null;
    if (!$m) {
        abort(404, 'El movimiento solicitado no existe.');
    }
    if (!Inventario::movimientoEditable($m)) {
        abort(409, 'Los movimientos de venta se corrigen o anulan desde Productos › Venta de artículos.', 'Movimiento de venta');
    }
    return $m;
}

if (($accion === 'editar' || $accion === 'estado') && !$esAdmin) {
    abort(403, 'Solo el rol Administrador puede corregir o anular movimientos de inventario.');
}

// --------------------------------------------------------------------- editar
if ($accion === 'editar') {
    $id = get_int('id');
    $actual = movimiento_o_404($id);
    if ((int) $actual['estado'] !== 1) {
        abort(409, 'El movimiento está anulado: habilítelo antes de corregirlo.');
    }
    $errores = [];
    $form = ['cantidad' => (string) $actual['cantidad'], 'costo_unitario' => (string) $actual['costo_unitario'], 'observacion' => $actual['observacion'], 'motivo' => ''];
    if (is_post()) {
        Csrf::exigir(url(RUTA_MOV));
        $form = ['cantidad' => post('cantidad'), 'costo_unitario' => post('costo_unitario', '0'), 'observacion' => mb_substr(post('observacion'), 0, 500),
            'motivo' => mb_substr(post('motivo'), 0, 300)];
        $cantidad = parse_entero($form['cantidad'], Inventario::MAX_CANTIDAD);
        if ($cantidad === null || $cantidad <= 0) {
            $errores['cantidad'] = 'La cantidad debe ser un número entero entre 1 y ' . numero(Inventario::MAX_CANTIDAD) . '.';
        }
        $costo = parse_money($form['costo_unitario']);
        if ($costo === null) {
            $errores['costo_unitario'] = 'El costo debe ser un valor entero en pesos, sin decimales ni negativos.';
        }
        if (Anulacion::validarMotivo($form['motivo'])) {
            $errores['motivo'] = 'Escriba el motivo de la corrección (mínimo 5 caracteres): queda en la bitácora.';
        }
        if (!$errores) {
            try {
                $r = Inventario::editarMovimiento($id, $cantidad, $costo, trim($form['observacion']));
                $cambios = Audit::diff($r['antes'], $r['despues'], ['cantidad', 'costo_unitario', 'total', 'observacion']);
                if ($cambios) {
                    if ($r['delta'] !== 0) {
                        $cambios['stock'] = ['antes' => (int) $actual['stock_actual'], 'despues' => (int) $actual['stock_actual'] + $r['delta']];
                    }
                    $cambios['motivo'] = trim($form['motivo']);
                    Audit::log('editar', 'inventario', 'movimiento', $id, 'Corrección del movimiento N.º ' . $id . ' (' . $actual['sku'] . '): ' . trim($form['motivo']), $cambios);
                    flash('exito', 'Movimiento N.º ' . $id . ' actualizado.' . ($r['delta'] !== 0 ? ' Stock de ' . $actual['nombre'] . ': '
                        . numero($actual['stock_actual']) . ' → ' . numero((int) $actual['stock_actual'] + $r['delta']) . '.' : ''));
                } else {
                    flash('exito', 'No hubo cambios para guardar.');
                }
                terminar_formulario(url(RUTA_MOV), true);
            } catch (InventarioError $ex) {
                $errores[in_array($ex->campo, ['cantidad', 'observacion'], true) ? $ex->campo : 'cantidad'] = $ex->getMessage();
            }
        }
    }
    view('inventario/movimiento_editar', [
        'tituloPagina' => 'Editar movimiento N.º ' . $id, 'subtitulo' => 'Inventario · Corrección por el Administrador',
        'form' => $form, 'errores' => $errores, 'actual' => $actual, 'historial' => historial_registro('movimiento', $id),
    ]);
    return;
}

// --------------------------------------------------------------------- anular / habilitar
if ($accion === 'estado') {
    $id = get_int('id');
    $actual = movimiento_o_404($id);
    $errores = [];
    $motivo = '';
    $entra = (int) $actual['sentido'] > 0;
    if (is_post()) {
        Csrf::exigir(url(RUTA_MOV));
        $motivo = mb_substr(post('motivo'), 0, 300);
        if ($m = Anulacion::validarMotivo($motivo)) {
            $errores['motivo'] = $m;
        } else {
            try {
                $r = Inventario::alternarMovimiento($id);
                Anulacion::registrar('movimiento', 'inventario', $id, $r['estado'], $motivo, 'el movimiento N.º ' . $id . ' (' . Inventario::etiqueta($actual['tipo']) . ' · ' . $actual['sku'] . ')',
                    ['stock' => ['antes' => (int) $actual['stock_actual'], 'despues' => (int) $actual['stock_actual'] + $r['delta']]]);
                flash('exito', 'Movimiento N.º ' . $id . ($r['estado'] ? ' habilitado' : ' anulado') . '. Stock de ' . $actual['nombre'] . ': '
                    . numero($actual['stock_actual']) . ' → ' . numero((int) $actual['stock_actual'] + $r['delta']) . '.');
                terminar_formulario(url(RUTA_MOV), true);
            } catch (InventarioError $ex) {
                $errores['estado'] = $ex->getMessage();
            }
        }
    }
    $n = (int) $actual['cantidad'];
    view('operacion_estado', [
        'tituloPagina' => ((int) $actual['estado'] ? 'Anular' : 'Habilitar') . ' movimiento N.º ' . $id, 'subtitulo' => 'Inventario · Movimientos',
        'accionUrl' => url(RUTA_MOV, ['a' => 'estado', 'id' => $id]), 'volver' => url(RUTA_MOV), 'estado' => $actual['estado'],
        'campos' => ['Movimiento' => 'N.º ' . $id . ' · ' . Inventario::etiqueta($actual['tipo']), 'Fecha' => date('d/m/Y H:i:s', strtotime($actual['creado_en'])),
            'Producto' => $actual['sku'] . ' · ' . $actual['nombre'], 'Cantidad' => ($entra ? '+' : '−') . numero($n) . ' · stock actual ' . numero($actual['stock_actual'])],
        'aviso' => (int) $actual['estado']
            ? 'Al anular, el stock ' . ($entra ? 'baja' : 'sube') . ' ' . numero($n) . ' unidades (deshace el movimiento).'
            : 'Al habilitar, el stock ' . ($entra ? 'sube' : 'baja') . ' ' . numero($n) . ' unidades de nuevo.',
        'errores' => $errores, 'motivo' => $motivo, 'historial' => historial_registro('movimiento', $id),
    ]);
    return;
}
$tipos = [];
foreach (Inventario::tipos() as $k => $t) {
    $tipos[$k] = $t[0];
}
$productoId = get_int('producto');
$producto = $productoId > 0 ? Db::one('SELECT p.*, c.nombre categoria FROM productos p JOIN categorias c ON c.id = p.categoria_id WHERE p.id = ?', [$productoId]) : null;
if ($productoId > 0 && !$producto) {
    abort(404, 'El producto solicitado no existe.');
}
// En el kárdex de un producto, por defecto se ve todo su historial.
if ($producto && get('desde') === '') {
    $desde = substr((string) Db::val('SELECT MIN(fecha) FROM movimientos WHERE producto_id = ?', [$productoId]) ?: date('Y-m-d'), 0, 10);
    list($desde, $hasta, $errF) = Operacion::rangoFechas($desde, get('hasta'));
} else {
    list($desde, $hasta, $errF) = Operacion::rangoFechas(get('desde'), get('hasta'));
}
$f = [
    'desde' => $desde, 'hasta' => $hasta,
    'tipo' => array_key_exists(get('tipo'), $tipos) ? get('tipo') : (in_array(get('tipo'), ['entradas', 'salidas'], true) ? get('tipo') : ''),
    'categoria' => implode(',', ids_csv(get('categoria'))), 'q' => mb_substr(get('q'), 0, 100), 'producto' => $producto ? (string) $productoId : '',
];
$where = ['m.fecha BETWEEN ? AND ?'];
$params = [$desde, $hasta];
if ($f['tipo'] === 'entradas') { $where[] = 'm.sentido > 0'; }
elseif ($f['tipo'] === 'salidas') { $where[] = 'm.sentido < 0'; }
elseif ($f['tipo'] !== '') { $where[] = 'm.tipo = ?'; $params[] = $f['tipo']; }
if ($producto) { $where[] = 'm.producto_id = ?'; $params[] = $productoId; }
if ($f['categoria'] !== '') { $where[] = 'm.producto_id IN (SELECT id FROM productos WHERE ' . sql_en('categoria_id', ids_csv($f['categoria']), $params) . ')'; }
if ($f['q'] !== '') { $where[] = 'm.producto_id IN (SELECT id FROM productos WHERE nombre LIKE ? OR sku LIKE ?)'; array_push($params, Db::like($f['q']), Db::like($f['q'])); }
$base = 'FROM movimientos m WHERE ' . implode(' AND ', $where);

$bloque = Bloques::consultar('m.id, m.creado_en, m.tipo, m.sentido, m.cantidad, m.stock_anterior, m.stock_nuevo, m.total, m.observacion,
        m.venta_id, m.producto_id, m.usuario_id, m.estado', $base, $params,
        Orden::sql(['numero' => 'm.id', 'fecha' => 'm.creado_en', 'tipo' => 'm.tipo', 'producto' => '(SELECT p.nombre FROM productos p WHERE p.id = m.producto_id)',
            'cantidad' => 'm.cantidad', 'stock' => 'm.stock_nuevo', 'valor' => 'm.total', 'observacion' => 'm.observacion', 'registro' => '(SELECT u.nombre FROM usuarios u WHERE u.id = m.usuario_id)', 'estado' => 'm.estado'],
            $producto ? 'm.id DESC' : 'm.fecha DESC, m.id DESC', 'm.id'), $accion === 'datos' ? Bloques::numero() : 0);
$prods = Operacion::mapa('productos', array_column($bloque['filas'], 'producto_id'), 'id, sku, nombre');
$usuarios = Operacion::mapa('usuarios', array_column($bloque['filas'], 'usuario_id'));
$bloque['filas'] = array_map(function ($m) use ($prods, $usuarios, $esAdmin) {
    $m += ['sku' => $prods[(int) $m['producto_id']]['sku'], 'nombre' => $prods[(int) $m['producto_id']]['nombre'],
        'usuario' => $usuarios[(int) $m['usuario_id']]['nombre']];
    $entra = (int) $m['sentido'] > 0;
    $vigente = (int) $m['estado'] === 1;
    $d = [
        ['t' => 'codigo', 'v' => (string) $m['id']],
        ['t' => 'texto', 'v' => date('d/m/Y H:i', strtotime($m['creado_en']))],
        ['t' => 'chip', 'v' => Inventario::etiqueta($m['tipo']), 'c' => $entra ? 'verde' : 'rojo'],
        ['t' => 'fuerte', 'v' => $m['sku'] . ' · ' . $m['nombre']],
        ['t' => 'num', 'v' => ($entra ? '+' : '−') . numero($m['cantidad']), 'b' => 1, 'c' => $entra ? 't-verde' : 't-rojo'],
        ['t' => 'num', 'v' => numero($m['stock_anterior']) . ' → ' . numero($m['stock_nuevo'])],
        ['t' => 'num', 'v' => money($m['total'])],
        ['t' => 'texto', 'v' => $m['observacion']],
        ['t' => 'texto', 'v' => $m['usuario']],
        ['t' => 'estado', 'on' => $vigente, 'v' => $vigente ? 'Vigente' : 'Anulado'],
    ];
    if ($esAdmin) {
        $acc = [];
        if (Inventario::movimientoEditable($m)) {
            if ($vigente) {
                $acc[] = ['u' => url(RUTA_MOV, ['a' => 'editar', 'id' => $m['id']]), 'i' => 'edit', 'l' => 'Editar', 'm' => 'Editar movimiento N.º ' . $m['id']];
            }
            $acc[] = Anulacion::accion(RUTA_MOV, $m['id'], $m['estado'], 'movimiento N.º ' . $m['id']);
        }
        $d[] = ['t' => 'acciones', 'a' => $acc];
    }
    return ['c' => $vigente ? '' : 'fila-off', 'd' => $d];
}, $bloque['filas']);
if ($accion === 'datos') {
    Bloques::responder($bloque);
}
$totales = Db::one('SELECT COALESCE(SUM(m.estado = 1), 0) n, COALESCE(SUM(CASE WHEN m.sentido > 0 AND m.estado = 1 THEN m.cantidad END), 0) entran,
    COALESCE(SUM(CASE WHEN m.sentido < 0 AND m.estado = 1 THEN m.cantidad END), 0) salen ' . $base, $params);

view('inventario/movimientos', [
    'tituloPagina' => $producto ? 'Kárdex · ' . $producto['nombre'] : 'Movimientos de inventario',
    'subtitulo' => $producto ? 'Inventario · Historial de entradas y salidas del producto ' . $producto['sku'] : 'Inventario · Historial de entradas y salidas',
    'bloque' => $bloque, 'filtros' => $f, 'errF' => $errF, 'totales' => $totales, 'tipos' => $tipos, 'producto' => $producto, 'esAdmin' => $esAdmin,
    'categorias' => Db::all('SELECT id, nombre FROM categorias ORDER BY nombre'),
    'urlDatos' => url(RUTA_MOV, ['a' => 'datos'] + array_filter($f, 'strlen')),
]);
