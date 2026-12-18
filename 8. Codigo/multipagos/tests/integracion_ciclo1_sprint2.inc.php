<?php
/**
 * Pruebas de integración del ciclo de pruebas 1 del Sprint 2 (El Contratante, 14/12/2026).
 * Se incluyen desde tests/integracion.php después de los ajustes del 25/11: reutilizan
 * $admin, $cajero, $enviar, $tipoId, $platId y $ultimaTra. Las transacciones y ventas que
 * crean son de las cuentas qa_* y las retira tests/limpiar_qa.php.
 */
$sufCp = date('His') . random_int(10, 99);

Prueba::grupo('Ciclo de pruebas 1 del Sprint 2 · Servicios');
Prueba::caso('PI-CP-01', 'Plataformas parametrizables: listado, palabra clave y tipos que muestra', function () use ($admin) {
    $admin->get('index.php?r=parametrizacion/plataformas');
    igual(200, $admin->estado);
    contiene('PUNTORED', $admin->cuerpo);
    $admin->get('index.php?r=parametrizacion/plataformas&a=nuevo');
    $admin->post('index.php?r=parametrizacion/plataformas&a=nuevo', $admin->tokens('a=nuevo') + ['nombre' => '', 'palabra_clave' => 'x', 'orden' => '10', 'estado' => '1']);
    contiene('El nombre', $admin->cuerpo);
});
Prueba::caso('PI-CP-02', 'Registro: el tipo debe contener la palabra clave de la plataforma elegida', function () use ($admin, $enviar, $tipoId, $platId, $ultimaTra) {
    $admin->get('index.php?r=servicios/transacciones');
    contiene('data-filtrar="tipo_id"', $admin->cuerpo);
    contiene('data-claves="PUNTORED"', $admin->cuerpo);
    $enviar($admin, 'servicios/transacciones', ['tipo_id' => $tipoId('Bancos Ptm'), 'plataforma_id' => $platId('Puntored'), 'valor' => '50.000']);
    contiene('no corresponde a la plataforma Puntored', $admin->cuerpo);
    $enviar($admin, 'servicios/transacciones', ['tipo_id' => $tipoId('Bancos Puntored'), 'plataforma_id' => $platId('Puntored'), 'valor' => '51.237', 'confirmar_duplicado' => '1']);
    igual(51237, (int) $ultimaTra()['valor_transaccion']);
});
Prueba::caso('PI-CP-03', 'Editar transacción: solo Administrador, con motivo; recalcula el servicio, cuadra el resumen y queda en la bitácora', function () use ($admin, $cajero, $tipoId, $platId, $ultimaTra) {
    $t = $ultimaTra();
    $admin->get('index.php?r=servicios/transacciones&a=datos&bloque=0');
    contiene('"t":"acciones"', $admin->cuerpo);
    $cajero->get('index.php?r=servicios/transacciones&a=datos&bloque=0');
    no_contiene('"t":"acciones"', $cajero->cuerpo);
    $cajero->get('index.php?r=servicios/transacciones&a=editar&id=' . $t['id']);
    igual(403, $cajero->estado);
    $ruta = 'index.php?r=servicios/transacciones&a=editar&id=' . $t['id'];
    $admin->get($ruta);
    $admin->post($ruta, $admin->tokens('a=editar') + ['tipo_id' => $tipoId('Bancos Ptm'), 'plataforma_id' => $platId('PTM'), 'valor' => '450.000', 'motivo' => '']);
    contiene('Escriba el motivo', $admin->cuerpo);
    $admin->post($ruta, $admin->tokens('a=editar') + ['tipo_id' => $tipoId('Bancos Ptm'), 'plataforma_id' => $platId('PTM'), 'valor' => '450.000', 'motivo' => 'Plataforma equivocada (QA)']);
    $t2 = Db::one('SELECT * FROM transacciones WHERE id = ?', [$t['id']]);
    igual((int) $platId('PTM'), (int) $t2['plataforma_id']);
    igual(1500, (int) $t2['valor_servicio']);
    $x = Db::one('SELECT (SELECT COUNT(*) FROM transacciones WHERE estado = 1) a, (SELECT SUM(n) FROM resumen_transacciones) b');
    igual((string) $x['a'], (string) $x['b']);
    contiene('Plataforma equivocada (QA)', (string) Db::val("SELECT detalle FROM bitacora WHERE entidad = 'transaccion' AND entidad_id = ? AND accion = 'editar' ORDER BY id DESC LIMIT 1", [$t['id']]));
});
Prueba::caso('PI-CP-04', 'Servicio de tipo «Otro» (precio opcional desde el ciclo 2) disponible en Otros servicios', function () use ($admin, $sufCp) {
    $nombre = 'QA Otro ' . $sufCp;
    $admin->get('index.php?r=parametrizacion/servicios&a=nuevo');
    $admin->post('index.php?r=parametrizacion/servicios&a=nuevo', $admin->tokens('a=nuevo') + ['nombre' => $nombre, 'tipo' => 'Otro', 'precio_unitario' => '0', 'estado' => '1', 'descripcion' => '']);
    $id = (int) Db::val('SELECT id FROM servicios WHERE nombre = ? AND tipo = ?', [$nombre, 'Otro']);
    afirmar($id > 0, 'no se creó el servicio Otro');
    $admin->get('index.php?r=servicios/otros');
    contiene($nombre, $admin->cuerpo);
    Db::exec('DELETE FROM servicios WHERE id = ?', [$id]);
});
Prueba::caso('PI-CP-05', 'Historiales con botón Limpiar', function () use ($admin) {
    foreach (['servicios/transacciones', 'servicios/otros', 'productos/ventas'] as $r) {
        $admin->get('index.php?r=' . $r . '&a=historial');
        contiene('>Limpiar</a>', $admin->cuerpo, $r);
    }
});

