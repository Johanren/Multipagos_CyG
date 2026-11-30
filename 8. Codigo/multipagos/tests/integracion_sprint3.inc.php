<?php
/**
 * Pruebas de integración y seguridad del Sprint 3 (HTTP): arqueo de caja, PYG,
 * reportes y exportación a Excel. Se incluyen desde tests/integracion.php.
 * Los registros quedan a nombre de las cuentas qa_* (tests/limpiar_qa.php los retira).
 */
$ventasHoy = function () { $h = date('Y-m-d'); return Consolidado::ventasEntre($h, $h)['total']; };
$arqueo = function (Cliente $c, array $valores, array $extra = []) {
    $c->get('index.php?r=arqueo/diario');
    $datos = $c->tokens('data-arqueo') + $extra;
    foreach ($valores as $k => $v) {
        $datos['valor[' . $k . ']'] = $v;
    }
    return $c->post('index.php?r=arqueo/diario', $datos);
};
$ultimoArqueo = function () { return Db::one('SELECT * FROM arqueos ORDER BY id DESC LIMIT 1'); };
$gasto = function (Cliente $c, array $d, $mes = null) {
    $mes = $mes ?: date('Y-m');
    $c->get('index.php?r=pyg/gastos&mes=' . $mes);
    return $c->post('index.php?r=pyg/gastos&mes=' . $mes, $c->tokens('data-operacion') + $d + ['mes' => $mes]);
};

// ============================================================ arqueo
Prueba::grupo('Sprint 3 · Arqueo de caja (sección 8)');
Prueba::caso('PI-AQ-01', 'CA-14 / CA-19: total de $26.000.000 (con las ventas del día calculadas) queda cuadrado y en verde', function () use ($cajero, $arqueo, $ultimoArqueo, $ventasHoy) {
    $v = $ventasHoy();
    $arqueo($cajero, ['puntored' => '15.000.000', 'b100_50' => number_format(11000000 - $v, 0, '', '.'), 'ventas_dia' => '1']);
    contiene('Arqueo cuadrado', $cajero->cuerpo);
    $a = $ultimoArqueo();
    igual(26000000, (int) $a['total']);
    igual('cuadrado', $a['estado']);
    igual($v, (int) $a['ventas_dia'], 'Las ventas del día las calcula el servidor');
    $cajero->get('index.php?r=arqueo/historico&a=ver&id=' . $a['id']);
    contiene('t-verde">$26.000.000', $cajero->cuerpo);
    contiene('Valor total Ventas del día', $cajero->cuerpo);
});
Prueba::caso('PI-AQ-02', 'CA-20: $25.000.900 y $26.001.001 quedan «con diferencia», en rojo y con alerta', function () use ($cajero, $arqueo, $ultimoArqueo, $ventasHoy) {
    foreach ([25000900 => 'faltan $999.100', 26001001 => 'sobran $1 '] as $total => $msg) {
        $arqueo($cajero, ['puntored' => (string) ($total - $ventasHoy())]);
        contiene('El arqueo no cuadra: ' . $msg, $cajero->cuerpo);
        $a = $ultimoArqueo();
        igual($total, (int) $a['total']);
        igual('diferencia', $a['estado']);
        $cajero->get('index.php?r=arqueo/historico&a=ver&id=' . $a['id']);
        contiene('t-rojo">' . money($total), $cajero->cuerpo);
        contiene('aviso-error', $cajero->cuerpo);
    }
});
Prueba::caso('PI-AQ-03', 'RN-GEN-01: el navegador no puede imponer las ventas del día ni el total', function () use ($admin, $arqueo, $ultimoArqueo, $ventasHoy) {
    $arqueo($admin, ['ptm' => '1.000', 'ventas_dia' => '26.000.000'], ['total' => '26000000', 'estado' => 'cuadrado']);
    $a = $ultimoArqueo();
    igual($ventasHoy() + 1000, (int) $a['total']);
    igual('diferencia', $a['estado']);
});
Prueba::caso('PI-AQ-04', 'Validaciones: texto o negativos no se guardan; el formulario vuelve con el error marcado', function () use ($cajero, $arqueo) {
    $antes = (int) Db::val('SELECT COUNT(*) FROM arqueos');
    $arqueo($cajero, ['practi' => 'abc', 'm200' => '-100'], ['extra[0][concepto]' => '', 'extra[0][valor]' => '5000']);
    contiene('Valor entero en pesos', $cajero->cuerpo);
    contiene('El concepto es obligatorio', $cajero->cuerpo);
    igual($antes, (int) Db::val('SELECT COUNT(*) FROM arqueos'));
});
Prueba::caso('PI-AQ-05', 'Conceptos adicionales y observaciones se guardan; el texto malicioso se muestra escapado', function () use ($admin, $arqueo, $ultimoArqueo) {
    $arqueo($admin, ['otros' => '500'], ['obs[otros]' => '<script>alert(1)</script>', 'extra[0][concepto]' => 'Préstamo <b>QA</b>',
        'extra[0][valor]' => '2.000', 'extra[0][observacion]' => 'Devuelto']);
    $a = $ultimoArqueo();
    igual(1, (int) Db::val("SELECT COUNT(*) FROM arqueo_detalle WHERE arqueo_id = ? AND codigo = 'adicional' AND valor = 2000", [$a['id']]));
    $admin->get('index.php?r=arqueo/historico&a=ver&id=' . $a['id']);
    no_contiene('<script>alert(1)', $admin->cuerpo);
    contiene('Préstamo &lt;b&gt;QA&lt;/b&gt;', $admin->cuerpo);
});
Prueba::caso('PI-AQ-06', 'Histórico por fecha y estado con bloques de máximo 100', function () use ($admin) {
    $admin->get('index.php?r=arqueo/historico&estado=diferencia');
    igual(200, $admin->estado);
    contiene('Con diferencia', $admin->cuerpo);
    $admin->get('index.php?r=arqueo/historico&a=datos&bloque=0&desde=2026-01-01');
    $j = json_decode($admin->cuerpo, true);
    afirmar(is_array($j) && count($j['filas']) <= 100 && $j['total'] >= 4);
});
Prueba::caso('PI-AQ-07', 'Permisos (2.2): el cajero y el administrador registran; auditoría solo consulta', function () use ($auditor) {
    $auditor->get('index.php?r=arqueo/diario');
    igual(200, $auditor->estado);
    no_contiene('data-arqueo', $auditor->cuerpo);
    $auditor->post('index.php?r=arqueo/diario', $auditor->tokens() + ['valor[puntored]' => '26000000']);
    igual(403, $auditor->estado);
    igual(200, $auditor->get('index.php?r=arqueo/historico')->estado);
});

