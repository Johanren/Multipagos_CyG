<?php
/**
 * Pruebas de integración y seguridad del Sprint 2 (HTTP contra el servidor real).
 * Se incluyen desde tests/integracion.php. Usan productos y servicios propios
 * (categoría «Pruebas QA», código QAP) para no tocar el inventario real; los
 * registros quedan a nombre de las cuentas qa_* y se retiran con
 * tests/limpiar_qa.php (solo DEV/UAT).
 */

// --------------------------------------------------------------------- utilidades
$idQaAdmin = (int) Db::val("SELECT id FROM usuarios WHERE usuario = 'qa_admin'");
$catQA = (int) Db::val("SELECT id FROM categorias WHERE codigo = 'QAP'");
if (!$catQA) {
    $catQA = Db::insert("INSERT INTO categorias (codigo, nombre, descripcion, estado) VALUES ('QAP', 'Pruebas QA', 'Productos de las pruebas automáticas (no vender)', 1)");
}
Db::exec('UPDATE categorias SET estado = 1 WHERE id = ?', [$catQA]);

/** Producto de prueba en la categoría QAP. Devuelve el id. */
$prodQA = function ($stock, $costo = 3000, $precio = 6000, $minimo = 5, $estado = 1) use ($catQA, $idQaAdmin, $sufijo) {
    static $n = 0;
    $n++;
    return Db::tx(function () use ($catQA, $idQaAdmin, $sufijo, $n, $stock, $costo, $precio, $minimo, $estado) {
        $sku = Catalogo::siguienteSku($catQA);
        return Db::insert('INSERT INTO productos (sku, nombre, categoria_id, costo, precio, stock_inicial, stock_actual, stock_minimo, estado, creado_por)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [$sku, 'QA S2 ' . $sufijo . ' n' . $n, $catQA, $costo, $precio, $stock, $stock, $minimo, $estado, $idQaAdmin]);
    });
};
$stock = function ($id) { return (int) Db::val('SELECT stock_actual FROM productos WHERE id = ?', [$id]); };
/** Envía el formulario operativo de $ruta (lee los tokens del propio formulario). */
$enviar = function (Cliente $c, $ruta, array $datos) {
    $c->get('index.php?r=' . $ruta);
    return $c->post('index.php?r=' . $ruta, $c->tokens('data-operacion') + $datos);
};
$tipoId = function ($nombre) { return (string) Db::val('SELECT id FROM tipos_transaccion WHERE nombre = ?', [$nombre]); };
$platId = function ($nombre) { return (string) Db::val('SELECT id FROM plataformas WHERE nombre = ?', [$nombre]); };
$ultimaTra = function () use ($idQaAdmin) { return Db::one('SELECT * FROM transacciones WHERE usuario_id = ? ORDER BY id DESC LIMIT 1', [$idQaAdmin]); };
$contar = function ($tabla) { return (int) Db::val('SELECT COUNT(*) FROM ' . $tabla); };
// Cada valor de transacción de esta corrida es distinto para no chocar con la regla de duplicados
$base = 10000 + (int) date('s') * 7;

// ============================================================ transacciones
Prueba::grupo('Sprint 2 · Transacciones financieras (RF-SER-TRA / RN-SER)');
Prueba::caso('PI-TR-01', 'CA-04 a 07 y CA-17: el servidor calcula $1.000 / $1.500 / $2.000 / $3.000 / $0', function () use ($admin, $enviar, $tipoId, $platId, $ultimaTra, $base) {
    $casos = [[10000, 1000], [400000, 1500], [600000, 2000], [800000, 3000], [5000, 0], [1000000, 3000]];
    // Solo tipos activos que cobran por la tabla de rangos (recargas, apuestas, giros y SOAT tienen regla propia)
    // ...y de la plataforma Puntored (palabra clave PUNTORED, ciclo de pruebas 1 del Sprint 2)
    $tipos = array_column(Db::all("SELECT id FROM tipos_transaccion WHERE estado = 1 AND regla = 'rangos' AND nombre LIKE '%Puntored%'"), 'id');
    foreach ($casos as $c) {
        // Valor y tipo al azar dentro del mismo rango: así una corrida repetida no choca con la regla de duplicados
        $valor = $c[0] === 1000000 ? 1000000 : $c[0] + random_int(0, 999);
        $enviar($admin, 'servicios/transacciones', ['tipo_id' => (string) $tipos[array_rand($tipos)], 'plataforma_id' => $platId('Puntored'),
            'valor' => number_format($valor, 0, '', '.')]);
        contiene('registrada. Valor del servicio: ' . money($c[1]), $admin->cuerpo, 'valor ' . $valor);
        $t = $ultimaTra();
        igual($valor, (int) $t['valor_transaccion']);
        igual($c[1], (int) $t['valor_servicio'], 'servicio para ' . $valor);
    }
});
Prueba::caso('PI-TR-02', 'CA-18 / RN-SER-06: más de $1.000.000 muestra la alerta y no registra', function () use ($admin, $enviar, $tipoId, $platId, $contar) {
    $antes = $contar('transacciones');
    $enviar($admin, 'servicios/transacciones', ['tipo_id' => $tipoId('Bancos Ptm'), 'plataforma_id' => $platId('PTM'), 'valor' => '1.000.001']);
    contiene('El valor máximo de transacción es de $1.000.000', $admin->cuerpo);
    igual($antes, $contar('transacciones'));
});
Prueba::caso('PI-TR-03', 'RN-GEN-01: el valor del servicio enviado por el navegador se ignora', function () use ($admin, $enviar, $tipoId, $platId, $ultimaTra, $base) {
    $enviar($admin, 'servicios/transacciones', ['tipo_id' => $tipoId('Bancos Practi'), 'plataforma_id' => $platId('Practi'), 'valor' => (string) (20000 + random_int(0, 370000)),
        'valor_servicio' => '999999', 'fecha' => '2020-01-01', 'usuario_id' => '1']);
    $t = $ultimaTra();
    igual(1000, (int) $t['valor_servicio']);
    igual(date('Y-m-d'), $t['fecha']);
});
Prueba::caso('PI-TR-04', 'Validaciones: tipo y plataforma obligatorios; texto, negativos y decimales rechazados', function () use ($admin, $enviar, $tipoId, $platId, $contar) {
    $antes = $contar('transacciones');
    $enviar($admin, 'servicios/transacciones', ['tipo_id' => '', 'plataforma_id' => '', 'valor' => '50000']);
    contiene('Seleccione el tipo de transacción', $admin->cuerpo);
    contiene('Seleccione la plataforma', $admin->cuerpo);
    foreach (['abc', '-5000', '10.000,50', '0'] as $v) {
        $enviar($admin, 'servicios/transacciones', ['tipo_id' => $tipoId('Otros'), 'plataforma_id' => $platId('Tu dinero'), 'valor' => $v]);
        afirmar(strpos($admin->cuerpo, 'Ingrese el valor') !== false, 'valor «' . $v . '» no fue rechazado');
    }
    $enviar($admin, 'servicios/transacciones', ['tipo_id' => '99999', 'plataforma_id' => '99', 'valor' => '50000']);
    contiene('Seleccione el tipo de transacción', $admin->cuerpo);
    igual($antes, $contar('transacciones'));
});
Prueba::caso('PI-TR-05', 'CA-16 / PD-03: operación idéntica se detecta y pide confirmación; confirmada se registra', function () use ($admin, $enviar, $tipoId, $platId, $contar, $base) {
    $d = ['tipo_id' => $tipoId('Giro Venezuela'), 'plataforma_id' => $platId('Tu dinero'), 'valor' => (string) ($base + 250000)];
    $enviar($admin, 'servicios/transacciones', $d);
    $antes = $contar('transacciones');
    $enviar($admin, 'servicios/transacciones', $d);
    contiene('Ya registró una operación idéntica', $admin->cuerpo);
    contiene('name="confirmar_duplicado"', $admin->cuerpo);
    igual($antes, $contar('transacciones'), 'El duplicado no debe guardarse sin confirmación');
    $enviar($admin, 'servicios/transacciones', $d + ['confirmar_duplicado' => '1']);
    igual($antes + 1, $contar('transacciones'));
    afirmar((int) Db::val("SELECT COUNT(*) FROM bitacora WHERE accion = 'duplicado_confirmado' AND entidad = 'transaccion' AND creado_en >= NOW() - INTERVAL 1 MINUTE") > 0);
});
Prueba::caso('PI-TR-06', 'RF-SER-TRA-06: el total del día es la suma de los valores de servicio de hoy', function () use ($admin) {
    $admin->get('index.php?r=servicios/transacciones');
    $total = (int) Db::val('SELECT COALESCE(SUM(valor_servicio), 0) FROM transacciones WHERE fecha = ?', [date('Y-m-d')]);
    contiene('value="' . numero($total) . '" readonly', $admin->cuerpo);
    contiene('Servicio <b>' . money($total) . '</b>', $admin->cuerpo);
});
Prueba::caso('PI-TR-07', 'Historial por fecha, tipo y plataforma; bloques de máximo 100', function () use ($admin, $tipoId, $platId) {
    $hoy = date('Y-m-d');
    $admin->get('index.php?r=servicios/transacciones&a=historial&desde=' . $hoy . '&hasta=' . $hoy);
    igual(200, $admin->estado);
    contiene('Valor de servicios', $admin->cuerpo);
    $admin->get('index.php?r=servicios/transacciones&a=datos&bloque=0&desde=' . $hoy . '&hasta=' . $hoy . '&tipo=' . $tipoId('Giro Venezuela') . '&plataforma=' . $platId('Tu dinero'));
    $j = json_decode($admin->cuerpo, true);
    afirmar(is_array($j) && $j['total'] >= 2, 'El filtro no devolvió las transacciones de Giro Venezuela');
    foreach ($j['filas'] as $f) {
        igual('Giro Venezuela', $f['d'][2]['v']);
        igual('Tu dinero', $f['d'][3]['v']);
    }
    $admin->get('index.php?r=servicios/transacciones&a=datos&bloque=0&desde=2000-01-01&hasta=' . $hoy);
    $j = json_decode($admin->cuerpo, true);
    afirmar(is_array($j) && count($j['filas']) <= 100, 'El bloque no es JSON válido o trae más de 100');
});

// ============================================================ otros servicios
Prueba::grupo('Sprint 2 · Otros servicios (RF-SER-OTR)');
$servQA = Db::insert("INSERT INTO servicios (nombre, tipo, precio_unitario, descripcion, creado_por) VALUES (?, 'Papelería', 500, 'Servicio de pruebas QA', ?)",
    ['Copia QA ' . $sufijo, $idQaAdmin]);
Prueba::caso('PI-OT-01', 'CA-08: cantidad 3 × unitario $500 = total $1.500; el unitario sale de la parametrización', function () use ($admin, $enviar, $servQA, $idQaAdmin) {
    $enviar($admin, 'servicios/otros', ['servicio_id' => (string) $servQA, 'cantidad' => '3', 'valor_unitario' => '1', 'valor_total' => '1']);
    contiene('× 3 = $1.500', $admin->cuerpo);
    $v = Db::one('SELECT * FROM ventas_servicios WHERE usuario_id = ? ORDER BY id DESC LIMIT 1', [$idQaAdmin]);
    igual(500, (int) $v['valor_unitario']);
    igual(1500, (int) $v['valor_total']);
});
Prueba::caso('PI-OT-02', 'Cantidad 0, texto o negativa se rechaza; servicio inactivo o de billetera no se acepta', function () use ($admin, $enviar, $servQA, $contar) {
    $antes = $contar('ventas_servicios');
    foreach (['0', 'abc', '-2', '1.5'] as $c) {
        $enviar($admin, 'servicios/otros', ['servicio_id' => (string) $servQA, 'cantidad' => $c]);
        afirmar(strpos($admin->cuerpo, 'La cantidad debe') !== false, 'cantidad «' . $c . '» no fue rechazada');
    }
    $billetera = (string) Db::val("SELECT id FROM servicios WHERE tipo = 'Billetera' LIMIT 1");
    $enviar($admin, 'servicios/otros', ['servicio_id' => $billetera, 'cantidad' => '1']);
    contiene('Seleccione un servicio activo de papelería', $admin->cuerpo);
    Db::exec('UPDATE servicios SET estado = 0 WHERE id = ?', [$servQA]);
    $enviar($admin, 'servicios/otros', ['servicio_id' => (string) $servQA, 'cantidad' => '1']);
    contiene('Seleccione un servicio activo de papelería', $admin->cuerpo);
    Db::exec('UPDATE servicios SET estado = 1 WHERE id = ?', [$servQA]);
    igual($antes, $contar('ventas_servicios'));
});
Prueba::caso('PI-OT-03', 'Un cambio de precio en parametrización aplica a las ventas siguientes, no a las ya registradas', function () use ($admin, $enviar, $servQA, $idQaAdmin) {
    Db::exec('UPDATE servicios SET precio_unitario = 700 WHERE id = ?', [$servQA]);
    $enviar($admin, 'servicios/otros', ['servicio_id' => (string) $servQA, 'cantidad' => '2']);
    $filas = Db::all('SELECT valor_unitario FROM ventas_servicios WHERE usuario_id = ? AND servicio_id = ? ORDER BY id', [$idQaAdmin, $servQA]);
    igual(500, (int) $filas[0]['valor_unitario']);
    igual(700, (int) end($filas)['valor_unitario']);
});

// ============================================================ venta de artículos
Prueba::grupo('Sprint 2 · Venta de artículos integrada con inventario (RF-PRO-VTA / RN-INV)');
$pVenta = $prodQA(20, 3000, 6000, 5);
Prueba::caso('PI-VE-01', 'CA-09: vender 2 con stock 20 deja 18; venta y salida de inventario asociadas', function () use ($cajero, $enviar, $pVenta, $stock) {
    $enviar($cajero, 'productos/ventas', ['producto_id' => (string) $pVenta, 'cantidad' => '2', 'precio' => '1', 'valor_total' => '1']);
    contiene('Stock: 20 → 18', $cajero->cuerpo);
    igual(18, $stock($pVenta));
    $v = Db::one('SELECT * FROM ventas WHERE producto_id = ? ORDER BY id DESC LIMIT 1', [$pVenta]);
    igual(12000, (int) $v['valor_total'], 'El precio debe ser el parametrizado ($6.000), no el enviado');
    $m = Db::one('SELECT * FROM movimientos WHERE venta_id = ?', [$v['id']]);
    igual('venta', $m['tipo']);
    igual(2, (int) $m['cantidad']);
});
Prueba::caso('PI-VE-02', 'CA-10: vender más que el stock se bloquea e informa el disponible', function () use ($cajero, $enviar, $pVenta, $stock, $contar) {
    $antes = $contar('ventas');
    $enviar($cajero, 'productos/ventas', ['producto_id' => (string) $pVenta, 'cantidad' => '19']);
    contiene('Cantidad superior al stock. No se permite confirmar. Existencias disponibles: 18', $cajero->cuerpo);
    igual(18, $stock($pVenta));
    igual($antes, $contar('ventas'));
});
Prueba::caso('PI-VE-03', 'RF-PRO-VTA-03: cantidad 0 no se puede confirmar', function () use ($cajero, $enviar, $pVenta, $contar) {
    $antes = $contar('ventas');
    $enviar($cajero, 'productos/ventas', ['producto_id' => (string) $pVenta, 'cantidad' => '0']);
    contiene('mayor que cero', $cajero->cuerpo);
    igual($antes, $contar('ventas'));
});
Prueba::caso('PI-VE-04', 'RN-INV-10: un producto inactivo no aparece ni se puede vender', function () use ($cajero, $enviar, $prodQA, $stock) {
    $p = $prodQA(10, 3000, 6000, 1, 0);
    $cajero->get('index.php?r=productos/ventas');
    no_contiene('value="' . $p . '" data-precio', $cajero->cuerpo);
    $enviar($cajero, 'productos/ventas', ['producto_id' => (string) $p, 'cantidad' => '1']);
    contiene('inactivo', $cajero->cuerpo);
    igual(10, $stock($p));
});
Prueba::caso('PI-VE-05', 'CA-12 / RN-INV-04: si la venta deja el stock en el mínimo, avisa reposición', function () use ($cajero, $enviar, $prodQA) {
    $p = $prodQA(6, 3000, 6000, 5);
    $enviar($cajero, 'productos/ventas', ['producto_id' => (string) $p, 'cantidad' => '1']);
    contiene('Alerta de reposición', $cajero->cuerpo);
});
Prueba::caso('PI-VE-06', 'Tras la primera venta, editar el producto ya no cambia su stock (solo por movimientos)', function () use ($admin, $pVenta, $stock, $catQA) {
    $p = Db::one('SELECT * FROM productos WHERE id = ?', [$pVenta]);
    $admin->get('index.php?r=parametrizacion/productos&a=editar&id=' . $pVenta);
    afirmar(preg_match('/name="stock_inicial"[^>]*readonly/', $admin->cuerpo) === 1, 'El stock inicial debe quedar de solo lectura');
    contiene('Ya tiene movimientos', $admin->cuerpo);
    $admin->post('index.php?r=parametrizacion/productos&a=editar&id=' . $pVenta, $admin->tokens('a=editar') + ['nombre' => $p['nombre'], 'categoria_id' => (string) $catQA,
        'costo' => '3000', 'precio' => '6000', 'stock_inicial' => '500', 'stock_actual' => '500', 'stock_minimo' => '5', 'estado' => '1']);
    igual(18, $stock($pVenta));
});
Prueba::caso('PI-VE-07', 'Historial de ventas por fecha y artículo con total', function () use ($admin, $pVenta) {
    $sku = Db::val('SELECT sku FROM productos WHERE id = ?', [$pVenta]);
    $admin->get('index.php?r=productos/ventas&a=historial&q=' . rawurlencode($sku));
    igual(200, $admin->estado);
    contiene($sku, $admin->cuerpo);
    contiene('$12.000', $admin->cuerpo);
});

// ============================================================ inventario
Prueba::grupo('Sprint 2 · Inventario: entradas, salidas, ajustes y existencias (RF-INV)');
$pInv = $prodQA(20, 3000, 6000, 5);
Prueba::caso('PI-IV-01', 'CA-11: entrada de 10 a stock 20 deja 30; total = 10 × $3.000', function () use ($admin, $enviar, $pInv, $stock) {
    $enviar($admin, 'inventario/entradas', ['tipo' => 'compra', 'producto_id' => (string) $pInv, 'cantidad' => '10', 'costo' => '3.000', 'observacion' => 'Factura QA-1']);
    contiene('Stock: 20 → 30', $admin->cuerpo);
    igual(30, $stock($pInv));
    igual(30000, (int) Db::val('SELECT total FROM movimientos WHERE producto_id = ? ORDER BY id DESC LIMIT 1', [$pInv]));
});
Prueba::caso('PI-IV-02', 'Entrada con «actualizar costo» cambia el costo del producto y deja rastro', function () use ($admin, $enviar, $pInv) {
    $enviar($admin, 'inventario/entradas', ['tipo' => 'recepcion', 'producto_id' => (string) $pInv, 'cantidad' => '2', 'costo' => '3500', 'actualizar_costo' => '1']);
    igual(3500, (int) Db::val('SELECT costo FROM productos WHERE id = ?', [$pInv]));
    afirmar((int) Db::val("SELECT COUNT(*) FROM bitacora WHERE entidad = 'producto' AND entidad_id = ? AND descripcion LIKE 'Costo actualizado%' AND creado_en >= NOW() - INTERVAL 1 MINUTE", [(string) $pInv]) === 1);
});
Prueba::caso('PI-IV-03', 'Pérdida sin motivo se rechaza; con motivo resta; mayor al stock se bloquea', function () use ($admin, $enviar, $pInv, $stock) {
    $enviar($admin, 'inventario/salidas', ['tipo' => 'perdida', 'producto_id' => (string) $pInv, 'cantidad' => '1', 'observacion' => '']);
    contiene('Escriba el motivo', $admin->cuerpo);
    igual(32, $stock($pInv));
    $enviar($admin, 'inventario/salidas', ['tipo' => 'perdida', 'producto_id' => (string) $pInv, 'cantidad' => '2', 'observacion' => 'Se partieron en vitrina']);
    contiene('Stock: 32 → 30', $admin->cuerpo);
    $enviar($admin, 'inventario/salidas', ['tipo' => 'ajuste_negativo', 'producto_id' => (string) $pInv, 'cantidad' => '31', 'observacion' => 'Conteo físico']);
    contiene('La salida supera las existencias. Stock actual: 30', $admin->cuerpo);
    igual(30, $stock($pInv));
});
Prueba::caso('PI-IV-04', 'Devolución y ajuste positivo suman al stock', function () use ($admin, $enviar, $pInv, $stock) {
    $enviar($admin, 'inventario/salidas', ['tipo' => 'devolucion', 'producto_id' => (string) $pInv, 'cantidad' => '1', 'observacion' => 'Cliente devolvió']);
    $enviar($admin, 'inventario/salidas', ['tipo' => 'ajuste_positivo', 'producto_id' => (string) $pInv, 'cantidad' => '2', 'observacion' => 'Conteo físico']);
    igual(33, $stock($pInv));
});
Prueba::caso('PI-IV-05', '«Venta» no se puede registrar como salida manual (evita doble digitación, RN-INV-09)', function () use ($admin, $enviar, $pInv, $stock) {
    $enviar($admin, 'inventario/salidas', ['tipo' => 'venta', 'producto_id' => (string) $pInv, 'cantidad' => '1', 'observacion' => 'x']);
    contiene('Seleccione el tipo de movimiento', $admin->cuerpo);
    igual(33, $stock($pInv));
});
Prueba::caso('PI-IV-06', 'RN-INV-10: no se registran entradas de productos inactivos', function () use ($admin, $enviar, $prodQA, $stock) {
    $p = $prodQA(4, 3000, 6000, 1, 0);
    $enviar($admin, 'inventario/entradas', ['tipo' => 'compra', 'producto_id' => (string) $p, 'cantidad' => '5', 'costo' => '3000']);
    contiene('inactivo', $admin->cuerpo);
    igual(4, $stock($p));
});
Prueba::caso('PI-IV-07', 'RN-INV-06: el kárdex del producto encadena saldos y cuadra con el stock actual', function () use ($admin, $pInv, $stock) {
    $saldo = (int) Db::val('SELECT stock_inicial FROM productos WHERE id = ?', [$pInv]);
    foreach (Db::all('SELECT * FROM movimientos WHERE producto_id = ? ORDER BY id', [$pInv]) as $m) {
        igual($saldo, (int) $m['stock_anterior'], 'movimiento ' . $m['id']);
        $saldo = (int) $m['stock_nuevo'];
    }
    igual($stock($pInv), $saldo);
    $admin->get('index.php?r=inventario/movimientos&producto=' . $pInv);
    igual(200, $admin->estado);
    contiene('Kárdex', $admin->cuerpo);
});
Prueba::caso('PI-IV-08', 'CA-13 / RN-INV-07 y 08: existencias por categoría y producto valorizadas a costo', function () use ($admin, $pInv, $catQA) {
    $p = Db::one('SELECT * FROM productos WHERE id = ?', [$pInv]);
    $admin->get('index.php?r=inventario/existencias&categoria=' . $catQA . '&q=' . rawurlencode($p['sku']));
    contiene(money((int) $p['stock_actual'] * (int) $p['costo']), $admin->cuerpo);
    contiene('Existencias por categoría', $admin->cuerpo);
    $valor = (int) Db::val('SELECT SUM(stock_actual * costo) FROM productos WHERE estado = 1');
    $admin->get('index.php?r=inventario/existencias');
    contiene(money($valor), $admin->cuerpo);
});
Prueba::caso('PI-IV-09', 'Movimientos: filtro por tipo y bloques de máximo 100', function () use ($admin) {
    $admin->get('index.php?r=inventario/movimientos&tipo=perdida&desde=' . date('Y-m-d'));
    contiene('Pérdida / daño', $admin->cuerpo);
    $admin->get('index.php?r=inventario/movimientos&a=datos&bloque=0&desde=2000-01-01');
    $j = json_decode($admin->cuerpo, true);
    afirmar(is_array($j) && count($j['filas']) <= 100);
});

// ============================================================ permisos y seguridad del Sprint 2
Prueba::grupo('Sprint 2 · Permisos y seguridad');
Prueba::caso('PI-S2-01', 'PD-10 / 2.2: el cajero registra servicios y ventas; el inventario solo lo consulta', function () use ($cajero, $admin, $enviar, $pInv, $stock) {
    $cajero->get('index.php?r=inicio');
    contiene('r=servicios%2Ftransacciones', $cajero->cuerpo);
    contiene('r=productos%2Fventas', $cajero->cuerpo);
    $cajero->get('index.php?r=inventario/existencias');
    igual(200, $cajero->estado);
    no_contiene('Entradas</a>', $cajero->cuerpo, 'El menú no debe ofrecer entradas al cajero');
    no_contiene('Salidas y ajustes</a>', $cajero->cuerpo, 'El menú no debe ofrecer salidas al cajero');
    $cajero->get('index.php?r=inventario/entradas');
    contiene('Su rol no puede registrar entradas', $cajero->cuerpo);
    $cajero->post('index.php?r=inventario/entradas', $cajero->tokens() + ['tipo' => 'compra', 'producto_id' => (string) $pInv, 'cantidad' => '1', 'costo' => '3000']);
    igual(403, $cajero->estado);
    $cajero->post('index.php?r=inventario/salidas', $cajero->tokens() + ['tipo' => 'perdida', 'producto_id' => (string) $pInv, 'cantidad' => '1', 'observacion' => 'x']);
    igual(403, $cajero->estado);
    igual(33, $stock($pInv));
    $enviar($admin, 'inventario/entradas', ['tipo' => 'compra', 'producto_id' => (string) $pInv, 'cantidad' => '1', 'costo' => '3000']);
    igual(34, $stock($pInv));
});
Prueba::caso('PI-S2-02', 'Auditoría: consulta todo el Sprint 2, pero cualquier registro por POST es rechazado', function () use ($auditor, $pInv, $stock, $contar) {
    foreach (['servicios/transacciones', 'servicios/otros', 'productos/ventas', 'inventario/existencias', 'inventario/movimientos'] as $r) {
        igual(200, $auditor->get('index.php?r=' . $r)->estado, $r);
    }
    $auditor->get('index.php?r=productos/ventas');
    no_contiene('data-operacion', $auditor->cuerpo, 'El auditor no debe ver el formulario');
    $t = $auditor->tokens();
    $antes = [$contar('transacciones'), $contar('ventas'), $contar('movimientos')];
    $auditor->post('index.php?r=servicios/transacciones', $t + ['tipo_id' => '1', 'plataforma_id' => '1', 'valor' => '20000']);
    igual(403, $auditor->estado);
    $auditor->post('index.php?r=productos/ventas', $auditor->tokens() + ['producto_id' => (string) $pInv, 'cantidad' => '1']);
    igual(403, $auditor->estado);
    $auditor->post('index.php?r=inventario/entradas', $auditor->tokens() + ['tipo' => 'compra', 'producto_id' => (string) $pInv, 'cantidad' => '1', 'costo' => '1']);
    igual(403, $auditor->estado);
    igual($antes, [$contar('transacciones'), $contar('ventas'), $contar('movimientos')]);
});
Prueba::caso('PI-S2-03', 'Sin tokens o desde otro sitio: rechazado y no se registra nada', function () use ($admin, $pInv, $stock, $contar) {
    $antes = $contar('ventas');
    $admin->post('index.php?r=productos/ventas', ['producto_id' => (string) $pInv, 'cantidad' => '1']);
    igual(403, $admin->estado);
    $admin->get('index.php?r=productos/ventas');
    $t = $admin->tokens('data-operacion');
    $admin->origen = 'https://atacante.example';
    $admin->post('index.php?r=productos/ventas', $t + ['producto_id' => (string) $pInv, 'cantidad' => '1']);
    $admin->origen = null;
    igual(403, $admin->estado);
    igual($antes, $contar('ventas'));
    igual(34, $stock($pInv));
});
Prueba::caso('PI-S2-04', 'Doble clic / reintento: el mismo formulario enviado dos veces vende una sola vez', function () use ($admin, $pInv, $stock) {
    $admin->get('index.php?r=productos/ventas');
    $d = $admin->tokens('data-operacion') + ['producto_id' => (string) $pInv, 'cantidad' => '3'];
    $admin->post('index.php?r=productos/ventas', $d);
    $admin->post('index.php?r=productos/ventas', $d);
    contiene('ya había sido enviado', $admin->cuerpo);
    igual(31, $stock($pInv));
});
Prueba::caso('PI-S2-05', 'XSS: una observación maliciosa se muestra escapada en listados y bloques', function () use ($admin, $enviar, $pInv) {
    $xss = '<img src=x onerror=alert(1)>"\'';
    $enviar($admin, 'inventario/salidas', ['tipo' => 'ajuste_positivo', 'producto_id' => (string) $pInv, 'cantidad' => '1', 'observacion' => $xss]);
    $admin->get('index.php?r=inventario/salidas');
    no_contiene('<img src=x', $admin->cuerpo);
    contiene('&lt;img src=x onerror=alert(1)&gt;', $admin->cuerpo);
    $admin->get('index.php?r=inventario/movimientos&producto=' . $pInv);
    no_contiene('<img src=x', $admin->cuerpo);
});
Prueba::caso('PI-S2-06', 'Inyección SQL y parámetros manipulados en historiales: sin error y sin filtrar datos', function () use ($admin) {
    foreach (["servicios/transacciones&a=historial&desde=2026-01-01'%20OR%201=1--&tipo=1%20OR%201=1",
              "productos/ventas&a=historial&q=%27%20UNION%20SELECT%20password_hash%20FROM%20usuarios--",
              "inventario/movimientos&tipo=perdida%27--&producto=abc",
              "inventario/existencias&a=datos&bloque=-5&categoria=1%20OR%201=1",
              "servicios/otros&a=datos&bloque=999999999"] as $r) {
        $admin->get('index.php?r=' . $r);
        afirmar(in_array($admin->estado, [200, 404], true), $r . ' respondió ' . $admin->estado);
        no_contiene('SQLSTATE', $admin->cuerpo);
        no_contiene('$argon2', $admin->cuerpo);
    }
});
Prueba::caso('PI-S2-07', 'RN-GEN-01: valor del servicio, totales y stock son de solo lectura en los formularios', function () use ($admin) {
    $admin->get('index.php?r=servicios/transacciones');
    afirmar(preg_match('/data-valor-servicio[^>]*>/', $admin->cuerpo) && preg_match('/readonly tabindex="-1" data-valor-servicio/', $admin->cuerpo), 'Valor del servicio editable');
    $admin->get('index.php?r=productos/ventas');
    contiene('readonly tabindex="-1" data-total', $admin->cuerpo);
    contiene('readonly tabindex="-1" data-unitario', $admin->cuerpo);
    no_contiene('name="precio"', $admin->cuerpo);
    no_contiene('name="valor_total"', $admin->cuerpo);
    $admin->get('index.php?r=inventario/salidas');
    no_contiene('name="stock', $admin->cuerpo);
});
Prueba::caso('PI-S2-08', 'RN-GEN-04: los 5 formularios operativos piden confirmación antes de guardar', function () use ($admin) {
    foreach (['servicios/transacciones', 'servicios/otros', 'productos/ventas', 'inventario/entradas', 'inventario/salidas'] as $r) {
        $admin->get('index.php?r=' . $r);
        afirmar(preg_match('/<form[^>]+data-operacion="[a-z]+" data-confirmar="[^"]+"/', $admin->cuerpo) === 1
            || preg_match('/<form[^>]+data-operacion="[a-z]+"\s+data-confirmar="[^"]+"/', $admin->cuerpo) === 1, $r . ' sin confirmación');
    }
});
Prueba::caso('PI-S2-09', 'Módulo apagado en la consola: sus pantallas y registros quedan bloqueados (423)', function () use ($admin, $cajero) {
    Db::exec("UPDATE modulos SET habilitado = 0 WHERE codigo = 'inventario'");
    igual(423, $admin->get('index.php?r=inventario/entradas')->estado);
    igual(423, $cajero->get('index.php?r=inventario/existencias')->estado);
    $admin->get('index.php?r=inicio');
    no_contiene('r=inventario%2Fexistencias', $admin->cuerpo);
    Db::exec("UPDATE modulos SET habilitado = 1 WHERE codigo = 'inventario'");
    igual(200, $admin->get('index.php?r=inventario/entradas')->estado);
});
Prueba::caso('PI-S2-10', 'RN-GEN-07: cada registro queda en la bitácora con usuario y valores', function () use ($pVenta) {
    $v = Db::one('SELECT id FROM ventas WHERE producto_id = ? ORDER BY id LIMIT 1', [$pVenta]);
    $b = Db::one("SELECT * FROM bitacora WHERE entidad = 'venta' AND entidad_id = ?", [(string) $v['id']]);
    afirmar($b !== null, 'La venta no quedó en la bitácora');
    contiene('qa_cajero', $b['usuario_nombre']);
    contiene('"stock":{"antes":20,"despues":18}', $b['detalle']);
    afirmar((int) Db::val("SELECT COUNT(*) FROM bitacora WHERE accion = 'registrar' AND entidad = 'transaccion' AND creado_en >= NOW() - INTERVAL 10 MINUTE") >= 6);
});
Prueba::caso('PI-S2-11', 'Panel principal: tarjetas del día (servicios financieros, otros servicios y venta de productos)', function () use ($admin) {
    $admin->get('index.php?r=inicio');
    $hoy = date('Y-m-d');
    $tarjetas = [
        'Servicios financieros' => (int) Db::val('SELECT COALESCE(SUM(valor_servicio), 0) FROM transacciones WHERE fecha = ?', [$hoy]),
        'Otros servicios' => (int) Db::val('SELECT COALESCE(SUM(valor_total), 0) FROM ventas_servicios WHERE fecha = ?', [$hoy]),
        'Venta de productos' => (int) Db::val('SELECT COALESCE(SUM(valor_total), 0) FROM ventas WHERE fecha = ?', [$hoy]),
    ];
    foreach ($tarjetas as $etq => $valor) {
        afirmar(preg_match('/' . preg_quote($etq, '/') . '<\/span>\s*<strong>' . preg_quote(money($valor), '/') . '<\/strong>/', $admin->cuerpo) === 1, "Tarjeta «{$etq}» no coincide");
    }
});
Prueba::caso('PI-S2-12', 'Errores en modal/AJAX: el formulario con errores vuelve en línea; el éxito responde JSON', function () use ($admin, $pInv) {
    $admin->get('index.php?r=productos/ventas');
    $t = $admin->tokens('data-operacion');
    $admin->pedir('POST', 'index.php?r=productos/ventas', $t + ['producto_id' => (string) $pInv, 'cantidad' => '0'], true, ['X-Modal: 1']);
    contiene('data-en-linea', $admin->cuerpo);
    no_contiene('<aside class="side"', $admin->cuerpo);
    $admin->get('index.php?r=productos/ventas');
    $t = $admin->tokens('data-operacion');
    $admin->pedir('POST', 'index.php?r=productos/ventas', $t + ['producto_id' => (string) $pInv, 'cantidad' => '1'], true, ['X-Modal: 1']);
    $j = json_decode($admin->cuerpo, true);
    afirmar(is_array($j) && $j['ok'] === true, 'Se esperaba JSON ok');
    contiene('Venta N.º', $j['avisos'][0]['mensaje']);
});
