<?php
/**
 * Pruebas unitarias del Sprint 2: tarifa de servicios, inventario, venta
 * integrada, duplicados e inmutabilidad. Se incluyen desde tests/unitarias.php
 * (misma base aislada multipagos_cyg_test).
 */

/** Crea un producto de prueba y devuelve su id. */
function producto_prueba($stock = 20, $costo = 3000, $precio = 6000, $minimo = 5, $estado = 1)
{
    static $n = 0;
    $n++;
    $cat = (int) Db::val("SELECT id FROM categorias WHERE codigo = 'LLA'");
    return Db::insert('INSERT INTO productos (sku, nombre, categoria_id, costo, precio, stock_inicial, stock_actual, stock_minimo, estado)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', ['PU2-' . sprintf('%03d', $n), 'Producto prueba S2 ' . $n, $cat, $costo, $precio, $stock, $stock, $minimo, $estado]);
}
function stock($id)
{
    return (int) Db::val('SELECT stock_actual FROM productos WHERE id = ?', [$id]);
}
function error_inventario(callable $fn)
{
    try {
        $fn();
    } catch (InventarioError $ex) {
        return $ex;
    }
    throw new Exception('Se esperaba un InventarioError y la operación se permitió');
}

list($idCajero2) = crear_usuario('cajero_s2', 2);

// ============================================================ tarifa
Prueba::grupo('Sprint 2 · Tarifa del servicio (RN-SER-01 a 06)');
Prueba::caso('PU-TA-01', 'CA-04 a CA-07: $10.000→$1.000, $400.000→$1.500, $600.000→$2.000, $800.000→$3.000', function () {
    igual(1000, Tarifa::servicio(10000));
    igual(1500, Tarifa::servicio(400000));
    igual(2000, Tarifa::servicio(600000));
    igual(3000, Tarifa::servicio(800000));
});
Prueba::caso('PU-TA-02', 'CA-17 / RN-SER-05: menor a $10.000 → $0', function () {
    igual(0, Tarifa::servicio(5000));
    igual(0, Tarifa::servicio(9999));
    igual(0, Tarifa::servicio(0));
});
Prueba::caso('PU-TA-03', 'Bordes de cada rango (inclusive)', function () {
    $casos = [9999 => 0, 10000 => 1000, 399999 => 1000, 400000 => 1500, 599999 => 1500, 600000 => 2000,
              799999 => 2000, 800000 => 3000, 1000000 => 3000];
    foreach ($casos as $v => $esperado) {
        igual($esperado, Tarifa::servicio($v), 'valor ' . $v);
    }
});
Prueba::caso('PU-TA-04', 'CA-18 / RN-SER-06: mayor a $1.000.000 no tiene tarifa (no se registra)', function () {
    igual(null, Tarifa::servicio(1000001));
    igual(null, Tarifa::servicio(26000000));
    igual('RN-SER-06', Tarifa::regla(1000001));
    contiene('$1.000.000', Tarifa::MENSAJE_MAXIMO);
});
Prueba::caso('PU-TA-05', 'Valores inválidos (negativos, texto, decimales) no producen tarifa', function () {
    igual(null, Tarifa::servicio(-1));
    igual(null, Tarifa::servicio('400000'));
    igual(null, Tarifa::servicio(400000.5));
});
Prueba::caso('PU-TA-06', 'Los rangos son continuos y sin traslapes de $0 a $1.000.000', function () {
    $esperado = 0;
    foreach (Tarifa::rangos() as $r) {
        igual($esperado, $r[0], 'inicio del rango ' . $r[3]);
        afirmar($r[1] >= $r[0]);
        $esperado = $r[1] + 1;
    }
    igual(Tarifa::MAXIMO + 1, $esperado);
});

