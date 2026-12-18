<?php
/**
 * Pruebas de integración del ciclo de pruebas 2 del Sprint 2 (El Contratante, 17/12/2026).
 * Se incluyen desde tests/integracion.php: reutilizan $admin, $cajero, $enviar, $tipoId, $platId y $ultimaTra.
 * Lo que crean (servicio «QA Libre …») lo retiran ellas mismas; las operaciones de las cuentas qa_*
 * las retira tests/limpiar_qa.php.
 */
$sufC2 = date('His') . random_int(10, 99);
$kardexCuadra = function ($p) {
    return (int) Db::val('SELECT stock_actual FROM productos WHERE id = ?', [$p]) === (int) Db::val('SELECT stock_inicial FROM productos WHERE id = ?', [$p])
        + (int) Db::val('SELECT COALESCE(SUM(sentido * cantidad), 0) FROM movimientos WHERE producto_id = ? AND estado = 1', [$p]);
};
$estado = function (Cliente $c, $ruta, $id, $motivo) {
    $url = 'index.php?r=' . $ruta . '&a=estado&id=' . $id;
    $c->get($url);
    return $c->post($url, $c->tokens('a=estado') + ['motivo' => $motivo]);
};

Prueba::grupo('Ciclo de pruebas 2 del Sprint 2 · Servicios');
Prueba::caso('PI-C2-01', 'Plataforma sin palabra clave: solo admite los tipos que no son de ninguna otra plataforma', function () use ($admin, $enviar, $tipoId, $platId) {
    $enviar($admin, 'servicios/transacciones', ['tipo_id' => $tipoId('Bancos Ptm'), 'plataforma_id' => $platId('Tu dinero'), 'valor' => '30.000']);
    contiene('no corresponde a la plataforma Tu dinero', $admin->cuerpo);
    $admin->get('index.php?r=servicios/transacciones');
    contiene('data-todas-claves="', $admin->cuerpo);
});
Prueba::caso('PI-C2-02', 'Servicio «Otro» sin precio: el valor unitario se digita (obligatorio) y el total = cantidad × unitario', function () use ($admin, $sufC2, $enviar) {
    $nombre = 'QA Libre ' . $sufC2;
    $admin->get('index.php?r=parametrizacion/servicios&a=nuevo');
    $admin->post('index.php?r=parametrizacion/servicios&a=nuevo', $admin->tokens('a=nuevo') + ['nombre' => $nombre, 'tipo' => 'Otro', 'precio_unitario' => '', 'estado' => '1', 'descripcion' => '']);
    $sid = (int) Db::val('SELECT id FROM servicios WHERE nombre = ?', [$nombre]);
    afirmar($sid > 0, 'el servicio Otro sin precio debe crearse');
    $admin->get('index.php?r=servicios/otros');
    contiene('data-libre="1"', $admin->cuerpo);
    $enviar($admin, 'servicios/otros', ['servicio_id' => $sid, 'cantidad' => '2', 'valor_unitario' => '']);
    contiene('Digite el valor unitario', $admin->cuerpo);
    $enviar($admin, 'servicios/otros', ['servicio_id' => $sid, 'cantidad' => '2', 'valor_unitario' => '150.000', 'confirmar_duplicado' => '1']);
    $v = Db::one('SELECT * FROM ventas_servicios WHERE servicio_id = ? ORDER BY id DESC LIMIT 1', [$sid]);
    igual(150000, (int) $v['valor_unitario']);
    igual(300000, (int) $v['valor_total']);
    $GLOBALS['qaOtroId'] = $v['id'];
    $GLOBALS['qaServLibre'] = $sid;
});
Prueba::caso('PI-C2-03', 'Editar y anular otros servicios: solo Administrador; la anulación resta del resumen y se puede habilitar', function () use ($admin, $cajero, $estado) {
    $id = $GLOBALS['qaOtroId'];
    $cajero->get('index.php?r=servicios/otros&a=editar&id=' . $id);
    igual(403, $cajero->estado);
    $cajero->get('index.php?r=servicios/otros&a=estado&id=' . $id);
    igual(403, $cajero->estado);
    $ruta = 'index.php?r=servicios/otros&a=editar&id=' . $id;
    $admin->get($ruta);
    $admin->post($ruta, $admin->tokens('a=editar') + ['servicio_id' => $GLOBALS['qaServLibre'], 'cantidad' => '3', 'valor_unitario' => '100.000', 'motivo' => 'Eran tres asesorías (QA)']);
    igual(300000, (int) Db::val('SELECT valor_total FROM ventas_servicios WHERE id = ?', [$id]));
    $v = Db::one('SELECT fecha, servicio_id FROM ventas_servicios WHERE id = ?', [$id]);
    $tot = function () use ($v) { return (int) Db::val('SELECT COALESCE(SUM(total), 0) FROM resumen_otros WHERE fecha = ? AND servicio_id = ?', [$v['fecha'], $v['servicio_id']]); };
    $antes = $tot();
    $estado($admin, 'servicios/otros', $id, '');
    contiene('Escriba el motivo', $admin->cuerpo);
    $estado($admin, 'servicios/otros', $id, 'Registrado por error (QA)');
    igual(0, (int) Db::val('SELECT estado FROM ventas_servicios WHERE id = ?', [$id]));
    igual($antes - 300000, $tot());
    $estado($admin, 'servicios/otros', $id, 'Se anuló por error (QA)');
    igual(1, (int) Db::val('SELECT estado FROM ventas_servicios WHERE id = ?', [$id]));
    igual($antes, $tot());
    contiene('Registrado por error (QA)', (string) Db::val("SELECT detalle FROM bitacora WHERE entidad = 'otro_servicio' AND entidad_id = ? AND accion = 'anular' ORDER BY id DESC LIMIT 1", [$id]));
});
Prueba::caso('PI-C2-04', 'Anular una transacción: deja de sumar (resumen y total del día) y no se puede editar mientras esté anulada', function () use ($admin, $enviar, $tipoId, $platId, $ultimaTra, $estado) {
    $enviar($admin, 'servicios/transacciones', ['tipo_id' => $tipoId('Bancos Puntored'), 'plataforma_id' => $platId('Puntored'), 'valor' => '77.321', 'confirmar_duplicado' => '1']);
    $t = $ultimaTra();
    $n = function () { return (int) Db::val('SELECT COALESCE(SUM(n), 0) FROM resumen_transacciones'); };
    $antes = $n();
    $estado($admin, 'servicios/transacciones', $t['id'], 'Registrada por error (QA)');
    igual($antes - 1, $n());
    $admin->get('index.php?r=servicios/transacciones&a=editar&id=' . $t['id']);
    igual(409, $admin->estado);
    $admin->get('index.php?r=servicios/transacciones&a=datos&bloque=0');
    contiene('"v":"Anulada"', $admin->cuerpo);
});

