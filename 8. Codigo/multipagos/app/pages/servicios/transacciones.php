<?php
/**
 * RF-SER-TRA-01 a 06: registro de transacciones financieras y tarifa RN-SER-01 a 06.
 *   a=registro   formulario + transacciones del día (por defecto)
 *   a=historial  consulta histórica por fecha, tipo y plataforma (5.3)
 *   a=datos      bloques del historial (JSON)
 */
const RUTA_TRA = 'servicios/transacciones';
$accion = get('a', 'registro');
$u = Auth::user();
$hoy = Operacion::hoy();
$tipos = Db::all('SELECT id, nombre, regla, porcentaje FROM tipos_transaccion WHERE estado = 1 ORDER BY orden, nombre');
$plataformas = Db::all('SELECT id, nombre FROM plataformas WHERE estado = 1 ORDER BY orden, nombre');

// --------------------------------------------------------------------- historial
if ($accion === 'historial' || $accion === 'datos') {
    list($desde, $hasta, $errF) = Operacion::rangoFechas(get('desde'), get('hasta'));
    $f = ['desde' => $desde, 'hasta' => $hasta, 'tipo' => get_int('tipo') ?: '', 'plataforma' => get_int('plataforma') ?: ''];
    $where = ['t.fecha BETWEEN ? AND ?'];
    $params = [$desde, $hasta];
    if ($f['tipo'] !== '') { $where[] = 't.tipo_id = ?'; $params[] = (int) $f['tipo']; }
    if ($f['plataforma'] !== '') { $where[] = 't.plataforma_id = ?'; $params[] = (int) $f['plataforma']; }
    // Sin uniones: se recorre el índice (fecha, id) del más reciente al más antiguo (rendimiento con volumen)
    $base = 'FROM transacciones t WHERE ' . implode(' AND ', $where);
    $bloque = Bloques::consultar('t.id, t.creado_en, t.tipo_id, t.plataforma_id, t.valor_transaccion, t.valor_servicio, t.usuario_id',
        $base, $params, Orden::sql(['numero' => 't.id', 'fecha' => 't.creado_en', 'tipo' => '(SELECT x.nombre FROM tipos_transaccion x WHERE x.id = t.tipo_id)',
            'plataforma' => '(SELECT x.nombre FROM plataformas x WHERE x.id = t.plataforma_id)', 'valor' => 't.valor_transaccion',
            'servicio' => 't.valor_servicio', 'registro' => '(SELECT u.nombre FROM usuarios u WHERE u.id = t.usuario_id)'], 't.fecha DESC, t.id DESC', 't.id'), $accion === 'datos' ? Bloques::numero() : 0);
    $nomTipo = array_column(Db::all('SELECT id, nombre FROM tipos_transaccion'), 'nombre', 'id');
    $nomPlat = array_column(Db::all('SELECT id, nombre FROM plataformas'), 'nombre', 'id');
    $usuarios = Operacion::mapa('usuarios', array_column($bloque['filas'], 'usuario_id'));
    $bloque['filas'] = array_map(function ($t) use ($nomTipo, $nomPlat, $usuarios) {
        $t['tipo'] = $nomTipo[$t['tipo_id']];
        $t['plataforma'] = $nomPlat[$t['plataforma_id']];
        $t['usuario'] = $usuarios[(int) $t['usuario_id']]['nombre'];
        return ['d' => [
            ['t' => 'codigo', 'v' => (string) $t['id']],
            ['t' => 'texto', 'v' => date('d/m/Y H:i:s', strtotime($t['creado_en']))],
            ['t' => 'fuerte', 'v' => $t['tipo']],
            ['t' => 'texto', 'v' => $t['plataforma']],
            ['t' => 'num', 'v' => money($t['valor_transaccion'])],
            ['t' => 'num', 'v' => money($t['valor_servicio']), 'b' => 1],
            ['t' => 'texto', 'v' => $t['usuario']],
        ]];
    }, $bloque['filas']);
    if ($accion === 'datos') {
        Bloques::responder($bloque);
    }
    $totales = Db::one('SELECT COALESCE(SUM(t.n), 0) n, COALESCE(SUM(t.valor_servicio), 0) servicio, COALESCE(SUM(t.valor_transaccion), 0) transado
        FROM resumen_transacciones t WHERE ' . implode(' AND ', $where), $params);
    view('servicios/transacciones_historial', [
        'tituloPagina' => 'Historial de transacciones', 'subtitulo' => 'Servicios · Consulta por fecha, tipo y plataforma',
        'bloque' => $bloque, 'filtros' => $f, 'errF' => $errF, 'totales' => $totales, 'tipos' => $tipos, 'plataformas' => $plataformas,
        'urlDatos' => url(RUTA_TRA, ['a' => 'datos'] + array_filter($f, 'strlen')),
    ]);
    return;
}

// --------------------------------------------------------------------- registro
$puedeCrear = Acl::puede('servicios', 'crear');
$errores = [];
$form = ['tipo_id' => '', 'plataforma_id' => '', 'valor' => '0', 'valor_servicio' => '0'];

if (is_post()) {
    Acl::exigir('servicios', 'crear');
    Csrf::exigir(url(RUTA_TRA));
    $form = ['tipo_id' => (int) post('tipo_id', '0'), 'plataforma_id' => (int) post('plataforma_id', '0'), 'valor' => post('valor'),
        'valor_servicio' => post('valor_servicio', '0')];
    $tipo = null;
    foreach ($tipos as $t) {
        if ((int) $t['id'] === $form['tipo_id']) { $tipo = $t; }
    }
    if (!$tipo) {
        $errores['tipo_id'] = 'Seleccione el tipo de transacción.';
    }
    if (!in_array($form['plataforma_id'], array_map('intval', array_column($plataformas, 'id')), true)) {
        $errores['plataforma_id'] = 'Seleccione la plataforma.';
    }
    $valor = parse_money($form['valor']);
    if ($valor === null) {
        $errores['valor'] = 'Ingrese el valor en pesos: número entero, sin decimales ni negativos.';
    } elseif ($valor > Tarifa::MAXIMO) {
        $errores['valor'] = Tarifa::MENSAJE_MAXIMO;   // RN-SER-06 / CA-18
    } elseif ($valor <= 0) {
        $errores['valor'] = 'Ingrese el valor de la transacción.';
    }

    // Regla «manual» (p. ej. SOAT): el usuario digita el valor del servicio. En las demás se ignora lo que envíe el navegador.
    $digitado = null;
    if ($tipo && $tipo['regla'] === 'manual') {
        $digitado = trim($form['valor_servicio']) === '' ? null : parse_money($form['valor_servicio']);
        if ($digitado === null || $digitado > Tarifa::MAXIMO) {
            $errores['valor_servicio'] = 'Digite el valor del servicio en pesos: número entero, sin decimales ni negativos.';
        }
    }

    if (!$errores) {
        $servicio = Tarifa::porTipo($tipo, $valor, $digitado);
        $datos = ['tipo_id' => $form['tipo_id'], 'plataforma_id' => $form['plataforma_id'], 'valor_transaccion' => $valor];
        $confirmado = post('confirmar_duplicado') === '1';
        $previo = Operacion::duplicado('transacciones', $datos, $u['id']);
        if ($previo && !$confirmado) {
            $errores['duplicado'] = Operacion::mensajeDuplicado($previo);   // CA-16 / PD-03
        } else {
            $ahora = ahora();
            $id = Db::insert('INSERT INTO transacciones (fecha, creado_en, tipo_id, plataforma_id, valor_transaccion, valor_servicio, usuario_id)
                VALUES (?, ?, ?, ?, ?, ?, ?)', [substr($ahora, 0, 10), $ahora, $datos['tipo_id'], $datos['plataforma_id'], $valor, $servicio, $u['id']]);
            $nombres = Db::one('SELECT tt.nombre tipo, pl.nombre plataforma FROM tipos_transaccion tt, plataformas pl WHERE tt.id = ? AND pl.id = ?',
                [$datos['tipo_id'], $datos['plataforma_id']]);
            Audit::log($previo ? 'duplicado_confirmado' : 'registrar', 'servicios', 'transaccion', $id,
                'Transacción ' . $nombres['tipo'] . ' · ' . $nombres['plataforma'] . ' por ' . money($valor),
                ['valor_transaccion' => $valor, 'valor_servicio' => $servicio, 'regla' => Tarifa::descripcionTipo($tipo, $valor)]);
            flash('exito', 'Transacción N.º ' . $id . ' registrada. Valor del servicio: ' . money($servicio) . '.');
            terminar_formulario(url(RUTA_TRA));
        }
    }
}

$dia = Db::one('SELECT COUNT(*) n, COALESCE(SUM(valor_servicio), 0) servicio, COALESCE(SUM(valor_transaccion), 0) transado
    FROM transacciones WHERE fecha = ?', [$hoy]);
$recientes = Db::all('SELECT t.id, t.creado_en, tt.nombre tipo, pl.nombre plataforma, t.valor_transaccion, t.valor_servicio, us.nombre usuario
    FROM transacciones t JOIN tipos_transaccion tt ON tt.id = t.tipo_id JOIN plataformas pl ON pl.id = t.plataforma_id
    JOIN usuarios us ON us.id = t.usuario_id WHERE t.fecha = ? ORDER BY t.id DESC LIMIT 15', [$hoy]);

view('servicios/transacciones', [
    'tituloPagina' => 'Transacciones financieras', 'subtitulo' => 'Servicios · Registro de operación de billetera / plataforma',
    'form' => $form, 'errores' => $errores, 'tipos' => $tipos, 'plataformas' => $plataformas,
    'especiales' => array_values(array_filter($tipos, function ($t) { return $t['regla'] !== 'rangos'; })),
    'dia' => $dia, 'recientes' => $recientes, 'puedeCrear' => $puedeCrear,
]);