// ============================================================ inventario
Prueba::grupo('Sprint 2 · Inventario y venta integrada (RN-INV)');
Prueba::caso('PU-IV-01', 'CA-09: vender 2 unidades con stock 20 deja 18 y genera venta + salida asociada', function () use ($idCajero2) {
    $p = producto_prueba(20, 3000, 6000);
    $r = Inventario::vender($p, 2, $idCajero2);
    igual(18, stock($p));
    $v = Db::one('SELECT * FROM ventas WHERE id = ?', [$r['venta_id']]);
    igual(2, (int) $v['cantidad']);
    igual(6000, (int) $v['valor_unitario']);
    igual(12000, (int) $v['valor_total']);
    $m = Db::one('SELECT * FROM movimientos WHERE venta_id = ?', [$r['venta_id']]);
    igual('venta', $m['tipo']);
    igual(-1, (int) $m['sentido']);
    igual(20, (int) $m['stock_anterior']);
    igual(18, (int) $m['stock_nuevo']);
});
Prueba::caso('PU-IV-02', 'CA-10 / RN-INV-01: vender más que el stock se bloquea, informa disponible y no guarda nada', function () use ($idCajero2) {
    $p = producto_prueba(5);
    $antesV = (int) Db::val('SELECT COUNT(*) FROM ventas');
    $ex = error_inventario(function () use ($p, $idCajero2) { Inventario::vender($p, 6, $idCajero2); });
    igual('cantidad', $ex->campo);
    contiene('Existencias disponibles: 5', $ex->getMessage());
    igual(5, stock($p));
    igual($antesV, (int) Db::val('SELECT COUNT(*) FROM ventas'));
});
Prueba::caso('PU-IV-03', 'CA-11: entrada de 10 unidades a stock 20 deja 30; total = 10 × $3.000 = $30.000', function () use ($idCajero2) {
    $p = producto_prueba(20);
    $m = Db::tx(function () use ($p, $idCajero2) {
        return Inventario::mover(['tipo' => 'compra', 'producto_id' => $p, 'cantidad' => 10, 'costo_unitario' => 3000, 'usuario_id' => $idCajero2]);
    });
    igual(30, stock($p));
    igual(30000, $m['total']);
    igual(20, $m['stock_anterior']);
    igual(30, $m['stock_nuevo']);
});
Prueba::caso('PU-IV-04', 'RN-INV-03: cantidades cero, negativas o no enteras se rechazan', function () use ($idCajero2) {
    $p = producto_prueba(10);
    foreach ([0, -3, 2.5, '4'] as $c) {
        $ex = error_inventario(function () use ($p, $c, $idCajero2) {
            Db::tx(function () use ($p, $c, $idCajero2) { Inventario::mover(['tipo' => 'compra', 'producto_id' => $p, 'cantidad' => $c, 'usuario_id' => $idCajero2]); });
        });
        igual('cantidad', $ex->campo, 'cantidad ' . var_export($c, true));
    }
    error_inventario(function () use ($p, $idCajero2) { Inventario::vender($p, 0, $idCajero2); });
    error_inventario(function () use ($p, $idCajero2) { Inventario::vender($p, Inventario::MAX_CANTIDAD + 1, $idCajero2); });
    igual(10, stock($p));
});
Prueba::caso('PU-IV-05', 'RN-INV-10: producto inactivo no admite ventas ni entradas, pero sí salidas y ajustes', function () use ($idCajero2) {
    $p = producto_prueba(10, 3000, 6000, 1, 0);
    error_inventario(function () use ($p, $idCajero2) { Inventario::vender($p, 1, $idCajero2); });
    error_inventario(function () use ($p, $idCajero2) {
        Db::tx(function () use ($p, $idCajero2) { Inventario::mover(['tipo' => 'compra', 'producto_id' => $p, 'cantidad' => 1, 'usuario_id' => $idCajero2]); });
    });
    Db::tx(function () use ($p, $idCajero2) {
        Inventario::mover(['tipo' => 'perdida', 'producto_id' => $p, 'cantidad' => 2, 'usuario_id' => $idCajero2, 'observacion' => 'Dañado']);
    });
    igual(8, stock($p));
});
Prueba::caso('PU-IV-06', 'Una salida o ajuste negativo nunca deja el stock en negativo', function () use ($idCajero2) {
    $p = producto_prueba(3);
    $ex = error_inventario(function () use ($p, $idCajero2) {
        Db::tx(function () use ($p, $idCajero2) {
            Inventario::mover(['tipo' => 'ajuste_negativo', 'producto_id' => $p, 'cantidad' => 4, 'usuario_id' => $idCajero2, 'observacion' => 'Conteo']);
        });
    });
    contiene('Stock actual: 3', $ex->getMessage());
    igual(3, stock($p));
});
Prueba::caso('PU-IV-07', 'RF-INV-SAL-07: pérdidas, ajustes y devoluciones exigen observación', function () use ($idCajero2) {
    $p = producto_prueba(10);
    foreach (['perdida', 'ajuste_negativo', 'ajuste_positivo', 'devolucion'] as $t) {
        $ex = error_inventario(function () use ($p, $t, $idCajero2) {
            Db::tx(function () use ($p, $t, $idCajero2) { Inventario::mover(['tipo' => $t, 'producto_id' => $p, 'cantidad' => 1, 'usuario_id' => $idCajero2, 'observacion' => '   ']); });
        });
        igual('observacion', $ex->campo, $t);
    }
    igual(10, stock($p));
});
Prueba::caso('PU-IV-08', 'Devolución y ajuste positivo suman; pérdida y ajuste negativo restan (RF-INV-SAL-04)', function () use ($idCajero2) {
    $p = producto_prueba(10);
    Db::tx(function () use ($p, $idCajero2) {
        foreach ([['devolucion', 2], ['ajuste_positivo', 3], ['perdida', 1], ['ajuste_negativo', 4]] as $x) {
            Inventario::mover(['tipo' => $x[0], 'producto_id' => $p, 'cantidad' => $x[1], 'usuario_id' => $idCajero2, 'observacion' => 'Prueba']);
        }
    });
    igual(10, stock($p));
    igual(4, (int) Db::val('SELECT COUNT(*) FROM movimientos WHERE producto_id = ?', [$p]));
});
Prueba::caso('PU-IV-09', 'Venta atómica: si algo falla después de vender, no queda ni la venta ni la salida ni el descuento', function () use ($idCajero2) {
    $p = producto_prueba(10);
    $antesV = (int) Db::val('SELECT COUNT(*) FROM ventas');
    $antesM = (int) Db::val('SELECT COUNT(*) FROM movimientos');
    lanza(function () use ($p, $idCajero2) {
        Db::tx(function () use ($p, $idCajero2) {
            Inventario::vender($p, 3, $idCajero2);
            throw new RuntimeException('fallo simulado después de la venta');
        });
    });
    igual(10, stock($p));
    igual($antesV, (int) Db::val('SELECT COUNT(*) FROM ventas'));
    igual($antesM, (int) Db::val('SELECT COUNT(*) FROM movimientos'));
});
Prueba::caso('PU-IV-10', 'RN-INV-06: kárdex consistente (stock inicial + movimientos = stock actual; cada saldo encadena con el anterior)', function () use ($idCajero2) {
    $p = producto_prueba(15);
    Inventario::vender($p, 4, $idCajero2);
    Db::tx(function () use ($p, $idCajero2) { Inventario::mover(['tipo' => 'recepcion', 'producto_id' => $p, 'cantidad' => 7, 'usuario_id' => $idCajero2]); });
    Inventario::vender($p, 2, $idCajero2);
    Db::tx(function () use ($p, $idCajero2) { Inventario::mover(['tipo' => 'perdida', 'producto_id' => $p, 'cantidad' => 1, 'usuario_id' => $idCajero2, 'observacion' => 'Roto']); });
    $saldo = 15;
    foreach (Db::all('SELECT * FROM movimientos WHERE producto_id = ? ORDER BY id', [$p]) as $m) {
        igual($saldo, (int) $m['stock_anterior'], 'movimiento ' . $m['id']);
        $saldo += (int) $m['sentido'] * (int) $m['cantidad'];
        igual($saldo, (int) $m['stock_nuevo']);
    }
    igual(15, $saldo - (int) Db::val('SELECT SUM(sentido * cantidad) FROM movimientos WHERE producto_id = ?', [$p]));
    igual($saldo, stock($p));
    igual(15, $saldo + 4 - 7 + 2 + 1);
});
Prueba::caso('PU-IV-11', 'El primer movimiento bloquea la edición del stock inicial del producto', function () use ($idCajero2) {
    $p = producto_prueba(10);
    igual(0, (int) Db::val('SELECT stock_bloqueado FROM productos WHERE id = ?', [$p]));
    Inventario::vender($p, 1, $idCajero2);
    igual(1, (int) Db::val('SELECT stock_bloqueado FROM productos WHERE id = ?', [$p]));
});
Prueba::caso('PU-IV-12', 'La venta congela precio y costo vigentes; un cambio posterior de precio no la altera', function () use ($idCajero2) {
    $p = producto_prueba(10, 4000, 9000);
    $r = Inventario::vender($p, 2, $idCajero2);
    Db::exec('UPDATE productos SET precio = 12000, costo = 5000 WHERE id = ?', [$p]);
    $v = Db::one('SELECT * FROM ventas WHERE id = ?', [$r['venta_id']]);
    igual(9000, (int) $v['valor_unitario']);
    igual(4000, (int) $v['costo_unitario']);
    igual(18000, (int) $v['valor_total']);
});
Prueba::caso('PU-IV-13', 'Mover inventario fuera de una transacción está prohibido por diseño', function () use ($idCajero2) {
    $p = producto_prueba(5);
    lanza(function () use ($p, $idCajero2) { Inventario::mover(['tipo' => 'compra', 'producto_id' => $p, 'cantidad' => 1, 'usuario_id' => $idCajero2]); });
    igual(5, stock($p));
});
Prueba::caso('PU-IV-14', 'Tipo de movimiento o producto inexistente se rechaza', function () use ($idCajero2) {
    $p = producto_prueba(5);
    $ex = error_inventario(function () use ($p, $idCajero2) {
        Db::tx(function () use ($p, $idCajero2) { Inventario::mover(['tipo' => 'regalo', 'producto_id' => $p, 'cantidad' => 1, 'usuario_id' => $idCajero2]); });
    });
    igual('tipo', $ex->campo);
    $ex = error_inventario(function () use ($idCajero2) { Inventario::vender(99999999, 1, $idCajero2); });
    igual('producto_id', $ex->campo);
});
Prueba::caso('PU-IV-15', 'Las ventas solo se hacen desde Venta de artículos: «venta» no es un tipo de salida manual (RN-INV-09)', function () {
    afirmar(!array_key_exists('venta', Inventario::tiposDe('salida')));
    afirmar(!array_key_exists('venta', Inventario::tiposDe('entrada')));
    igual(['compra', 'recepcion', 'entrada'], array_keys(Inventario::tiposDe('entrada')));
});

