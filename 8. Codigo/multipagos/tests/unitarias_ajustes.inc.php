<?php
/**
 * Pruebas unitarias de los ajustes solicitados por El Contratante el 25/11/2026:
 * regla de cobro por tipo de transacción y paramétrica de conceptos de arqueo.
 * Se incluyen desde tests/unitarias.php (base de datos de pruebas).
 */
Prueba::grupo('Ajustes 25/11 · Regla de cobro por tipo de transacción');

Prueba::caso('PU-RC-01', 'Giros a Venezuela: 8 % del valor ($100.000 → $8.000; $30.000 → $2.400)', function () {
    $giro = Db::one("SELECT * FROM tipos_transaccion WHERE nombre = 'Giro Venezuela'");
    igual('porcentaje', $giro['regla']);
    igual(8000, Tarifa::porTipo($giro, 100000));
    igual(2400, Tarifa::porTipo($giro, 30000));
    igual(988, Tarifa::porTipo($giro, 12345), 'se redondea al peso más cercano');
    igual(80000, Tarifa::porTipo($giro, 1000000));
});
Prueba::caso('PU-RC-02', 'Recargas de celular, recargas de apuestas y Transacción familiar: siempre $0', function () {
    $tipos = Db::all("SELECT * FROM tipos_transaccion WHERE nombre LIKE 'Recargas Y Paquetes%' OR nombre LIKE 'Apuestas%' OR nombre = 'Transacción familiar'");
    igual(8, count($tipos));
    foreach ($tipos as $t) {
        igual('cero', $t['regla'], $t['nombre']);
        foreach ([5000, 50000, 450000, 1000000] as $v) {
            igual(0, Tarifa::porTipo($t, $v), $t['nombre'] . ' ' . $v);
        }
    }
    igual(1, (int) Db::val("SELECT estado FROM tipos_transaccion WHERE nombre = 'Transacción familiar'"));
});
Prueba::caso('PU-RC-03', 'SOAT: el valor del servicio lo digita el usuario; sin él no se calcula', function () {
    foreach (Db::all("SELECT * FROM tipos_transaccion WHERE nombre LIKE 'Soat%'") as $t) {
        igual('manual', $t['regla']);
        igual(null, Tarifa::porTipo($t, 250000), 'sin valor digitado');
        igual(17500, Tarifa::porTipo($t, 250000, 17500));
        igual(0, Tarifa::porTipo($t, 250000, 0));
        igual(null, Tarifa::porTipo($t, 250000, -1));
        igual(null, Tarifa::porTipo($t, 250000, '17500'), 'solo enteros validados por el servidor');
    }
});
Prueba::caso('PU-RC-04', 'Los demás tipos siguen con la tabla por rangos (RN-SER-01 a 05) y el máximo de $1.000.000', function () {
    $t = Db::one("SELECT * FROM tipos_transaccion WHERE nombre = 'Bancos Ptm'");
    igual('rangos', $t['regla']);
    foreach ([[5000, 0], [10000, 1000], [400000, 1500], [600000, 2000], [800000, 3000], [1000000, 3000]] as $c) {
        igual($c[1], Tarifa::porTipo($t, $c[0]));
    }
    igual(null, Tarifa::porTipo($t, 1000001), 'RN-SER-06');
    igual(null, Tarifa::porTipo(['regla' => 'cero'], 1000001), 'el máximo aplica a todas las reglas');
});
Prueba::caso('PU-RC-05', 'Tu Llave y Efecty quedan creados pero inactivos hasta su aprobación', function () {
    foreach (['Recarga Tu Llave', 'Transacciones Efecty'] as $n) {
        $t = Db::one('SELECT * FROM tipos_transaccion WHERE nombre = ?', [$n]);
        afirmar((bool) $t, $n . ' no existe');
        igual(0, (int) $t['estado'], $n);
    }
});
Prueba::caso('PU-RC-06', 'Texto de la regla para pantallas y bitácora', function () {
    igual('8 % del valor de la transacción', Tarifa::descripcionTipo(['regla' => 'porcentaje', 'porcentaje' => '8.00']));
    igual('2,5 % del valor de la transacción', Tarifa::descripcionTipo(['regla' => 'porcentaje', 'porcentaje' => '2.50']));
    igual('Tabla por rangos · RN-SER-02', Tarifa::descripcionTipo(['regla' => 'rangos'], 450000));
    igual('Sin valor de venta ($0)', Tarifa::descripcionTipo(['regla' => 'cero']));
});

Prueba::grupo('Ajustes 25/11 · Conceptos de arqueo desde la paramétrica');