Prueba::grupo('Ciclo de pruebas 1 del Sprint 2 · Productos');
Prueba::caso('PI-CP-06', 'Historial de ventas: categoría con selección múltiple', function () use ($admin) {
    $c = array_column(Db::all('SELECT id FROM categorias ORDER BY id LIMIT 2'), 'id');
    $admin->get('index.php?r=productos/ventas&a=historial&categoria=' . implode(',', $c));
    igual(200, $admin->estado);
    contiene('data-varios="' . implode(',', $c) . '"', $admin->cuerpo);
});
Prueba::caso('PI-CP-07', 'Editar venta: solo Administrador; ajusta el stock al subir, bajar o cambiar de artículo y cuadra el kárdex', function () use ($admin, $cajero, $enviar) {
    list($A, $B) = Db::all('SELECT id, precio FROM productos WHERE estado = 1 AND stock_actual >= 20 ORDER BY id LIMIT 2');
    $stock = function ($id) { return (int) Db::val('SELECT stock_actual FROM productos WHERE id = ?', [$id]); };
    $sA = $stock($A['id']); $sB = $stock($B['id']);
    $enviar($admin, 'productos/ventas', ['producto_id' => $A['id'], 'cantidad' => '3', 'confirmar_duplicado' => '1']);
    $v = Db::one('SELECT * FROM ventas WHERE producto_id = ? ORDER BY id DESC LIMIT 1', [$A['id']]);
    $cajero->get('index.php?r=productos/ventas&a=editar&id=' . $v['id']);
    igual(403, $cajero->estado);
    $editar = function ($prod, $cant) use ($admin, $v) {
        $ruta = 'index.php?r=productos/ventas&a=editar&id=' . $v['id'];
        $admin->get($ruta);
        $admin->post($ruta, $admin->tokens('a=editar') + ['producto_id' => $prod, 'cantidad' => (string) $cant, 'motivo' => 'Corrección de prueba (QA)']);
    };
    $editar($A['id'], 5);
    igual($sA - 5, $stock($A['id']), 'sube a 5');
    $editar($A['id'], 2);
    igual($sA - 2, $stock($A['id']), 'baja a 2');
    $editar($B['id'], 4);
    igual($sA, $stock($A['id']), 'devuelve A');
    igual($sB - 4, $stock($B['id']), 'descuenta B');
    igual(4 * (int) $B['precio'], (int) Db::val('SELECT valor_total FROM ventas WHERE id = ?', [$v['id']]));
    $editar($B['id'], $sB + 500);
    contiene('supera las existencias', $admin->cuerpo);
    foreach ([$A['id'], $B['id']] as $p) {
        igual($stock($p), (int) Db::val('SELECT stock_inicial FROM productos WHERE id = ?', [$p]) + (int) Db::val('SELECT COALESCE(SUM(sentido * cantidad), 0) FROM movimientos WHERE producto_id = ? AND estado = 1', [$p]), 'kárdex ' . $p);
    }
    $x = Db::one('SELECT (SELECT SUM(cantidad) FROM ventas WHERE estado = 1) a, (SELECT SUM(cantidad) FROM resumen_ventas) b');
    igual((string) $x['a'], (string) $x['b']);
});