// ============================================================ inmutabilidad
Prueba::grupo('Sprint 2 · Registros confirmados inmutables (RN-INV-05, RN-GEN-02)');
Prueba::caso('PU-IM-01', 'Un movimiento confirmado no se puede modificar ni eliminar en la base de datos', function () use ($idCajero2) {
    $p = producto_prueba(5);
    Inventario::vender($p, 1, $idCajero2);
    $id = (int) Db::val('SELECT id FROM movimientos WHERE producto_id = ? ORDER BY id DESC LIMIT 1', [$p]);
    lanza(function () use ($id) { Db::exec('UPDATE movimientos SET cantidad = 100 WHERE id = ?', [$id]); });
    lanza(function () use ($id) { Db::exec('DELETE FROM movimientos WHERE id = ?', [$id]); });
    igual(1, (int) Db::val('SELECT cantidad FROM movimientos WHERE id = ?', [$id]));
});
Prueba::caso('PU-IM-02', 'Ventas, transacciones y otros servicios confirmados tampoco se modifican ni eliminan', function () use ($idCajero2) {
    $p = producto_prueba(5);
    $r = Inventario::vender($p, 1, $idCajero2);
    $ahora = ahora();
    $t = Db::insert('INSERT INTO transacciones (fecha, creado_en, tipo_id, plataforma_id, valor_transaccion, valor_servicio, usuario_id) VALUES (?, ?, 1, 1, 50000, 1000, ?)',
        [substr($ahora, 0, 10), $ahora, $idCajero2]);
    $sid = (int) Db::val("SELECT id FROM servicios WHERE tipo = 'Papelería' LIMIT 1");
    $o = Db::insert('INSERT INTO ventas_servicios (fecha, creado_en, servicio_id, cantidad, valor_unitario, valor_total, usuario_id) VALUES (?, ?, ?, 2, 200, 400, ?)',
        [substr($ahora, 0, 10), $ahora, $sid, $idCajero2]);
    foreach ([['ventas', $r['venta_id'], 'valor_total'], ['transacciones', $t, 'valor_servicio'], ['ventas_servicios', $o, 'valor_total']] as $x) {
        lanza(function () use ($x) { Db::exec("UPDATE {$x[0]} SET {$x[2]} = 0 WHERE id = ?", [$x[1]]); });
        lanza(function () use ($x) { Db::exec("DELETE FROM {$x[0]} WHERE id = ?", [$x[1]]); });
        igual(1, (int) Db::val("SELECT COUNT(*) FROM {$x[0]} WHERE id = ?", [$x[1]]), $x[0]);
    }
});
Prueba::caso('PU-IM-03', 'Cada venta tiene una sola salida de inventario (venta_id único)', function () use ($idCajero2) {
    $p = producto_prueba(5);
    $r = Inventario::vender($p, 1, $idCajero2);
    lanza(function () use ($p, $r, $idCajero2) {
        $ahora = ahora();
        Db::exec('INSERT INTO movimientos (fecha, creado_en, producto_id, tipo, sentido, cantidad, stock_anterior, stock_nuevo, venta_id, usuario_id)
            VALUES (?, ?, ?, \'venta\', -1, 1, 4, 3, ?, ?)', [substr($ahora, 0, 10), $ahora, $p, $r['venta_id'], $idCajero2]);
    });
});

// ============================================================ duplicados y fechas
Prueba::grupo('Sprint 2 · Duplicados (PD-03 / CA-16) y filtros de fecha');
Prueba::caso('PU-DU-01', 'Detecta un registro idéntico del mismo usuario en los últimos 2 minutos', function () use ($idCajero2) {
    $ahora = ahora();
    Db::insert('INSERT INTO transacciones (fecha, creado_en, tipo_id, plataforma_id, valor_transaccion, valor_servicio, usuario_id) VALUES (?, ?, 2, 3, 123456, 1000, ?)',
        [substr($ahora, 0, 10), $ahora, $idCajero2]);
    afirmar(Operacion::duplicado('transacciones', ['tipo_id' => 2, 'plataforma_id' => 3, 'valor_transaccion' => 123456], $idCajero2) !== null);
});
Prueba::caso('PU-DU-02', 'No es duplicado si cambia el valor, la plataforma o el usuario', function () use ($idCajero2) {
    list($otro) = crear_usuario('cajero_s2b', 2);
    igual(null, Operacion::duplicado('transacciones', ['tipo_id' => 2, 'plataforma_id' => 3, 'valor_transaccion' => 123457], $idCajero2));
    igual(null, Operacion::duplicado('transacciones', ['tipo_id' => 2, 'plataforma_id' => 4, 'valor_transaccion' => 123456], $idCajero2));
    igual(null, Operacion::duplicado('transacciones', ['tipo_id' => 2, 'plataforma_id' => 3, 'valor_transaccion' => 123456], $otro));
});
Prueba::caso('PU-DU-03', 'Pasados 2 minutos ya no se considera duplicado', function () use ($idCajero2) {
    $antes = date('Y-m-d H:i:s', time() - Operacion::VENTANA_DUPLICADO - 5);
    Db::insert('INSERT INTO transacciones (fecha, creado_en, tipo_id, plataforma_id, valor_transaccion, valor_servicio, usuario_id) VALUES (?, ?, 5, 5, 777777, 2000, ?)',
        [substr($antes, 0, 10), $antes, $idCajero2]);
    igual(null, Operacion::duplicado('transacciones', ['tipo_id' => 5, 'plataforma_id' => 5, 'valor_transaccion' => 777777], $idCajero2));
});
Prueba::caso('PU-DU-04', 'Solo se consultan tablas autorizadas (sin SQL dinámico arbitrario)', function () {
    lanza(function () { Operacion::duplicado('usuarios; DROP TABLE x', [], 1); });
});
Prueba::caso('PU-FE-01', 'Rango de fechas: por defecto el mes en curso; fechas inválidas o invertidas se corrigen', function () {
    list($d, $h, $e) = Operacion::rangoFechas('', '');
    igual(date('Y-m-01'), $d);
    igual(date('Y-m-d'), $h);
    igual([], $e);
    list($d, $h, $e) = Operacion::rangoFechas('2026-02-30', '2026-12-01');
    afirmar(isset($e['desde']));
    list($d, $h, $e) = Operacion::rangoFechas('2026-12-10', '2026-12-01');
    afirmar(isset($e['hasta']));
    igual('2026-12-10', $h);
    list($d, $h, $e) = Operacion::rangoFechas("2026-12-01' OR 1=1", '2026-12-02');
    igual(date('Y-m-01'), $d);
});
Prueba::caso('PU-FE-02', 'PD-12: el día de operación usa la hora de Colombia (America/Bogota)', function () {
    igual('America/Bogota', date_default_timezone_get());
    igual(date('Y-m-d'), Operacion::hoy());
});

// ============================================================ Documento Funcional v1.2
Prueba::grupo('Ajustes del Documento Funcional v1.2 (PD-09, PD-10)');
Prueba::caso('PU-V12-01', 'PD-09: tarifas de otros servicios (B/N $500, color $700, escáner $800)', function () {
    $p = array_column(Db::all("SELECT nombre, precio_unitario FROM servicios WHERE tipo = 'Papelería'"), 'precio_unitario', 'nombre');
    $esperado = ['Escáner' => 800, 'Fotocopia B/N' => 500, 'Fotocopia color' => 700, 'Impresión B/N' => 500, 'Impresión color' => 700];
    foreach ($esperado as $nombre => $precio) {
        igual($precio, (int) $p[$nombre], $nombre);
    }
});
Prueba::caso('PU-V12-02', 'PD-10 / 2.2: el cajero registra servicios, ventas y arqueo; el inventario solo lo consulta', function () {
    $p = [];
    foreach (Db::all('SELECT modulo_codigo, ver, crear, editar FROM rol_permisos WHERE rol_id = 2') as $f) {
        $p[$f['modulo_codigo']] = [(int) $f['ver'], (int) $f['crear'], (int) $f['editar']];
    }
    igual([1, 1, 0], $p['servicios']);
    igual([1, 1, 0], $p['productos']);
    igual([1, 1, 0], $p['arqueo']);
    igual([1, 0, 0], $p['inventario']);
    igual([0, 0, 0], $p['reportes']);
});
Prueba::caso('PU-V12-03', 'Los ajustes v1.2 se aplican una sola vez: reinstalar no pisa cambios del administrador', function () {
    Db::exec("UPDATE servicios SET precio_unitario = 650 WHERE nombre = 'Fotocopia B/N'");
    Db::exec("UPDATE rol_permisos SET crear = 1 WHERE rol_id = 2 AND modulo_codigo = 'inventario'");
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(APP_ROOT . '/instalar.php') . ' --db=' . BD_PRUEBA . ' --silencioso', $o, $rc);
    igual(0, $rc);
    igual(650, (int) Db::val("SELECT precio_unitario FROM servicios WHERE nombre = 'Fotocopia B/N'"));
    igual(1, (int) Db::val("SELECT crear FROM rol_permisos WHERE rol_id = 2 AND modulo_codigo = 'inventario'"));
    igual(2, (int) Db::val("SELECT COUNT(*) FROM migraciones WHERE codigo LIKE 'v1.2-%'"));
    Db::exec("UPDATE servicios SET precio_unitario = 500 WHERE nombre = 'Fotocopia B/N'");
    Db::exec("UPDATE rol_permisos SET crear = 0 WHERE rol_id = 2 AND modulo_codigo = 'inventario'");
});