Prueba::caso('PU-CQ-01', 'El arqueo trae «Ventas del día» y los 16 conceptos iniciales, en el orden del documento', function () {
    Arqueo::recargar();
    $c = Arqueo::conceptos();
    igual(17, count($c));
    igual('ventas_dia', array_keys($c)[0]);
    igual(['practi', 'puntored', 'ptm', 'moviired', 'tudinero', 'b100_50', 'b20', 'b10', 'b5', 'b2', 'm500_1000', 'm200', 'm100_50',
        'moneda_interna', 'hay_por_ahi', 'otros'], array_slice(array_keys($c), 1));
    igual('Plataformas', Arqueo::grupo('ptm'));
    igual('Billetes', Arqueo::grupo('b20'));
    igual('Calculado', Arqueo::grupo('ventas_dia'));
});
Prueba::caso('PU-CQ-02', 'Un concepto nuevo aparece en su grupo; uno inactivo o eliminado ya no; el histórico se conserva', function () {
    $id = Db::insert("INSERT INTO conceptos_arqueo (codigo, nombre, grupo, orden, estado) VALUES ('pu_cq', 'Valor total en EFECTY (prueba)', 'Plataformas', 55, 1)");
    try {
        Arqueo::recargar();
        $c = array_keys(Arqueo::conceptos());
        igual(array_search('tudinero', $c, true) + 1, array_search('pu_cq', $c, true), 'va después de TUDINERO (orden 55)');
        $ventas = Consolidado::ventasEntre(date('Y-m-d'), date('Y-m-d'))['total'];
        $r = Arqueo::guardar(['pu_cq' => '26.000.000', 'b20' => '0'], [], [], 1);
        igual([], $r['errores']);
        igual(26000000 + $ventas, $r['total']);
        igual('Valor total en EFECTY (prueba)', Db::val("SELECT concepto FROM arqueo_detalle WHERE arqueo_id = ? AND codigo = 'pu_cq'", [$r['id']]));
        Db::exec('UPDATE conceptos_arqueo SET estado = 0 WHERE id = ?', [$id]);
        Arqueo::recargar();
        afirmar(!isset(Arqueo::conceptos()['pu_cq']), 'el inactivo no debe aparecer');
        Db::exec('DELETE FROM conceptos_arqueo WHERE id = ?', [$id]);
        igual('26000000', (string) Db::val("SELECT valor FROM arqueo_detalle WHERE arqueo_id = ? AND codigo = 'pu_cq'", [$r['id']]), 'el arqueo guardado conserva el concepto');
    } finally {
        Db::exec('DELETE FROM conceptos_arqueo WHERE id = ?', [$id]);
        Arqueo::recargar();
    }
});

Prueba::grupo('Ajustes 27/11 · Ambientes DEV, QA y PROD');

Prueba::caso('PU-AM-01', 'Los tres ambientes viven en la misma base y se separan por prefijo de tablas (sin prefijo, qa_, uat_, prod_)', function () {
    $l = Ambientes::lista();
    igual(['dev', 'qa', 'uat', 'prod'], array_keys($l));
    igual(['', 'qa_', 'uat_', 'prod_'], array_column($l, 'prefijo'));
    igual(1, count(array_unique(array_column($l, 'db'))), 'una sola base de datos');
    igual("SELECT u.nombre, 'ventas' FROM qa_usuarios u JOIN qa_ventas v ON v.usuario_id = u.id",
        Ambientes::sql("SELECT u.nombre, 'ventas' FROM usuarios u JOIN ventas v ON v.usuario_id = u.id", 'qa_'), 'lo que está entre comillas no cambia');
    igual('SELECT ventas_dia FROM prod_arqueos', Ambientes::sql('SELECT ventas_dia FROM arqueos', 'prod_'), 'columnas parecidas no cambian');
    contiene('prod_trg_tra_no_delete BEFORE DELETE ON prod_transacciones', Ambientes::sql('CREATE TRIGGER trg_tra_no_delete BEFORE DELETE ON transacciones', 'prod_'));
    igual('SELECT * FROM ventas', Ambientes::sql('SELECT * FROM ventas'), 'este proceso trabaja como DEV');
    afirmar(!Ambientes::existe('otro') && !Ambientes::existe(['dev']));
});
Prueba::caso('PU-AM-02', 'Restablecer conserva solo usuarios, cuentas de consola y roles; la estructura esperada sale de los scripts', function () {
    igual(['usuarios', 'consola_usuarios', 'roles'], Ambientes::CONSERVAR);
    $t = Ambientes::tablasEsperadas();
    foreach (['usuarios', 'transacciones', 'conceptos_arqueo', 'bitacora'] as $x) {
        afirmar(in_array($x, $t, true), $x);
    }
    igual(11, count(Ambientes::scripts()));
});