// ============================================================ PYG
Prueba::grupo('Sprint 3 · PYG: gastos y consolidado mensual (sección 9)');
Prueba::caso('PI-PY-01', 'Registrar gastos por semana; «Otros» exige descripción; valor 0 o texto se rechaza', function () use ($admin, $gasto) {
    $antes = (int) Db::val('SELECT COUNT(*) FROM gastos');
    $gasto($admin, ['semana' => '1', 'concepto' => 'otros', 'valor' => '10.000', 'descripcion' => '']);
    contiene('es obligatorio para «Otros»', $admin->cuerpo);
    $gasto($admin, ['semana' => '1', 'concepto' => 'arriendo', 'valor' => '0']);
    contiene('Ingrese el valor del gasto', $admin->cuerpo);
    $gasto($admin, ['semana' => '9', 'concepto' => 'luz', 'valor' => 'abc']);
    contiene('Seleccione la semana', $admin->cuerpo);
    contiene('Seleccione el concepto', $admin->cuerpo);
    igual($antes, (int) Db::val('SELECT COUNT(*) FROM gastos'));
    $gasto($admin, ['semana' => '2', 'concepto' => 'internet', 'valor' => '95.000', 'descripcion' => 'se ignora']);
    contiene('Gasto registrado: Internet por $95.000', $admin->cuerpo);
    igual('', Db::val('SELECT descripcion FROM gastos ORDER BY id DESC LIMIT 1'), 'La descripción solo aplica a «Otros»');
    $gasto($admin, ['semana' => '3', 'concepto' => 'otros', 'valor' => '7.500', 'descripcion' => 'Papelería del local']);
    igual($antes + 2, (int) Db::val('SELECT COUNT(*) FROM gastos'));
});
Prueba::caso('PI-PY-02', 'CA-15: el consolidado del mes calcula ventas semanales, subtotales y total = ventas − gastos', function () use ($admin) {
    list($a, $m) = [(int) date('Y'), (int) date('n')];
    $c = Pyg::consolidado($a, $m);
    $admin->get('index.php?r=pyg/consolidado&mes=' . date('Y-m'));
    igual(200, $admin->estado);
    contiene('Subtotal de ventas</span><strong>' . money($c['subVentas']), $admin->cuerpo);
    contiene('Subtotal de gastos</span><strong>' . money($c['subGastos']), $admin->cuerpo);
    contiene('data-semaforo="' . $c['semaforo'] . '">' . money($c['total']), $admin->cuerpo);
    igual($c['subVentas'] - $c['subGastos'], $c['total']);
    $semana = Consolidado::semanaDe(date('j'));
    afirmar($c['semanas'][$semana]['ventas']['total'] > 0, 'La semana actual debe tener las ventas de las pruebas');
});
Prueba::caso('PI-PY-03', 'Anular un gasto exige motivo y deja de sumar; el gasto no se borra', function () use ($admin) {
    $g = Db::one("SELECT * FROM gastos WHERE concepto = 'internet' AND estado = 1 ORDER BY id DESC LIMIT 1");
    $antes = Pyg::consolidado((int) date('Y'), (int) date('n'))['subGastos'];
    $admin->get('index.php?r=pyg/gastos&mes=' . date('Y-m'));
    $admin->post('index.php?r=pyg/gastos&a=anular&mes=' . date('Y-m'), $admin->tokens('a=anular') + ['id' => $g['id'], 'motivo' => '']);
    contiene('Escriba el motivo', $admin->cuerpo);
    igual(1, (int) Db::val('SELECT estado FROM gastos WHERE id = ?', [$g['id']]));
    $admin->post('index.php?r=pyg/gastos&a=anular&mes=' . date('Y-m'), $admin->tokens('a=anular') + ['id' => $g['id'], 'motivo' => 'Registrado dos veces']);
    contiene('Gasto anulado', $admin->cuerpo);
    igual($antes - (int) $g['valor'], Pyg::consolidado((int) date('Y'), (int) date('n'))['subGastos']);
    igual(1, (int) Db::val('SELECT COUNT(*) FROM gastos WHERE id = ?', [$g['id']]));
});
Prueba::caso('PI-PY-04', 'Permisos: el cajero no accede al PYG; auditoría consulta pero no registra ni anula', function () use ($cajero, $auditor) {
    igual(403, $cajero->get('index.php?r=pyg/consolidado')->estado);
    igual(200, $auditor->get('index.php?r=pyg/consolidado')->estado);
    $auditor->get('index.php?r=pyg/gastos');
    no_contiene('data-operacion', $auditor->cuerpo);
    $auditor->post('index.php?r=pyg/gastos', $auditor->tokens() + ['semana' => '1', 'concepto' => 'arriendo', 'valor' => '1000']);
    igual(403, $auditor->estado);
    $id = (string) Db::val('SELECT id FROM gastos WHERE estado = 1 ORDER BY id DESC LIMIT 1');
    $auditor->post('index.php?r=pyg/gastos&a=anular', $auditor->tokens() + ['id' => $id, 'motivo' => 'x']);
    igual(403, $auditor->estado);
});
Prueba::caso('PI-PY-05', 'No se registran gastos de meses futuros; un mes inválido muestra el mes en curso', function () use ($admin, $gasto) {
    $futuro = date('Y-m', strtotime(date('Y-m-01') . ' +1 month'));
    $antes = (int) Db::val('SELECT COUNT(*) FROM gastos');
    $gasto($admin, ['semana' => '1', 'concepto' => 'arriendo', 'valor' => '1000'], $futuro);
    contiene('meses futuros', $admin->cuerpo);
    igual($antes, (int) Db::val('SELECT COUNT(*) FROM gastos'));
    $admin->get("index.php?r=pyg/consolidado&mes=2026-13'%20OR%201=1");
    igual(200, $admin->estado);
    contiene(ucfirst(Consolidado::nombreMes(date('n'))) . ' de ' . date('Y'), $admin->cuerpo);
});

