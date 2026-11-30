<?php
/**
 * Pruebas unitarias del Sprint 3: arqueo de caja, PYG, reportes RF-REP y Excel.
 * Se incluyen desde tests/unitarias.php (base aislada multipagos_cyg_test).
 * Los datos de prueba se registran en marzo de 2026 para no mezclarse con el resto.
 */
list($idCaja3) = crear_usuario('cajero_s3', 2);
$mesP = ['2026-03-01', '2026-03-31'];

/** Inserta operaciones de prueba en una fecha dada (las tablas aceptan inserciones; no ediciones). */
function venta_en($fecha, $productoId, $cantidad, $precio, $costo, $usuario)
{
    $ts = $fecha . ' 10:00:00';
    $id = Db::insert('INSERT INTO ventas (fecha, creado_en, producto_id, cantidad, valor_unitario, costo_unitario, valor_total, usuario_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$fecha, $ts, $productoId, $cantidad, $precio, $costo, $cantidad * $precio, $usuario]);
    Db::exec("INSERT INTO movimientos (fecha, creado_en, producto_id, tipo, sentido, cantidad, stock_anterior, stock_nuevo, costo_unitario, precio_unitario, total, venta_id, usuario_id)
        VALUES (?, ?, ?, 'venta', -1, ?, 100, ?, ?, ?, ?, ?, ?)", [$fecha, $ts, $productoId, $cantidad, 100 - $cantidad, $costo, $precio, $cantidad * $precio, $id, $usuario]);
    return $id;
}
function transaccion_en($fecha, $valor, $usuario, $tipo = 1, $plat = 1)
{
    return Db::insert('INSERT INTO transacciones (fecha, creado_en, tipo_id, plataforma_id, valor_transaccion, valor_servicio, usuario_id) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$fecha, $fecha . ' 09:00:00', $tipo, $plat, $valor, Tarifa::servicio($valor), $usuario]);
}
function otro_en($fecha, $cantidad, $unit, $usuario)
{
    $sid = (int) Db::val("SELECT id FROM servicios WHERE tipo = 'Papelería' ORDER BY id LIMIT 1");
    return Db::insert('INSERT INTO ventas_servicios (fecha, creado_en, servicio_id, cantidad, valor_unitario, valor_total, usuario_id) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$fecha, $fecha . ' 11:00:00', $sid, $cantidad, $unit, $cantidad * $unit, $usuario]);
}
function gasto_en($anio, $mes, $semana, $concepto, $valor, $usuario, $desc = '')
{
    return Db::insert('INSERT INTO gastos (anio, mes, semana, concepto, valor, descripcion, usuario_id, creado_en) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$anio, $mes, $semana, $concepto, $valor, $desc, $usuario, ahora()]);
}

// Datos de marzo de 2026: semana 1 (día 3), semana 2 (día 12), semana 3 (día 20), semana 4 (día 31)
$pA = producto_prueba(100, 4000, 10000);
$pB = producto_prueba(100, 1000, 3000);
transaccion_en('2026-03-03', 50000, $idCaja3);        // servicio $1.000
transaccion_en('2026-03-12', 450000, $idCaja3);       // $1.500
transaccion_en('2026-03-31', 900000, $idCaja3);       // $3.000
otro_en('2026-03-03', 4, 500, $idCaja3);              // $2.000
venta_en('2026-03-12', $pA, 3, 10000, 4000, $idCaja3); // $30.000 · costo $12.000
venta_en('2026-03-20', $pB, 10, 3000, 1000, $idCaja3); // $30.000 · costo $10.000
venta_en('2026-03-31', $pA, 1, 12000, 4000, $idCaja3); // $12.000 · costo $4.000 (precio cambió)
gasto_en(2026, 3, 1, 'arriendo', 40000, $idCaja3);
gasto_en(2026, 3, 4, 'otros', 5000, $idCaja3, 'Bolsas');
$gAnulado = gasto_en(2026, 3, 2, 'energia', 99999, $idCaja3);

// ============================================================ arqueo
Prueba::grupo('Sprint 3 · Arqueo de caja (8.3, CA-14, CA-19, CA-20)');
Prueba::caso('PU-AQ-01', 'CA-19 / CA-20: $26.000.000 y $26.001.000 cuadran; $25.000.900 y $26.001.001 no', function () {
    igual('cuadrado', Arqueo::estado(26000000));
    igual('cuadrado', Arqueo::estado(26000500));
    igual('cuadrado', Arqueo::estado(26001000));
    igual('diferencia', Arqueo::estado(25000900));
    igual('diferencia', Arqueo::estado(26001001));
    igual('diferencia', Arqueo::estado(25999999));
    igual(-999100, Arqueo::diferencia(25000900));
    igual(1, Arqueo::diferencia(26001001));
    igual(0, Arqueo::diferencia(26000999));
    contiene('faltan $999.100', Arqueo::mensaje(25000900));
    contiene('sobran $1 ', Arqueo::mensaje(26001001));
});
Prueba::caso('PU-AQ-02', 'Los 17 conceptos de 8.2 en orden; el primero es «Valor total Ventas del día» (v1.2)', function () {
    $c = Arqueo::conceptos();
    igual(17, count($c));
    igual('Valor total Ventas del día', reset($c));
    igual('Otros conceptos', end($c));
    afirmar(in_array('Hay por ahí', $c, true) && in_array('Monedas de $100 y $50', $c, true));
});
Prueba::caso('PU-AQ-03', 'CA-14: el total suma todos los conceptos; las ventas del día las calcula el sistema', function () use ($idCaja3) {
    $hoy = date('Y-m-d');
    transaccion_en($hoy, 100000, $idCaja3);     // $1.000 de servicio hoy
    otro_en($hoy, 2, 700, $idCaja3);            // $1.400
    $ventas = Consolidado::ventasEntre($hoy, $hoy)['total'];
    $r = Arqueo::guardar(['ventas_dia' => '999999999', 'puntored' => '20.000.000', 'b100_50' => (string) (6000000 - $ventas)], ['puntored' => 'Saldo'],
        [['concepto' => 'Préstamo devuelto', 'valor' => '0', 'observacion' => 'x']], $idCaja3);
    igual([], $r['errores']);
    igual(26000000, $r['total']);
    igual('cuadrado', $r['estado']);
    $a = Db::one('SELECT * FROM arqueos WHERE id = ?', [$r['id']]);
    igual($ventas, (int) $a['ventas_dia']);
    igual(18, (int) Db::val('SELECT COUNT(*) FROM arqueo_detalle WHERE arqueo_id = ?', [$r['id']]));
    igual($ventas, (int) Db::val("SELECT valor FROM arqueo_detalle WHERE arqueo_id = ? AND codigo = 'ventas_dia'", [$r['id']]));
    igual(26000000, (int) Db::val('SELECT SUM(valor) FROM arqueo_detalle WHERE arqueo_id = ?', [$r['id']]));
});
Prueba::caso('PU-AQ-04', 'Arqueo con diferencia se guarda con su estado y su diferencia (CA-20)', function () use ($idCaja3) {
    $ventas = Consolidado::ventasEntre(date('Y-m-d'), date('Y-m-d'))['total'];
    $r = Arqueo::guardar(['puntored' => (string) (25000900 - $ventas)], [], [], $idCaja3);
    igual('diferencia', $r['estado']);
    igual(-999100, (int) Db::val('SELECT diferencia FROM arqueos WHERE id = ?', [$r['id']]));
});
Prueba::caso('PU-AQ-05', 'Validaciones: texto, negativos y decimales; concepto adicional sin nombre; observación > 500', function () use ($idCaja3) {
    $antes = (int) Db::val('SELECT COUNT(*) FROM arqueos');
    $r = Arqueo::guardar(['practi' => 'abc', 'ptm' => '-500', 'b20' => '10,5'], ['otros' => str_repeat('o', 501)],
        [['concepto' => '', 'valor' => '1000', 'observacion' => ''], ['concepto' => str_repeat('c', 201), 'valor' => '1', 'observacion' => '']], $idCaja3);
    foreach (['valor_practi', 'valor_ptm', 'valor_b20', 'obs_otros', 'extra_concepto_0', 'extra_concepto_1'] as $k) {
        afirmar(isset($r['errores'][$k]), 'falta el error ' . $k);
    }
    igual($antes, (int) Db::val('SELECT COUNT(*) FROM arqueos'));
});
Prueba::caso('PU-AQ-06', 'Máximo 10 conceptos adicionales; las filas vacías se ignoran', function () use ($idCaja3) {
    $extras = [];
    for ($i = 0; $i < 11; $i++) { $extras[] = ['concepto' => 'C' . $i, 'valor' => '1', 'observacion' => '']; }
    $r = Arqueo::guardar([], [], $extras, $idCaja3);
    afirmar(isset($r['errores']['extras']));
    $r = Arqueo::guardar([], [], [['concepto' => '', 'valor' => '', 'observacion' => ''], ['concepto' => '', 'valor' => '0', 'observacion' => '']], $idCaja3);
    igual([], $r['errores']);
    igual(17, (int) Db::val('SELECT COUNT(*) FROM arqueo_detalle WHERE arqueo_id = ?', [$r['id']]));
});
Prueba::caso('PU-AQ-07', 'Un arqueo guardado y su detalle no se modifican ni se eliminan', function () use ($idCaja3) {
    $id = (int) Db::val('SELECT MAX(id) FROM arqueos');
    lanza(function () use ($id) { Db::exec('UPDATE arqueos SET total = 1 WHERE id = ?', [$id]); });
    lanza(function () use ($id) { Db::exec('DELETE FROM arqueos WHERE id = ?', [$id]); });
    lanza(function () use ($id) { Db::exec('UPDATE arqueo_detalle SET valor = 1 WHERE arqueo_id = ?', [$id]); });
    lanza(function () use ($id) { Db::exec('DELETE FROM arqueo_detalle WHERE arqueo_id = ?', [$id]); });
});

// ============================================================ PYG
Prueba::grupo('Sprint 3 · PYG mensual (9.1 a 9.3, CA-15, PD-07, PD-08)');
Prueba::caso('PU-PY-01', 'Semanas 01–08, 09–16, 17–24 y 25–fin de mes (30, 31, 28 y bisiesto 29)', function () {
    $s = Consolidado::semanas(2026, 3);
    igual(['2026-03-01', '2026-03-08'], [$s[0][2], $s[0][3]]);
    igual(['2026-03-09', '2026-03-16'], [$s[1][2], $s[1][3]]);
    igual(['2026-03-17', '2026-03-24'], [$s[2][2], $s[2][3]]);
    igual(['2026-03-25', '2026-03-31'], [$s[3][2], $s[3][3]]);
    igual('25 al 30', Consolidado::semanas(2026, 4)[3][4]);
    igual('25 al 28', Consolidado::semanas(2027, 2)[3][4]);
    igual('25 al 29', Consolidado::semanas(2028, 2)[3][4]);
    igual([1, 1, 2, 2, 3, 3, 4, 4], array_map(['Consolidado', 'semanaDe'], [1, 8, 9, 16, 17, 24, 25, 31]));
});
Prueba::caso('PU-PY-02', 'CA-15: ventas semanales automáticas (financieros + otros + artículos) y total = ventas − gastos', function () use ($gAnulado) {
    Db::exec('UPDATE gastos SET estado = 0, motivo_anulacion = ? WHERE id = ?', ['Prueba', $gAnulado]);
    $c = Pyg::consolidado(2026, 3);
    igual(1000 + 2000, $c['semanas'][1]['ventas']['total']);
    igual(1500 + 30000, $c['semanas'][2]['ventas']['total']);
    igual(30000, $c['semanas'][3]['ventas']['total']);
    igual(3000 + 12000, $c['semanas'][4]['ventas']['total']);
    igual(79500, $c['subVentas']);
    igual(45000, $c['subGastos'], 'el gasto anulado no debe sumar');
    igual(34500, $c['total']);
    igual('verde', $c['semaforo']);
    igual(40000, $c['gastos']['arriendo'][1]);
    igual(5000, $c['gastos']['otros'][4]);
});
Prueba::caso('PU-PY-03', 'Semáforo: verde si positivo, rojo si negativo', function () {
    igual('verde', Pyg::semaforo(1));
    igual('rojo', Pyg::semaforo(-1));
    igual('ambar', Pyg::semaforo(0));
});
Prueba::caso('PU-PY-04', 'Los gastos no se borran ni se editan: solo se anulan', function () use ($idCaja3) {
    $g = gasto_en(2026, 3, 3, 'internet', 80000, $idCaja3);
    lanza(function () use ($g) { Db::exec('DELETE FROM gastos WHERE id = ?', [$g]); });
    lanza(function () use ($g) { Db::exec('UPDATE gastos SET valor = 1 WHERE id = ?', [$g]); });
    Db::exec('UPDATE gastos SET estado = 0, motivo_anulacion = ? WHERE id = ?', ['Duplicado', $g]);
    igual(0, (int) Db::val('SELECT estado FROM gastos WHERE id = ?', [$g]));
    lanza(function () use ($g) { Db::exec('UPDATE gastos SET estado = 1 WHERE id = ?', [$g]); });
});
Prueba::caso('PU-PY-05', 'Mes de consulta: formato AAAA-MM válido o mes en curso', function () {
    igual([2026, 3], Consolidado::mesDe('2026-03'));
    igual([(int) date('Y'), (int) date('n')], Consolidado::mesDe('2026-13'));
    igual([(int) date('Y'), (int) date('n')], Consolidado::mesDe("2026-03' OR 1=1"));
    igual('marzo', Consolidado::nombreMes(3));
});

// ============================================================ reportes
Prueba::grupo('Sprint 3 · Reportes RF-REP-01 a 10');
$rep = function ($id, array $g) {
    list($f) = Reportes::filtros($id, $g);
    return Reportes::generar($id, $f);
};
$fila = function (array $r, $seccion, $col, $valor) {
    foreach ($r['secciones'][$seccion]['filas'] as $x) {
        if ($x[$col] === $valor) { return $x; }
    }
    throw new Exception('Fila no encontrada: ' . $valor);
};
Prueba::caso('PU-RP-01', 'RF-REP-01: ventas de servicios del período (financieros por tipo/plataforma y otros servicios)', function () use ($rep) {
    $r = $rep('servicios', ['desde' => '2026-03-01', 'hasta' => '2026-03-31']);
    igual(3, $r['secciones'][0]['total'][2]);
    igual(1400000, $r['secciones'][0]['total'][3]);
    igual(5500, $r['secciones'][0]['total'][4]);
    igual(2000, $r['secciones'][1]['total'][3]);
    igual(7500, end($r['resumen'])[1]);
    igual(3, count($r['secciones'][2]['filas']), 'días con ventas');
});
Prueba::caso('PU-RP-02', 'RF-REP-02: artículos con cantidad, unitario y total (una fila por precio)', function () use ($rep, $pA) {
    $r = $rep('articulos', ['desde' => '2026-03-01', 'hasta' => '2026-03-31']);
    igual(72000, $r['secciones'][0]['total'][6]);
    igual(14, $r['secciones'][0]['total'][4]);
    $sku = Db::val('SELECT sku FROM productos WHERE id = ?', [$pA]);
    $filasA = array_values(array_filter($r['secciones'][0]['filas'], function ($x) use ($sku) { return $x[0] === $sku; }));
    igual(2, count($filasA), 'dos precios distintos del mismo artículo');
});
Prueba::caso('PU-RP-03', 'RF-REP-03 / PD-08: utilidad neta del mes = ventas del mes − gastos del mes', function () use ($rep) {
    $r = $rep('utilidad_neta', ['anio' => '2026']);
    $marzo = $r['secciones'][0]['filas'][2];
    igual('Marzo 2026', $marzo[0]);
    igual(79500, $marzo[4]);
    igual(45000, $marzo[5]);
    igual(34500, $marzo[6]);
    igual(Pyg::consolidado(2026, 3)['total'], $marzo[6], 'Debe coincidir con el PYG');
});
Prueba::caso('PU-RP-04', 'RF-REP-10: utilidad bruta = (precio − costo) × unidades, con los valores de cada venta', function () use ($fila, $rep, $pA, $pB) {
    $r = $rep('utilidad_bruta', ['desde' => '2026-03-01', 'hasta' => '2026-03-31']);
    $a = $fila($r, 0, 0, Db::val('SELECT sku FROM productos WHERE id = ?', [$pA]));
    igual([4, 42000, 16000, 26000], [$a[3], $a[4], $a[5], $a[6]]);
    $b = $fila($r, 0, 0, Db::val('SELECT sku FROM productos WHERE id = ?', [$pB]));
    igual([10, 30000, 10000, 20000, 66.7], [$b[3], $b[4], $b[5], $b[6], $b[7]]);
    igual(46000, $r['secciones'][0]['total'][6]);
});
Prueba::caso('PU-RP-05', 'RF-REP-04 y 08: rankings ordenados por la métrica elegida', function () use ($rep, $pA, $pB) {
    $r = $rep('top_productos', ['desde' => '2026-03-01', 'hasta' => '2026-03-31', 'metrica' => 'cantidad']);
    igual(Db::val('SELECT sku FROM productos WHERE id = ?', [$pB]), $r['secciones'][0]['filas'][0][1]);
    $r = $rep('top_productos', ['desde' => '2026-03-01', 'hasta' => '2026-03-31', 'metrica' => 'valor']);
    igual(Db::val('SELECT sku FROM productos WHERE id = ?', [$pA]), $r['secciones'][0]['filas'][0][1]);
    $r = $rep('top_servicios', ['desde' => '2026-03-01', 'hasta' => '2026-03-31', 'metrica' => 'valor']);
    $valores = array_column($r['secciones'][0]['filas'], 4);
    $ord = $valores;
    rsort($ord);
    igual($ord, $valores);
    igual(7500, $r['secciones'][0]['total'][4]);
});
Prueba::caso('PU-RP-06', 'RF-REP-06: inventario valorizado a una fecha de corte (descuenta movimientos posteriores)', function () use ($fila, $rep, $idCaja3) {
    $p = producto_prueba(10, 2000, 5000);
    Db::exec('UPDATE productos SET creado_en = ? WHERE id = ?', ['2026-01-01 08:00:00', $p]);
    Db::tx(function () use ($p, $idCaja3) { Inventario::mover(['tipo' => 'compra', 'producto_id' => $p, 'cantidad' => 5, 'usuario_id' => $idCaja3]); });
    $sku = Db::val('SELECT sku FROM productos WHERE id = ?', [$p]);
    $hoy = $fila($rep('valorizado', []), 1, 0, $sku);
    igual([15, 2000, 30000], [$hoy[3], $hoy[4], $hoy[5]]);
    $ayer = $fila($rep('valorizado', ['corte' => date('Y-m-d', strtotime('-1 day'))]), 1, 0, $sku);
    igual([10, 20000], [$ayer[3], $ayer[5]]);
});
Prueba::caso('PU-RP-07', 'RF-REP-05 y 09: inventario actual y productos por reponer (stock ≤ mínimo)', function () use ($fila, $rep) {
    $p = producto_prueba(3, 1000, 2000, 5);
    $sku = Db::val('SELECT sku FROM productos WHERE id = ?', [$p]);
    $x = $fila($rep('reponer', []), 0, 0, $sku);
    igual([3, 5, 2, 2000], [$x[3], $x[4], $x[5], $x[6]]);
    $x = $fila($rep('inventario', ['q' => $sku]), 1, 0, $sku);
    igual(3, $x[3]);
});
Prueba::caso('PU-RP-08', 'RF-REP-07: movimientos agrupados por día, semana y mes con los mismos totales', function () use ($rep) {
    $tot = [];
    foreach (['dia', 'semana', 'mes'] as $a) {
        $r = $rep('movimientos', ['desde' => '2026-03-01', 'hasta' => '2026-03-31', 'agrupar' => $a]);
        $tot[$a] = [$r['secciones'][0]['total'][1], $r['secciones'][0]['total'][4]];
    }
    igual([3, 14], $tot['dia']);
    igual($tot['dia'], $tot['semana']);
    igual($tot['dia'], $tot['mes']);
});
Prueba::caso('PU-RP-09', 'Filtros: valores inválidos o con SQL se descartan y se usan los valores por defecto', function () {
    list($f, $e) = Reportes::filtros('movimientos', ['desde' => "2026-01-01' OR 1=1", 'tipo_mov' => 'x; DROP', 'agrupar' => 'año']);
    igual(date('Y-m-01'), $f['desde']);
    igual('', $f['tipo_mov']);
    igual('dia', $f['agrupar']);
    list($f, $e) = Reportes::filtros('valorizado', ['corte' => '2999-01-01']);
    igual(date('Y-m-d'), $f['corte']);
    afirmar(isset($e['corte']));
    list($f) = Reportes::filtros('utilidad_neta', ['anio' => '1999']);
    igual((int) date('Y'), $f['anio']);
    list($f) = Reportes::filtros('articulos', ['categoria' => '1 OR 1=1', 'q' => ['x']]);
    igual('', $f['categoria']);
    igual('', $f['q']);
});
Prueba::caso('PU-RP-10', 'El catálogo cubre RF-REP-01 a 10 y cada uno pertenece a un submenú del documento (sección 3)', function () {
    $codigos = array_column(Reportes::catalogo(), 0);
    sort($codigos);
    igual(['RF-REP-01', 'RF-REP-02', 'RF-REP-03', 'RF-REP-04', 'RF-REP-05', 'RF-REP-06', 'RF-REP-07', 'RF-REP-08', 'RF-REP-09', 'RF-REP-10'], $codigos);
    foreach (Reportes::catalogo() as $c) {
        afirmar(isset(Reportes::grupos()[$c[2]]));
    }
});

// ============================================================ Excel
Prueba::grupo('Sprint 3 · Exportación a Excel XLSX (PD-11)');
Prueba::caso('PU-XL-01', 'Genera un .xlsx válido con varias hojas, números como números y totales', function () {
    $ruta = APP_ROOT . '/storage/prueba_unitaria.xlsx';
    $x = new Xlsx();
    $x->hoja('Resumen', ['Concepto' => 'texto', 'Valor' => 'dinero'], [['Ventas', 26000000]], ['Título'], ['Total', 26000000]);
    $x->hoja('Detalle', ['N.º' => 'entero'], (function () { for ($i = 1; $i <= 3; $i++) { yield [$i]; } })());
    $x->guardar($ruta);
    $z = new ZipArchive();
    igual(true, $z->open($ruta));
    foreach (['[Content_Types].xml', 'xl/workbook.xml', 'xl/styles.xml', 'xl/worksheets/sheet1.xml', 'xl/worksheets/sheet2.xml'] as $parte) {
        afirmar($z->locateName($parte) !== false, 'falta ' . $parte);
    }
    $hoja = $z->getFromName('xl/worksheets/sheet1.xml');
    contiene('<v>26000000</v>', $hoja);
    afirmar(simplexml_load_string($hoja) !== false, 'XML de la hoja inválido');
    afirmar(simplexml_load_string($z->getFromName('xl/workbook.xml')) !== false);
    $z->close();
    unlink($ruta);
});
Prueba::caso('PU-XL-02', 'Seguridad: un texto que empieza con «=» queda como texto (no fórmula) y se escapa el XML', function () {
    $ruta = APP_ROOT . '/storage/prueba_unitaria.xlsx';
    $x = new Xlsx();
    $x->hoja('A/B:*?[x]', ['T' => 'texto'], [['=HYPERLINK("http://malo","clic")'], ['<b>&"\'' . "\x01"]]);
    $x->guardar($ruta);
    $z = new ZipArchive();
    $z->open($ruta);
    $hoja = $z->getFromName('xl/worksheets/sheet1.xml');
    afirmar(strpos($hoja, '<f>') === false, 'No debe haber fórmulas');
    contiene('t="inlineStr"', $hoja);
    contiene('&lt;b&gt;&amp;&quot;', $hoja);
    afirmar(simplexml_load_string($hoja) !== false, 'Caracteres de control rompen el XML');
    afirmar(strpos($z->getFromName('xl/workbook.xml'), 'name="A B    x "') !== false, 'Nombre de hoja no saneado');
    $z->close();
    unlink($ruta);
});

// ============================================================ resúmenes diarios
Prueba::grupo('Sprint 3 · Resúmenes diarios (rendimiento de reportes, 13.1)');
Prueba::caso('PU-RS-01', 'Los resúmenes diarios cuadran exactamente con el detalle de transacciones, otros servicios, ventas y movimientos', function () {
    $pares = [
        ['SELECT fecha, tipo_id, plataforma_id, COUNT(*) n, SUM(valor_transaccion) a, SUM(valor_servicio) b FROM transacciones GROUP BY fecha, tipo_id, plataforma_id',
         'SELECT fecha, tipo_id, plataforma_id, n, valor_transaccion a, valor_servicio b FROM resumen_transacciones WHERE n > 0'],
        ['SELECT fecha, servicio_id, COUNT(*) n, SUM(cantidad) a, SUM(valor_total) b FROM ventas_servicios GROUP BY fecha, servicio_id',
         'SELECT fecha, servicio_id, n, cantidad a, total b FROM resumen_otros WHERE n > 0'],
        ['SELECT fecha, producto_id, valor_unitario, COUNT(*) n, SUM(cantidad) a, SUM(valor_total) b, SUM(cantidad * costo_unitario) c FROM ventas GROUP BY fecha, producto_id, valor_unitario',
         'SELECT fecha, producto_id, valor_unitario, n, cantidad a, total b, costo c FROM resumen_ventas WHERE n > 0'],
        ['SELECT fecha, tipo, COUNT(*) n, SUM(cantidad) a, SUM(cantidad * costo_unitario) b FROM movimientos GROUP BY fecha, tipo',
         'SELECT fecha, tipo, n, cantidad a, valor_costo b FROM resumen_movimientos WHERE n > 0'],
    ];
    foreach ($pares as $x) {
        $norm = function ($filas) {
            $r = array_map(function ($f) { return implode('|', array_map('strval', $f)); }, $filas);
            sort($r);
            return $r;
        };
        $detalle = $norm(Db::all($x[0]));
        afirmar(count($detalle) > 0, 'sin datos para comparar');
        igual($detalle, $norm(Db::all($x[1])), 'resumen distinto del detalle');
    }
});
Prueba::caso('PU-RS-02', 'Al retirar registros de prueba, los resúmenes se descuentan (triggers de borrado)', function () use ($idCaja3) {
    $antes = (int) Db::val("SELECT COALESCE(SUM(valor_servicio), 0) FROM resumen_transacciones WHERE fecha = '2026-03-03'");
    $id = transaccion_en('2026-03-03', 700000, $idCaja3);
    igual($antes + 2000, (int) Db::val("SELECT SUM(valor_servicio) FROM resumen_transacciones WHERE fecha = '2026-03-03'"));
    Db::pdo()->exec('DROP TRIGGER IF EXISTS trg_tra_no_delete');
    try {
        Db::exec('DELETE FROM transacciones WHERE id = ?', [$id]);
    } finally {
        Db::pdo()->exec("CREATE TRIGGER trg_tra_no_delete BEFORE DELETE ON transacciones FOR EACH ROW
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las transacciones confirmadas no se eliminan'");
    }
    igual($antes, (int) Db::val("SELECT SUM(valor_servicio) FROM resumen_transacciones WHERE fecha = '2026-03-03'"));
});
