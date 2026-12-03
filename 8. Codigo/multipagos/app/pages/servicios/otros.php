<?php
/**
 * RF-SER-OTR-01 a 05: fotocopias, impresiones y escáner.
 * El valor unitario es el precio vigente del servicio de Papelería (PD-09);
 * el total = cantidad × unitario lo calcula el servidor.
 */
const RUTA_OTR = 'servicios/otros';
$accion = get('a', 'registro');
$u = Auth::user();
$hoy = Operacion::hoy();
$servicios = Db::all("SELECT id, nombre, precio_unitario FROM servicios WHERE tipo = 'Papelería' AND estado = 1 ORDER BY nombre");
$todos = Db::all("SELECT id, nombre FROM servicios WHERE tipo = 'Papelería' ORDER BY nombre");

if ($accion === 'historial' || $accion === 'datos') {
    list($desde, $hasta, $errF) = Operacion::rangoFechas(get('desde'), get('hasta'));
    $f = ['desde' => $desde, 'hasta' => $hasta, 'servicio' => get_int('servicio') ?: ''];
    $where = ['v.fecha BETWEEN ? AND ?'];
    $params = [$desde, $hasta];
    if ($f['servicio'] !== '') { $where[] = 'v.servicio_id = ?'; $params[] = (int) $f['servicio']; }
    $base = 'FROM ventas_servicios v WHERE ' . implode(' AND ', $where);
    $bloque = Bloques::consultar('v.id, v.creado_en, v.servicio_id, v.cantidad, v.valor_unitario, v.valor_total, v.usuario_id',
        $base, $params, Orden::sql(['numero' => 'v.id', 'fecha' => 'v.creado_en', 'servicio' => '(SELECT s.nombre FROM servicios s WHERE s.id = v.servicio_id)',
            'cantidad' => 'v.cantidad', 'unitario' => 'v.valor_unitario', 'total' => 'v.valor_total', 'registro' => '(SELECT u.nombre FROM usuarios u WHERE u.id = v.usuario_id)'],
            'v.fecha DESC, v.id DESC', 'v.id'), $accion === 'datos' ? Bloques::numero() : 0);
    $nomServ = array_column(Db::all('SELECT id, nombre FROM servicios'), 'nombre', 'id');
    $usuarios = Operacion::mapa('usuarios', array_column($bloque['filas'], 'usuario_id'));
    $bloque['filas'] = array_map(function ($v) use ($nomServ, $usuarios) {
        $v['servicio'] = $nomServ[$v['servicio_id']];
        $v['usuario'] = $usuarios[(int) $v['usuario_id']]['nombre'];
        return ['d' => [
            ['t' => 'codigo', 'v' => (string) $v['id']],
            ['t' => 'texto', 'v' => date('d/m/Y H:i:s', strtotime($v['creado_en']))],
            ['t' => 'fuerte', 'v' => $v['servicio']],
            ['t' => 'num', 'v' => numero($v['cantidad'])],
            ['t' => 'num', 'v' => money($v['valor_unitario'])],
            ['t' => 'num', 'v' => money($v['valor_total']), 'b' => 1],
            ['t' => 'texto', 'v' => $v['usuario']],
        ]];
    }, $bloque['filas']);
    if ($accion === 'datos') {
        Bloques::responder($bloque);
    }
    $totales = Db::one('SELECT COALESCE(SUM(v.n), 0) n, COALESCE(SUM(v.cantidad), 0) cantidad, COALESCE(SUM(v.total), 0) total
        FROM resumen_otros v WHERE ' . implode(' AND ', $where), $params);
    view('servicios/otros_historial', [
        'tituloPagina' => 'Historial de otros servicios', 'subtitulo' => 'Servicios · Fotocopias, impresiones y escáner',
        'bloque' => $bloque, 'filtros' => $f, 'errF' => $errF, 'totales' => $totales, 'servicios' => $todos,
        'urlDatos' => url(RUTA_OTR, ['a' => 'datos'] + array_filter($f, 'strlen')),
    ]);
    return;
}

$puedeCrear = Acl::puede('servicios', 'crear');
$errores = [];
$form = ['servicio_id' => '', 'cantidad' => '0'];

if (is_post()) {
    Acl::exigir('servicios', 'crear');
    Csrf::exigir(url(RUTA_OTR));
    $form = ['servicio_id' => (int) post('servicio_id', '0'), 'cantidad' => post('cantidad')];
    $serv = null;
    foreach ($servicios as $s) {
        if ((int) $s['id'] === $form['servicio_id']) { $serv = $s; }
    }
    if (!$serv) {
        $errores['servicio_id'] = 'Seleccione un servicio activo de papelería.';
    } elseif ((int) $serv['precio_unitario'] <= 0) {
        $errores['servicio_id'] = 'Este servicio no tiene precio parametrizado. Pida al administrador que lo defina.';
    }
    $cantidad = parse_entero($form['cantidad'], Inventario::MAX_CANTIDAD);
    if ($cantidad === null) {
        $errores['cantidad'] = 'La cantidad debe ser un número entero entre 1 y ' . numero(Inventario::MAX_CANTIDAD) . '.';
    } elseif ($cantidad <= 0) {
        $errores['cantidad'] = 'La cantidad debe ser mayor que cero.';
    }
    if (!$errores) {
        $datos = ['servicio_id' => (int) $serv['id'], 'cantidad' => $cantidad];
        $previo = Operacion::duplicado('ventas_servicios', $datos, $u['id']);
        if ($previo && post('confirmar_duplicado') !== '1') {
            $errores['duplicado'] = Operacion::mensajeDuplicado($previo);
        } else {
            $unit = (int) $serv['precio_unitario'];
            $total = $cantidad * $unit;
            $ahora = ahora();
            $id = Db::insert('INSERT INTO ventas_servicios (fecha, creado_en, servicio_id, cantidad, valor_unitario, valor_total, usuario_id)
                VALUES (?, ?, ?, ?, ?, ?, ?)', [substr($ahora, 0, 10), $ahora, $datos['servicio_id'], $cantidad, $unit, $total, $u['id']]);
            Audit::log($previo ? 'duplicado_confirmado' : 'registrar', 'servicios', 'otro_servicio', $id,
                $serv['nombre'] . ' × ' . $cantidad . ' = ' . money($total), ['cantidad' => $cantidad, 'valor_unitario' => $unit, 'valor_total' => $total]);
            flash('exito', 'Registro N.º ' . $id . ': ' . $serv['nombre'] . ' × ' . numero($cantidad) . ' = ' . money($total) . '.');
            terminar_formulario(url(RUTA_OTR));
        }
    }
}

$dia = Db::one('SELECT COUNT(*) n, COALESCE(SUM(valor_total), 0) total FROM ventas_servicios WHERE fecha = ?', [$hoy]);
$porServicio = Db::all('SELECT s.nombre, SUM(v.cantidad) cantidad, SUM(v.valor_total) total FROM ventas_servicios v
    JOIN servicios s ON s.id = v.servicio_id WHERE v.fecha = ? GROUP BY s.id ORDER BY total DESC', [$hoy]);
$recientes = Db::all('SELECT v.id, v.creado_en, s.nombre servicio, v.cantidad, v.valor_unitario, v.valor_total, us.nombre usuario
    FROM ventas_servicios v JOIN servicios s ON s.id = v.servicio_id JOIN usuarios us ON us.id = v.usuario_id
    WHERE v.fecha = ? ORDER BY v.id DESC LIMIT 15', [$hoy]);

view('servicios/otros', [
    'tituloPagina' => 'Otros servicios', 'subtitulo' => 'Servicios · Fotocopias, impresiones y escáner',
    'form' => $form, 'errores' => $errores, 'servicios' => $servicios, 'dia' => $dia, 'porServicio' => $porServicio,
    'recientes' => $recientes, 'puedeCrear' => $puedeCrear,
]);
