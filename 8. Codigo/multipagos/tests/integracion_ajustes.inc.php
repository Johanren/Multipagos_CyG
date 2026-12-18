<?php
/**
 * Pruebas de integración de los ajustes solicitados por El Contratante el 25/11/2026
 * (HTTP contra el servidor real, cuentas qa_*). Se incluyen desde tests/integracion.php
 * después de los Sprints 2 y 3: reutilizan $enviar, $tipoId, $platId, $ultimaTra, $arqueo.
 * Lo que crean (tipos y conceptos «QA …») lo retiran ellas mismas; las transacciones y
 * arqueos de las cuentas qa_* los retira tests/limpiar_qa.php.
 */
$sufAj = date('His') . random_int(10, 99);
/** Registra una transacción confirmando el posible duplicado (estas pruebas repiten valores exactos). */
$transar = function ($tipo, $valor, array $extra = []) use ($admin, $enviar) {
    // La plataforma que corresponde al tipo por su palabra clave (ciclos de pruebas 1 y 2 del Sprint 2)
    $plats = Db::all('SELECT id, palabra_clave FROM plataformas WHERE estado = 1 ORDER BY orden');
    $nombre = (string) Db::val('SELECT nombre FROM tipos_transaccion WHERE id = ?', [$tipo]);
    $plat = '';
    foreach ($plats as $p) {
        if (Plataformas::coincide($nombre, $p['palabra_clave'], Plataformas::todasLasClaves($plats))) { $plat = (string) $p['id']; break; }
    }
    return $enviar($admin, 'servicios/transacciones', ['tipo_id' => $tipo, 'plataforma_id' => $plat, 'valor' => $valor, 'confirmar_duplicado' => '1'] + $extra);
};

Prueba::grupo('Ajustes 25/11 · Regla de cobro por tipo de transacción');