// ---------------------------------------------------------------- ciclo de pruebas 1 del Sprint 2 (14/12/2026)
Prueba::grupo('Ciclo de pruebas 1 del Sprint 2');
Prueba::caso('PU-CP-01', 'La palabra clave de la plataforma filtra los tipos (sin mayúsculas ni tildes; vacía = todos)', function () {
    afirmar(Plataformas::coincide('Deposito Nequi Puntored', 'PUNTORED'), 'Puntored');
    afirmar(Plataformas::coincide('DEPÓSITO DE NEQUI EN PUNTORED', 'puntored'), 'mayúsculas y tildes');
    afirmar(!Plataformas::coincide('Bancos Ptm', 'PUNTORED'), 'PTM no es de Puntored');
    afirmar(Plataformas::coincide('Recargas Y Paquetes Moviired', 'MOVI, MOVIIRED'), 'varias palabras');
    afirmar(Plataformas::coincide('Giro Venezuela', ''), 'sin palabra clave = todos');
    igual('PUNTORED, MOVI', Plataformas::normalizarClaves(' puntored ,, Movi , PUNTORED '));
});
Prueba::caso('PU-CP-02', 'Transacciones y ventas solo se modifican desde la edición del Administrador (@mp_edicion)', function () {
    $t = Db::one('SELECT id, valor_servicio FROM transacciones ORDER BY id DESC LIMIT 1');
    if (!$t) { return; }
    lanza(function () use ($t) { Db::exec('UPDATE transacciones SET valor_servicio = valor_servicio WHERE id = ?', [$t['id']]); });
    Db::tx(function () use ($t) {
        Db::conEdicion(function () use ($t) { Db::exec('UPDATE transacciones SET valor_servicio = ? WHERE id = ?', [$t['valor_servicio'], $t['id']]); });
    });
    lanza(function () use ($t) { Db::exec('UPDATE transacciones SET valor_servicio = valor_servicio WHERE id = ?', [$t['id']]); }, 'la edición se cierra al terminar');
    lanza(function () { Db::exec('DELETE FROM transacciones ORDER BY id DESC LIMIT 1'); }, 'eliminar sigue prohibido');
});
Prueba::caso('PU-CP-03', 'Los resúmenes de transacciones y ventas cuadran con el detalle después de corregir', function () {
    $x = Db::one('SELECT (SELECT COUNT(*) FROM transacciones WHERE estado = 1) a, (SELECT COALESCE(SUM(n), 0) FROM resumen_transacciones) b,
        (SELECT COALESCE(SUM(valor_servicio), 0) FROM transacciones WHERE estado = 1) c, (SELECT COALESCE(SUM(valor_servicio), 0) FROM resumen_transacciones) d,
        (SELECT COALESCE(SUM(cantidad), 0) FROM ventas WHERE estado = 1) e, (SELECT COALESCE(SUM(cantidad), 0) FROM resumen_ventas) f,
        (SELECT COALESCE(SUM(valor_total), 0) FROM ventas WHERE estado = 1) g, (SELECT COALESCE(SUM(total), 0) FROM resumen_ventas) h');
    igual((string) $x['a'], (string) $x['b']); igual((string) $x['c'], (string) $x['d']);
    igual((string) $x['e'], (string) $x['f']); igual((string) $x['g'], (string) $x['h']);
});

// ---------------------------------------------------------------- ciclo de pruebas 2 del Sprint 2 (17/12/2026)
Prueba::grupo('Ciclo de pruebas 2 del Sprint 2');
Prueba::caso('PU-CP-04', 'Plataforma sin palabra clave («NO APLICA»): solo los tipos que no son de ninguna otra plataforma', function () {
    $todas = 'PUNTORED, PRACTI, PTM, MOVI';
    afirmar(Plataformas::coincide('Giro Venezuela', '', $todas), 'Giro Venezuela sí');
    afirmar(Plataformas::coincide('Transacción familiar', '', $todas), 'Transacción familiar sí');
    afirmar(!Plataformas::coincide('Deposito Nequi Puntored', '', $todas), 'un tipo de Puntored no');
    afirmar(!Plataformas::coincide('Recargas Y Paquetes Moviired', '', $todas), 'un tipo de Movii no');
    afirmar(Plataformas::coincide('Bancos Ptm', 'PTM', $todas), 'con palabra clave sigue igual');
});
Prueba::caso('PU-CP-05', 'Las operaciones tienen estado (vigente/anulado) y los resúmenes solo cuentan las vigentes', function () {
    foreach (['transacciones', 'ventas_servicios', 'ventas', 'movimientos'] as $t) {
        igual('1', (string) Db::val("SELECT COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'estado'",
            [Ambientes::prefijo() . $t]), $t);
    }
    $t = Db::one('SELECT * FROM transacciones WHERE estado = 1 ORDER BY id DESC LIMIT 1');
    if (!$t) { return; }
    $n = function () use ($t) { return (int) Db::val('SELECT n FROM resumen_transacciones WHERE fecha = ? AND tipo_id = ? AND plataforma_id = ?', [$t['fecha'], $t['tipo_id'], $t['plataforma_id']]); };
    $antes = $n();
    Db::tx(function () use ($t) { Db::conEdicion(function () use ($t) { Db::exec('UPDATE transacciones SET estado = 0 WHERE id = ?', [$t['id']]); }); });
    igual($antes - 1, $n(), 'anulada resta');
    Db::tx(function () use ($t) { Db::conEdicion(function () use ($t) { Db::exec('UPDATE transacciones SET estado = 1 WHERE id = ?', [$t['id']]); }); });
    igual($antes, $n(), 'habilitada suma de nuevo');
    lanza(function () { Db::exec('UPDATE movimientos SET estado = estado ORDER BY id DESC LIMIT 1'); }, 'movimientos protegidos');
    lanza(function () { Db::exec('UPDATE ventas_servicios SET estado = estado ORDER BY id DESC LIMIT 1'); }, 'otros servicios protegidos');
});