// ============================================================ reportes
Prueba::grupo('Sprint 3 · Reportes RF-REP-01 a 10 y exportación a Excel');
Prueba::caso('PI-RP-01', 'Los 10 reportes responden para administración y auditoría, con fecha de generación', function () use ($admin, $auditor) {
    foreach (Reportes::catalogo() as $id => $c) {
        foreach ([$admin, $auditor] as $cli) {
            $cli->get('index.php?r=reportes/' . $c[2] . '&rep=' . $id);
            igual(200, $cli->estado, $c[0]);
            contiene($c[0], $cli->cuerpo);
            contiene('Generado el', $cli->cuerpo);
            no_contiene('SQLSTATE', $cli->cuerpo);
        }
    }
});
Prueba::caso('PI-RP-02', 'PD-11: cada reporte se descarga como Excel .xlsx válido y la exportación queda en la bitácora', function () use ($admin) {
    foreach (Reportes::catalogo() as $id => $c) {
        $admin->get('index.php?r=reportes/' . $c[2] . '&rep=' . $id . '&exportar=xlsx');
        igual(200, $admin->estado);
        contiene('spreadsheetml.sheet', $admin->encabezado('content-type'));
        contiene('attachment; filename="reporte_', $admin->encabezado('content-disposition'));
        $tmp = APP_ROOT . '/storage/prueba_' . $id . '.xlsx';
        file_put_contents($tmp, $admin->cuerpo);
        $z = new ZipArchive();
        igual(true, $z->open($tmp), $c[0] . ' no es un archivo válido');
        afirmar(simplexml_load_string($z->getFromName('xl/workbook.xml')) !== false);
        contiene($c[1], $z->getFromName('xl/worksheets/sheet1.xml'));
        $z->close();
        unlink($tmp);
    }
    afirmar((int) Db::val("SELECT COUNT(*) FROM bitacora WHERE accion = 'exportar' AND creado_en >= NOW() - INTERVAL 2 MINUTE") >= 10);
});
Prueba::caso('PI-RP-03', 'Permisos (2.2): el cajero no ve reportes (ni en el menú ni por URL ni exportando)', function () use ($cajero) {
    $cajero->get('index.php?r=inicio');
    no_contiene('r=reportes%2F', $cajero->cuerpo);
    igual(403, $cajero->get('index.php?r=reportes/ventas')->estado);
    igual(403, $cajero->get('index.php?r=reportes/inventario&rep=valorizado&exportar=xlsx')->estado);
});
Prueba::caso('PI-RP-04', 'Coherencia: la utilidad neta del mes en el reporte coincide con el PYG', function () use ($admin) {
    $c = Pyg::consolidado((int) date('Y'), (int) date('n'));
    $admin->get('index.php?r=reportes/utilidad&rep=utilidad_neta&anio=' . date('Y'));
    contiene('Utilidad del último mes</span><strong>' . money($c['total']), $admin->cuerpo);
});
Prueba::caso('PI-RP-05', 'Coherencia: ventas de servicios y de artículos del día cuadran con los registros', function () use ($admin) {
    $h = date('Y-m-d');
    $v = Consolidado::ventasEntre($h, $h);
    $admin->get('index.php?r=reportes/ventas&rep=servicios&desde=' . $h . '&hasta=' . $h);
    contiene('Total ventas de servicios</span><strong>' . money($v['financieros'] + $v['otros']), $admin->cuerpo);
    $admin->get('index.php?r=reportes/ventas&rep=articulos&desde=' . $h . '&hasta=' . $h);
    contiene('Total vendido</span><strong>' . money($v['articulos']), $admin->cuerpo);
});
Prueba::caso('PI-RP-06', 'Filtros manipulados o con SQL no rompen los reportes ni filtran datos', function () use ($admin) {
    foreach (["reportes/ventas&rep=servicios&desde=2026-01-01'%20OR%201=1--&tipo=1%20OR%201=1",
              "reportes/inventario&rep=valorizado&corte=2999-12-31&categoria=abc",
              "reportes/movimientos&rep=movimientos&agrupar=%3Cscript%3E&tipo_mov=venta%27--",
              "reportes/rotacion&rep=top_productos&metrica=1;DROP&q=%27%20UNION%20SELECT%20password_hash%20FROM%20usuarios--",
              "reportes/utilidad&rep=utilidad_neta&anio=99999", "reportes/ventas&rep=no_existe"] as $r) {
        $admin->get('index.php?r=' . $r);
        igual(200, $admin->estado, $r);
        no_contiene('SQLSTATE', $admin->cuerpo);
        no_contiene('$argon2', $admin->cuerpo);
        no_contiene('<script>', strip_tags($admin->cuerpo, '<script>') === $admin->cuerpo ? '' : preg_replace('#<script[^>]*src=[^>]*></script>|<script type="application/json"[^<]*</script>#', '', $admin->cuerpo));
    }
});

