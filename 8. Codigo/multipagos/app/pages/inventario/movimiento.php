<?php
/**
 * RF-INV-ENT-01 a 07 (entradas) y RF-INV-SAL-01 a 07 (salidas y ajustes).
 * Permisos (PD-10): registrar entradas = «crear» en Inventario;
 * salidas, pérdidas y ajustes = «editar» en Inventario (por defecto solo el administrador).
 * La venta no aparece aquí: se registra en Productos › Venta de artículos y
 * genera su salida automáticamente (RN-INV-09), sin doble digitación.
 */
/** @var array $def */
$grupo = $def['grupo'];
$esEntrada = $grupo === 'entrada';
$ruta = $esEntrada ? 'inventario/entradas' : 'inventario/salidas';
$permiso = $esEntrada ? 'crear' : 'editar';
$u = Auth::user();
$tipos = Inventario::tiposDe($grupo);
$puede = Acl::puede('inventario', $permiso);
$puedeCosto = $esEntrada && Acl::puede('parametrizacion', 'editar');
$errores = [];
$form = ['tipo' => $esEntrada ? 'compra' : '', 'producto_id' => get_int('producto') ?: '', 'cantidad' => '0', 'costo' => '', 'observacion' => '', 'actualizar_costo' => ''];

if (is_post()) {
    Acl::exigir('inventario', $permiso);
    Csrf::exigir(url($ruta));
    $form = [
        'tipo' => post('tipo'), 'producto_id' => (int) post('producto_id', '0'), 'cantidad' => post('cantidad'),
        'costo' => post('costo'), 'observacion' => post('observacion'), 'actualizar_costo' => post('actualizar_costo') === '1' ? '1' : '',
    ];
    if (!isset($tipos[$form['tipo']])) {
        $errores['tipo'] = 'Seleccione el tipo de movimiento.';
    }
    if (!$form['producto_id']) {
        $errores['producto_id'] = 'Seleccione el producto.';
    }
    $cantidad = parse_entero($form['cantidad'], Inventario::MAX_CANTIDAD);
    if ($cantidad === null) {
        $errores['cantidad'] = 'La cantidad debe ser un número entero entre 1 y ' . numero(Inventario::MAX_CANTIDAD) . '.';
    } elseif ($cantidad <= 0) {
        $errores['cantidad'] = 'La cantidad debe ser mayor que cero (RN-INV-03).';
    }
    $costo = null;
    if ($esEntrada) {
        $costo = parse_money($form['costo']);
        if ($costo === null) {
            $errores['costo'] = 'El costo unitario debe ser un valor entero en pesos, sin decimales ni negativos.';
        }
    }
    if (largo($form['observacion']) > 500) {
        $errores['observacion'] = 'La observación admite máximo 500 caracteres.';
    }

    if (!$errores) {
        $datos = ['producto_id' => $form['producto_id'], 'tipo' => $form['tipo'], 'cantidad' => $cantidad];
        $previo = Operacion::duplicado('movimientos', $datos, $u['id']);
        if ($previo && post('confirmar_duplicado') !== '1') {
            $errores['duplicado'] = Operacion::mensajeDuplicado($previo);
        } else {
            try {
                $costoAntes = null;
                $mov = Db::tx(function () use ($datos, $costo, $form, $u, $puedeCosto, &$costoAntes) {
                    $m = Inventario::mover($datos + ['usuario_id' => $u['id'], 'observacion' => $form['observacion']]
                        + ($costo !== null ? ['costo_unitario' => $costo] : []));
                    if ($puedeCosto && $form['actualizar_costo'] === '1' && $costo !== null && $costo !== (int) $m['producto']['costo']) {
                        $costoAntes = (int) $m['producto']['costo'];
                        Db::exec('UPDATE productos SET costo = ? WHERE id = ?', [$costo, (int) $m['producto']['id']]);
                    }
                    return $m;
                });
                $p = $mov['producto'];
                $signo = $mov['sentido'] > 0 ? '+' : '−';
                Audit::log($previo ? 'duplicado_confirmado' : ($esEntrada ? 'entrada' : 'salida'), 'inventario', 'movimiento', $mov['id'],
                    $mov['etiqueta'] . ' ' . $p['sku'] . ' · ' . $p['nombre'] . ' ' . $signo . $mov['cantidad'],
                    ['tipo' => $mov['tipo'], 'cantidad' => $mov['cantidad'], 'stock' => ['antes' => $mov['stock_anterior'], 'despues' => $mov['stock_nuevo']],
                     'costo_unitario' => $mov['costo_unitario'], 'total' => $mov['total'], 'observacion' => $form['observacion']]);
                if ($costoAntes !== null) {
                    Audit::log('editar', 'parametrizacion', 'producto', $p['id'], 'Costo actualizado desde una entrada de inventario',
                        ['costo' => ['antes' => $costoAntes, 'despues' => $costo]]);
                }
                flash('exito', $mov['etiqueta'] . ' N.º ' . $mov['id'] . ' registrada: ' . $p['nombre'] . ' ' . $signo . numero($mov['cantidad'])
                    . '. Stock: ' . numero($mov['stock_anterior']) . ' → ' . numero($mov['stock_nuevo']) . '.');
                $minimo = (int) Db::val('SELECT stock_minimo FROM productos WHERE id = ?', [$p['id']]);
                if ((int) $p['estado'] === 1 && $mov['stock_nuevo'] <= $minimo) {
                    flash('aviso', 'Alerta de reposición: «' . $p['nombre'] . '» está en ' . numero($mov['stock_nuevo']) . ' unidades (mínimo ' . numero($minimo) . ').');
                }
                terminar_formulario(url($ruta));
            } catch (InventarioError $ex) {
                $errores[$ex->campo] = $ex->getMessage();
            }
        }
    }
}

// Entradas: solo productos activos (RN-INV-10). Salidas y ajustes: todos (un inactivo puede tener pérdidas o devoluciones).
$productos = Db::all('SELECT p.id, p.sku, p.nombre, p.costo, p.stock_actual, p.stock_minimo, p.estado FROM productos p'
    . ($esEntrada ? ' WHERE p.estado = 1' : '') . ' ORDER BY p.nombre');
$tiposSql = "'" . implode("','", array_keys($tipos)) . "'";
$recientes = Db::all("SELECT m.id, m.creado_en, m.tipo, m.sentido, m.cantidad, m.stock_anterior, m.stock_nuevo, m.costo_unitario, m.total,
        m.observacion, p.sku, p.nombre, us.nombre usuario
    FROM movimientos m JOIN productos p ON p.id = m.producto_id JOIN usuarios us ON us.id = m.usuario_id
    WHERE m.tipo IN ($tiposSql) ORDER BY m.id DESC LIMIT 12");

view('inventario/movimiento', [
    'tituloPagina' => $esEntrada ? 'Entrada de mercancía' : 'Salidas y ajustes de inventario',
    'subtitulo' => $esEntrada ? 'Inventario · Registro de compra o recepción' : 'Inventario · Pérdida, daño, devolución o ajuste',
    'esEntrada' => $esEntrada, 'ruta' => $ruta, 'tipos' => $tipos, 'form' => $form, 'errores' => $errores,
    'productos' => $productos, 'recientes' => $recientes, 'puede' => $puede, 'puedeCosto' => $puedeCosto,
]);