Prueba::caso('PI-RC-01', 'Giros a Venezuela: $100.000 → servicio $8.000 y $30.000 → $2.400 (8 %)', function () use ($admin, $transar, $tipoId, $ultimaTra) {
    foreach ([['100.000', 100000, 8000], ['30.000', 30000, 2400]] as $c) {
        $transar($tipoId('Giro Venezuela'), $c[0], ['valor_servicio' => '1']);
        contiene('Valor del servicio: ' . money($c[2]), $admin->cuerpo);
        $t = $ultimaTra();
        igual($c[1], (int) $t['valor_transaccion']);
        igual($c[2], (int) $t['valor_servicio']);
    }
});
Prueba::caso('PI-RC-02', 'Recargas de celular, recargas de apuestas y Transacción familiar quedan en $0 aunque el navegador envíe otro valor', function () use ($admin, $transar, $tipoId, $ultimaTra) {
    foreach (['Recargas Y Paquetes Ptm', 'Apuestas Puntored', 'Transacción familiar'] as $n) {
        $transar($tipoId($n), '450.000', ['valor_servicio' => '9.999']);
        contiene('Valor del servicio: $0', $admin->cuerpo, $n);
        $t = $ultimaTra();
        igual((int) $tipoId($n), (int) $t['tipo_id']);
        igual(0, (int) $t['valor_servicio'], $n);
    }
});
Prueba::caso('PI-RC-03', 'SOAT: sin valor digitado no se registra; con valor digitado se guarda ese valor', function () use ($admin, $transar, $tipoId, $ultimaTra, $contar) {
    $antes = $contar('transacciones');
    $transar($tipoId('Soat Practi'), '380.000', ['valor_servicio' => '']);
    contiene('Digite el valor del servicio', $admin->cuerpo);
    $transar($tipoId('Soat Practi'), '380.000', ['valor_servicio' => '-500']);
    contiene('Digite el valor del servicio', $admin->cuerpo);
    igual($antes, $contar('transacciones'));
    $transar($tipoId('Soat Practi'), '380.000', ['valor_servicio' => '17.500']);
    contiene('Valor del servicio: $17.500', $admin->cuerpo);
    igual(17500, (int) $ultimaTra()['valor_servicio']);
});
Prueba::caso('PI-RC-04', 'El formulario muestra la regla de cada tipo; Tu Llave y Efecty (inactivos) no se pueden registrar', function () use ($admin, $transar, $tipoId, $contar) {
    $admin->get('index.php?r=servicios/transacciones');
    afirmar(preg_match('/value="' . $tipoId('Giro Venezuela') . '" data-regla="porcentaje" data-porcentaje="8"/', $admin->cuerpo) === 1, 'Giro sin regla');
    contiene('data-regla="manual"', $admin->cuerpo);
    contiene('Tipos con regla propia', $admin->cuerpo);
    no_contiene('Recarga Tu Llave', $admin->cuerpo);
    no_contiene('Transacciones Efecty', $admin->cuerpo);
    $antes = $contar('transacciones');
    $transar($tipoId('Recarga Tu Llave'), '50.000', ['valor_servicio' => '1.000']);
    contiene('Seleccione el tipo de transacción', $admin->cuerpo);
    igual($antes, $contar('transacciones'));
});
Prueba::caso('PI-RC-05', 'Paramétrica de tipos: crear con porcentaje, editar la regla y desactivar; no existe la opción de eliminar', function () use ($admin, $sufAj) {
    $nombre = 'QA tipo ' . $sufAj;
    $admin->get('index.php?r=parametrizacion/tipos&a=nuevo');
    $admin->post('index.php?r=parametrizacion/tipos&a=nuevo', $admin->tokens('a=nuevo') + ['nombre' => $nombre, 'regla' => 'porcentaje', 'porcentaje' => '0', 'orden' => '900', 'estado' => '1']);
    contiene('Digite un porcentaje mayor a 0', $admin->cuerpo);
    $admin->post('index.php?r=parametrizacion/tipos&a=nuevo', $admin->tokens('a=nuevo') + ['nombre' => $nombre, 'regla' => 'porcentaje', 'porcentaje' => '2,5', 'orden' => '900', 'estado' => '1']);
    $t = Db::one('SELECT * FROM tipos_transaccion WHERE nombre = ?', [$nombre]);
    afirmar((bool) $t, 'no se creó');
    igual('porcentaje', $t['regla']);
    igual('2.50', $t['porcentaje']);
    $admin->get('index.php?r=servicios/transacciones');
    contiene('data-regla="porcentaje" data-porcentaje="2.5"', $admin->cuerpo);
    $admin->get('index.php?r=parametrizacion/tipos&a=editar&id=' . $t['id']);
    $admin->post('index.php?r=parametrizacion/tipos&a=editar&id=' . $t['id'], $admin->tokens('a=editar') + ['nombre' => $nombre, 'regla' => 'cero', 'porcentaje' => '9', 'orden' => '900', 'estado' => '0']);
    $t = Db::one('SELECT * FROM tipos_transaccion WHERE id = ?', [$t['id']]);
    igual('cero', $t['regla']);
    igual('0.00', $t['porcentaje'], 'el porcentaje solo se guarda con la regla de porcentaje');
    igual(0, (int) $t['estado']);
    afirmar((int) Db::val("SELECT COUNT(*) FROM bitacora WHERE entidad = 'tipo_transaccion' AND entidad_id = ? AND accion IN ('crear', 'editar')", [(string) $t['id']]) >= 2, 'sin bitácora');
    // Solo se activa o desactiva (30/11/2026): no hay botón de eliminar y la petición directa no borra nada
    $admin->get('index.php?r=parametrizacion/tipos');
    no_contiene('a=eliminar', $admin->cuerpo);
    $admin->post('index.php?r=parametrizacion/tipos&a=eliminar', $admin->tokens('id="acciones-tipos"') + ['id' => (string) $t['id']]);
    igual(1, (int) Db::val('SELECT COUNT(*) FROM tipos_transaccion WHERE id = ?', [$t['id']]));
    $admin->get('index.php?r=parametrizacion/tipos');
    $admin->post('index.php?r=parametrizacion/tipos&a=estado', $admin->tokens('id="acciones-tipos"') + ['id' => (string) $t['id']]);
    igual(1, (int) Db::val('SELECT estado FROM tipos_transaccion WHERE id = ?', [$t['id']]), 'activar');
    Db::exec('DELETE FROM tipos_transaccion WHERE id = ?', [$t['id']]); // limpieza del dato de prueba
});
Prueba::caso('PI-RC-06', 'El cajero y el auditor consultan las paramétricas nuevas, pero no las modifican', function () use ($cajero, $auditor) {
    foreach ([$cajero, $auditor] as $c) {
        igual(200, $c->get('index.php?r=parametrizacion/tipos')->estado);
        igual(200, $c->get('index.php?r=parametrizacion/conceptos')->estado);
        no_contiene('a=eliminar', $c->cuerpo);
        $t = $c->tokens();
        $c->post('index.php?r=parametrizacion/conceptos&a=nuevo', $t + ['nombre' => 'QA intruso', 'grupo' => 'Otros', 'orden' => '1', 'estado' => '1']);
        igual(403, $c->estado);
    }
    igual(0, (int) Db::val("SELECT COUNT(*) FROM conceptos_arqueo WHERE nombre = 'QA intruso'"));
});

Prueba::grupo('Ajustes 25/11 · Paramétrica de conceptos de arqueo');