// ============================================================ transversal Sprint 3
Prueba::grupo('Sprint 3 · Seguridad y reglas transversales');
Prueba::caso('PI-S3-01', 'RN-GEN-04 / PD-04: guardar arqueo, registrar y anular gastos piden confirmación', function () use ($admin) {
    $admin->get('index.php?r=arqueo/diario');
    afirmar(preg_match('/<form[^>]+data-arqueo[^>]+data-confirmar="[^"]+"/s', $admin->cuerpo) === 1, 'arqueo sin confirmación');
    $admin->get('index.php?r=pyg/gastos');
    afirmar(preg_match('/<form[^>]+data-operacion="gasto" data-confirmar="[^"]+"/s', $admin->cuerpo) === 1, 'gastos sin confirmación');
    contiene('data-confirmar="¿Anular este gasto?', $admin->cuerpo);
});
Prueba::caso('PI-S3-02', 'Sin tokens o desde otro sitio: arqueo y gastos se rechazan sin guardar', function () use ($admin) {
    $a = (int) Db::val('SELECT COUNT(*) FROM arqueos');
    $g = (int) Db::val('SELECT COUNT(*) FROM gastos');
    $admin->post('index.php?r=arqueo/diario', ['valor[puntored]' => '26000000']);
    igual(403, $admin->estado);
    $admin->get('index.php?r=pyg/gastos');
    $t = $admin->tokens('data-operacion');
    $admin->origen = 'https://atacante.example';
    $admin->post('index.php?r=pyg/gastos', $t + ['semana' => '1', 'concepto' => 'arriendo', 'valor' => '1000']);
    $admin->origen = null;
    igual(403, $admin->estado);
    igual([$a, $g], [(int) Db::val('SELECT COUNT(*) FROM arqueos'), (int) Db::val('SELECT COUNT(*) FROM gastos')]);
});
Prueba::caso('PI-S3-03', 'Doble envío del arqueo: el mismo formulario guarda una sola vez', function () use ($cajero) {
    $cajero->get('index.php?r=arqueo/diario');
    $d = $cajero->tokens('data-arqueo') + ['valor[practi]' => '777'];
    $antes = (int) Db::val('SELECT COUNT(*) FROM arqueos');
    $cajero->post('index.php?r=arqueo/diario', $d);
    $cajero->post('index.php?r=arqueo/diario', $d);
    contiene('ya había sido enviado', $cajero->cuerpo);
    igual($antes + 1, (int) Db::val('SELECT COUNT(*) FROM arqueos'));
});
Prueba::caso('PI-S3-04', 'Módulos apagados en la consola (reportes, arqueo, PYG) quedan bloqueados (423)', function () use ($admin) {
    foreach (['reportes' => 'reportes/ventas', 'arqueo' => 'arqueo/diario', 'pyg' => 'pyg/consolidado'] as $m => $r) {
        Db::exec('UPDATE modulos SET habilitado = 0 WHERE codigo = ?', [$m]);
        igual(423, $admin->get('index.php?r=' . $r)->estado, $m);
        Db::exec('UPDATE modulos SET habilitado = 1 WHERE codigo = ?', [$m]);
        igual(200, $admin->get('index.php?r=' . $r)->estado, $m);
    }
});
Prueba::caso('PI-S3-05', 'RN-GEN-07: arqueos, gastos y anulaciones quedan en la bitácora con su usuario', function () {
    afirmar((int) Db::val("SELECT COUNT(*) FROM bitacora WHERE accion = 'arqueo' AND usuario_nombre LIKE '%qa\\_cajero%' AND creado_en >= NOW() - INTERVAL 10 MINUTE") >= 3);
    afirmar((int) Db::val("SELECT COUNT(*) FROM bitacora WHERE accion = 'registrar' AND entidad = 'gasto' AND creado_en >= NOW() - INTERVAL 10 MINUTE") >= 2);
    afirmar((int) Db::val("SELECT COUNT(*) FROM bitacora WHERE accion = 'anular' AND entidad = 'gasto' AND detalle LIKE '%Registrado dos veces%'") >= 1);
});