Prueba::grupo('Ciclo de pruebas 2 del Sprint 2 · Productos e inventario');
Prueba::caso('PI-C2-05', 'Anular una venta devuelve las unidades al stock; habilitarla las saca de nuevo; el kárdex cuadra', function () use ($admin, $cajero, $enviar, $estado, $kardexCuadra) {
    $p = Db::one('SELECT id, stock_actual FROM productos WHERE estado = 1 AND stock_actual >= 10 ORDER BY id LIMIT 1');
    $enviar($admin, 'productos/ventas', ['producto_id' => $p['id'], 'cantidad' => '4', 'confirmar_duplicado' => '1']);
    $v = Db::one('SELECT * FROM ventas WHERE producto_id = ? ORDER BY id DESC LIMIT 1', [$p['id']]);
    $stock = function () use ($p) { return (int) Db::val('SELECT stock_actual FROM productos WHERE id = ?', [$p['id']]); };
    igual((int) $p['stock_actual'] - 4, $stock());
    $cajero->get('index.php?r=productos/ventas&a=estado&id=' . $v['id']);
    igual(403, $cajero->estado);
    $estado($admin, 'productos/ventas', $v['id'], 'Venta registrada por error (QA)');
    igual(0, (int) Db::val('SELECT estado FROM ventas WHERE id = ?', [$v['id']]));
    igual((int) $p['stock_actual'], $stock(), 'las unidades vuelven');
    $estado($admin, 'productos/ventas', $v['id'], 'Sí era una venta (QA)');
    igual((int) $p['stock_actual'] - 4, $stock(), 'salen de nuevo');
    afirmar($kardexCuadra($p['id']), 'kárdex');
    $x = Db::one('SELECT (SELECT SUM(cantidad) FROM ventas WHERE estado = 1) a, (SELECT SUM(cantidad) FROM resumen_ventas) b');
    igual((string) $x['a'], (string) $x['b']);
});
Prueba::caso('PI-C2-06', 'Movimientos: el Administrador corrige la cantidad o anula; el stock se ajusta; los de venta no se tocan aquí', function () use ($admin, $cajero, $estado, $kardexCuadra) {
    $p = Db::one('SELECT id, stock_actual FROM productos WHERE estado = 1 ORDER BY id LIMIT 1');
    $admin->get('index.php?r=inventario/entradas');
    $admin->post('index.php?r=inventario/entradas', $admin->tokens('data-operacion') + ['tipo' => 'compra', 'producto_id' => $p['id'], 'cantidad' => '50',
        'costo' => '1.000', 'observacion' => 'Compra QA', 'confirmar_duplicado' => '1']);
    $m = Db::one("SELECT * FROM movimientos WHERE producto_id = ? AND tipo = 'compra' ORDER BY id DESC LIMIT 1", [$p['id']]);
    afirmar($m && (int) $m['cantidad'] === 50, 'entrada de 50');
    $stock = function () use ($p) { return (int) Db::val('SELECT stock_actual FROM productos WHERE id = ?', [$p['id']]); };
    $s0 = $stock();
    $cajero->get('index.php?r=inventario/movimientos&a=editar&id=' . $m['id']);
    igual(403, $cajero->estado);
    $ruta = 'index.php?r=inventario/movimientos&a=editar&id=' . $m['id'];
    $admin->get($ruta);
    $admin->post($ruta, $admin->tokens('a=editar') + ['cantidad' => '5', 'costo_unitario' => '1.000', 'observacion' => 'Compra QA', 'motivo' => 'Eran 5 y no 50 (QA)']);
    igual($s0 - 45, $stock(), 'corrige 50 → 5');
    $estado($admin, 'inventario/movimientos', $m['id'], 'Entrada duplicada (QA)');
    igual($s0 - 50, $stock(), 'anulado: se deshace la entrada');
    igual(0, (int) Db::val('SELECT estado FROM movimientos WHERE id = ?', [$m['id']]));
    afirmar($kardexCuadra($p['id']), 'kárdex');
    $venta = Db::val("SELECT id FROM movimientos WHERE tipo = 'venta' ORDER BY id DESC LIMIT 1");
    if ($venta) {
        $admin->get('index.php?r=inventario/movimientos&a=editar&id=' . $venta);
        igual(409, $admin->estado);
    }
    $admin->get('index.php?r=inventario/existencias');
    contiene('Salida / ajuste', $admin->cuerpo);
    Db::exec('DELETE FROM servicios WHERE id = ? AND NOT EXISTS (SELECT 1 FROM ventas_servicios WHERE servicio_id = ?)', [$GLOBALS['qaServLibre'], $GLOBALS['qaServLibre']]);
});