Prueba::caso('PI-CQ-01', 'Crear un concepto lo agrega al arqueo; editarlo o desactivarlo no cambia los arqueos guardados', function () use ($admin, $arqueo, $ultimoArqueo, $sufAj) {
    $nombre = 'QA concepto ' . $sufAj;
    $admin->get('index.php?r=parametrizacion/conceptos&a=nuevo');
    $admin->post('index.php?r=parametrizacion/conceptos&a=nuevo', $admin->tokens('a=nuevo') + ['nombre' => $nombre, 'grupo' => 'Plataformas', 'orden' => '55', 'estado' => '1']);
    $c = Db::one('SELECT * FROM conceptos_arqueo WHERE nombre = ?', [$nombre]);
    afirmar((bool) $c, 'no se creó');
    igual('c' . $c['id'], $c['codigo']);
    $admin->get('index.php?r=arqueo/diario');
    contiene('name="valor[' . $c['codigo'] . ']"', $admin->cuerpo);
    afirmar(strpos($admin->cuerpo, 'Valor total en TUDINERO') < strpos($admin->cuerpo, $nombre), 'debe ir después de TUDINERO');
    $arqueo($admin, [$c['codigo'] => '1.234.000']);
    $a = $ultimoArqueo();
    igual($nombre, Db::val('SELECT concepto FROM arqueo_detalle WHERE arqueo_id = ? AND codigo = ?', [$a['id'], $c['codigo']]));
    igual('1234000', (string) Db::val('SELECT valor FROM arqueo_detalle WHERE arqueo_id = ? AND codigo = ?', [$a['id'], $c['codigo']]));
    // Editar el nombre: el arqueo guardado conserva el anterior
    $admin->get('index.php?r=parametrizacion/conceptos&a=editar&id=' . $c['id']);
    $admin->post('index.php?r=parametrizacion/conceptos&a=editar&id=' . $c['id'], $admin->tokens('a=editar') + ['nombre' => $nombre . ' editado', 'grupo' => 'Otros', 'orden' => '5', 'estado' => '1']);
    igual($nombre . ' editado', Db::val('SELECT nombre FROM conceptos_arqueo WHERE id = ?', [$c['id']]));
    igual($nombre, Db::val('SELECT concepto FROM arqueo_detalle WHERE arqueo_id = ? AND codigo = ?', [$a['id'], $c['codigo']]));
    // Desactivar (no hay opción de eliminar): desaparece del arqueo, el histórico lo conserva
    $admin->get('index.php?r=parametrizacion/conceptos');
    no_contiene('a=eliminar', $admin->cuerpo);
    $admin->post('index.php?r=parametrizacion/conceptos&a=eliminar', $admin->tokens('id="acciones-conceptos"') + ['id' => (string) $c['id']]);
    igual(1, (int) Db::val('SELECT COUNT(*) FROM conceptos_arqueo WHERE id = ?', [$c['id']]), 'la petición de eliminar no debe borrar');
    $admin->get('index.php?r=parametrizacion/conceptos');
    $admin->post('index.php?r=parametrizacion/conceptos&a=estado', $admin->tokens('id="acciones-conceptos"') + ['id' => (string) $c['id']]);
    igual(0, (int) Db::val('SELECT estado FROM conceptos_arqueo WHERE id = ?', [$c['id']]));
    $admin->get('index.php?r=arqueo/diario');
    no_contiene('name="valor[' . $c['codigo'] . ']"', $admin->cuerpo);
    $admin->get('index.php?r=arqueo/historico&a=ver&id=' . $a['id']);
    contiene(e($nombre), $admin->cuerpo);
    igual(1, (int) Db::val("SELECT COUNT(*) FROM bitacora WHERE entidad = 'concepto_arqueo' AND entidad_id = ? AND accion = 'desactivar'", [(string) $c['id']]));
    Db::exec('DELETE FROM conceptos_arqueo WHERE id = ?', [$c['id']]); // limpieza del dato de prueba
});
Prueba::caso('PI-CQ-02', 'Validaciones: nombre obligatorio y único (incluye «Valor total Ventas del día»), grupo válido', function () use ($admin) {
    $antes = (int) Db::val('SELECT COUNT(*) FROM conceptos_arqueo');
    foreach ([['', 'Otros', 'El nombre'], ['Billetes de $20.000', 'Billetes', 'Ya existe'], ['Valor total Ventas del día', 'Otros', 'Ya existe'], ['QA grupo', 'Tarjetas', 'El grupo']] as $c) {
        $admin->get('index.php?r=parametrizacion/conceptos&a=nuevo');
        $admin->post('index.php?r=parametrizacion/conceptos&a=nuevo', $admin->tokens('a=nuevo') + ['nombre' => $c[0], 'grupo' => $c[1], 'orden' => '1', 'estado' => '1']);
        contiene($c[2], $admin->cuerpo, '«' . $c[0] . '»');
    }
    igual($antes, (int) Db::val('SELECT COUNT(*) FROM conceptos_arqueo'));
});
