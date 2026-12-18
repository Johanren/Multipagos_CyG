<?php
/**
 * RF-SER-OTR-01 a 05: fotocopias, impresiones, escáner y otros servicios.
 * Papelería: el valor unitario es el precio vigente del servicio (PD-09).
 * Tipo «Otro» (ciclo de pruebas 2 del Sprint 2, 17/12/2026): sin tarifa fija; el usuario digita el
 * valor unitario (obligatorio). En ambos casos el total = cantidad × unitario lo calcula el servidor.
 * El Administrador puede editar y anular registros (también 17/12/2026).
 */
const RUTA_OTR = 'servicios/otros';
$accion = get('a', 'registro');
$u = Auth::user();
$hoy = Operacion::hoy();
$esAdmin = (int) $u['es_admin'] === 1;
$servicios = Db::all("SELECT id, nombre, tipo, precio_unitario FROM servicios WHERE tipo IN ('Papelería', 'Otro') AND estado = 1 ORDER BY nombre");
$todos = Db::all("SELECT id, nombre FROM servicios WHERE tipo IN ('Papelería', 'Otro') ORDER BY nombre");

/**
 * Valida servicio, cantidad y valor unitario. Lo usan el registro y la edición.
 * @return array [$serv, $cantidad, $unitario]
 */
function validar_otro(array $form, array $servicios, array &$errores)
{
    $serv = null;
    foreach ($servicios as $s) {
        if ((int) $s['id'] === $form['servicio_id']) { $serv = $s; }
    }
    $unit = 0;
    if (!$serv) {
        $errores['servicio_id'] = 'Seleccione un servicio activo de papelería o de tipo «Otro».';
    } elseif ($serv['tipo'] === 'Otro') {
        $unit = parse_money($form['valor_unitario']);
        if ($unit === null || $unit <= 0 || $unit > Tarifa::MAXIMO) {
            $errores['valor_unitario'] = 'Digite el valor unitario en pesos (mayor a $0 y hasta ' . money(Tarifa::MAXIMO) . ').';
            $unit = 0;
        }
    } elseif ((int) $serv['precio_unitario'] <= 0) {
        $errores['servicio_id'] = 'Este servicio no tiene precio parametrizado. Pida al administrador que lo defina.';
    } else {
        $unit = (int) $serv['precio_unitario'];
    }
    $cantidad = parse_entero($form['cantidad'], Inventario::MAX_CANTIDAD);
    if ($cantidad === null) {
        $errores['cantidad'] = 'La cantidad debe ser un número entero entre 1 y ' . numero(Inventario::MAX_CANTIDAD) . '.';
    } elseif ($cantidad <= 0) {
        $errores['cantidad'] = 'La cantidad debe ser mayor que cero.';
    }
    return [$serv, (int) $cantidad, (int) $unit];
}

function otro_o_404($id)
{
    $v = $id > 0 ? Db::one('SELECT v.*, s.nombre servicio FROM ventas_servicios v JOIN servicios s ON s.id = v.servicio_id WHERE v.id = ?', [$id]) : null;
    if (!$v) {
        abort(404, 'El registro solicitado no existe.');
    }
    return $v;
}

// --------------------------------------------------------------------- historial
if ($accion === 'historial' || $accion === 'datos') {
    list($desde, $hasta, $errF) = Operacion::rangoFechas(get('desde'), get('hasta'));
    $f = ['desde' => $desde, 'hasta' => $hasta, 'servicio' => get_int('servicio') ?: ''];
    $where = ['v.fecha BETWEEN ? AND ?'];
    $params = [$desde, $hasta];
    if ($f['servicio'] !== '') { $where[] = 'v.servicio_id = ?'; $params[] = (int) $f['servicio']; }
    $base = 'FROM ventas_servicios v WHERE ' . implode(' AND ', $where);
    $bloque = Bloques::consultar('v.id, v.creado_en, v.servicio_id, v.cantidad, v.valor_unitario, v.valor_total, v.usuario_id, v.estado',
        $base, $params, Orden::sql(['numero' => 'v.id', 'fecha' => 'v.creado_en', 'servicio' => '(SELECT s.nombre FROM servicios s WHERE s.id = v.servicio_id)',
            'cantidad' => 'v.cantidad', 'unitario' => 'v.valor_unitario', 'total' => 'v.valor_total', 'registro' => '(SELECT u.nombre FROM usuarios u WHERE u.id = v.usuario_id)',
            'estado' => 'v.estado'], 'v.fecha DESC, v.id DESC', 'v.id'), $accion === 'datos' ? Bloques::numero() : 0);
    $nomServ = array_column(Db::all('SELECT id, nombre FROM servicios'), 'nombre', 'id');
    $usuarios = Operacion::mapa('usuarios', array_column($bloque['filas'], 'usuario_id'));
    $bloque['filas'] = array_map(function ($v) use ($nomServ, $usuarios, $esAdmin) {
        $v['servicio'] = $nomServ[$v['servicio_id']];
        $v['usuario'] = $usuarios[(int) $v['usuario_id']]['nombre'];
        $vigente = (int) $v['estado'] === 1;
        $d = [
            ['t' => 'codigo', 'v' => (string) $v['id']],
            ['t' => 'texto', 'v' => date('d/m/Y H:i:s', strtotime($v['creado_en']))],
            ['t' => 'fuerte', 'v' => $v['servicio']],
            ['t' => 'num', 'v' => numero($v['cantidad'])],
            ['t' => 'num', 'v' => money($v['valor_unitario'])],
            ['t' => 'num', 'v' => money($v['valor_total']), 'b' => 1],
            ['t' => 'texto', 'v' => $v['usuario']],
            ['t' => 'estado', 'on' => $vigente, 'v' => $vigente ? 'Vigente' : 'Anulado'],
        ];
        if ($esAdmin) {
            $acc = $vigente ? [['u' => url(RUTA_OTR, ['a' => 'editar', 'id' => $v['id']]), 'i' => 'edit', 'l' => 'Editar', 'm' => 'Editar registro N.º ' . $v['id']]] : [];
            $acc[] = Anulacion::accion(RUTA_OTR, $v['id'], $v['estado'], 'registro N.º ' . $v['id']);
            $d[] = ['t' => 'acciones', 'a' => $acc];
        }
        return ['c' => $vigente ? '' : 'fila-off', 'd' => $d];
    }, $bloque['filas']);
    if ($accion === 'datos') {
        Bloques::responder($bloque);
    }
    $totales = Db::one('SELECT COALESCE(SUM(v.n), 0) n, COALESCE(SUM(v.cantidad), 0) cantidad, COALESCE(SUM(v.total), 0) total
        FROM resumen_otros v WHERE ' . implode(' AND ', $where), $params);
    view('servicios/otros_historial', [
        'tituloPagina' => 'Historial de otros servicios', 'subtitulo' => 'Servicios · Papelería y otros servicios',
        'bloque' => $bloque, 'filtros' => $f, 'errF' => $errF, 'totales' => $totales, 'servicios' => $todos, 'esAdmin' => $esAdmin,
        'urlDatos' => url(RUTA_OTR, ['a' => 'datos'] + array_filter($f, 'strlen')),
    ]);
    return;
}

// --------------------------------------------------------------------- editar (solo Administrador)
if ($accion === 'editar') {
    if (!$esAdmin) {
        abort(403, 'Solo el rol Administrador puede editar registros de otros servicios.');
    }
    $id = get_int('id');
    $actual = otro_o_404($id);
    if ((int) $actual['estado'] !== 1) {
        abort(409, 'El registro está anulado: habilítelo antes de editarlo.');
    }
    $servEd = Db::all("SELECT id, nombre, tipo, precio_unitario FROM servicios WHERE tipo IN ('Papelería', 'Otro') AND (estado = 1 OR id = ?) ORDER BY nombre", [$actual['servicio_id']]);
    $errores = [];
    $form = ['servicio_id' => (int) $actual['servicio_id'], 'cantidad' => (string) $actual['cantidad'], 'valor_unitario' => (string) $actual['valor_unitario'], 'motivo' => ''];
    if (is_post()) {
        Csrf::exigir(url(RUTA_OTR, ['a' => 'historial']));
        $form = ['servicio_id' => (int) post('servicio_id', '0'), 'cantidad' => post('cantidad'), 'valor_unitario' => post('valor_unitario', '0'),
            'motivo' => mb_substr(post('motivo'), 0, 300)];
        list($serv, $cantidad, $unit) = validar_otro($form, $servEd, $errores);
        // Mismo servicio de papelería: se conserva el precio con que se registró (no el vigente)
        if ($serv && $serv['tipo'] !== 'Otro' && (int) $serv['id'] === (int) $actual['servicio_id']) {
            $unit = (int) $actual['valor_unitario'];
        }
        if ($m = Anulacion::validarMotivo($form['motivo'])) {
            $errores['motivo'] = 'Escriba el motivo de la corrección (mínimo 5 caracteres): queda en la bitácora.';
        }
        if (!$errores) {
            $nuevo = ['servicio_id' => (int) $serv['id'], 'cantidad' => $cantidad, 'valor_unitario' => $unit, 'valor_total' => $cantidad * $unit];
            $cambios = Audit::diff($actual, $nuevo, array_keys($nuevo));
            if (!$cambios) {
                flash('exito', 'No hubo cambios para guardar.');
            } else {
                Db::tx(function () use ($nuevo, $id) {
                    Db::conEdicion(function () use ($nuevo, $id) {
                        Db::exec('UPDATE ventas_servicios SET servicio_id = ?, cantidad = ?, valor_unitario = ?, valor_total = ? WHERE id = ?',
                            [$nuevo['servicio_id'], $nuevo['cantidad'], $nuevo['valor_unitario'], $nuevo['valor_total'], $id]);
                    });
                });
                if (isset($cambios['servicio_id'])) {   // en la bitácora, el nombre y no el código interno
                    $cambios = ['servicio' => ['antes' => $actual['servicio'], 'despues' => $serv['nombre']]] + $cambios;
                    unset($cambios['servicio_id']);
                }
                $cambios['motivo'] = trim($form['motivo']);
                Audit::log('editar', 'servicios', 'otro_servicio', $id, 'Corrección del registro N.º ' . $id . ': ' . trim($form['motivo']), $cambios);
                flash('exito', 'Registro N.º ' . $id . ' actualizado: ' . $serv['nombre'] . ' × ' . numero($cantidad) . ' = ' . money($nuevo['valor_total']) . '.');
            }
            terminar_formulario(url(RUTA_OTR, ['a' => 'historial']), true);
        }
    }
    view('servicios/otro_editar', [
        'tituloPagina' => 'Editar registro N.º ' . $id, 'subtitulo' => 'Servicios · Corrección por el Administrador',
        'form' => $form, 'errores' => $errores, 'actual' => $actual, 'servicios' => $servEd,
        'historial' => historial_registro('otro_servicio', $id),
    ]);
    return;
}

// --------------------------------------------------------------------- anular / habilitar (solo Administrador)
if ($accion === 'estado') {
    if (!$esAdmin) {
        abort(403, 'Solo el rol Administrador puede anular registros de otros servicios.');
    }
    $id = get_int('id');
    $actual = otro_o_404($id);
    $errores = [];
    $motivo = '';
    if (is_post()) {
        Csrf::exigir(url(RUTA_OTR, ['a' => 'historial']));
        $motivo = mb_substr(post('motivo'), 0, 300);
        if ($m = Anulacion::validarMotivo($motivo)) {
            $errores['motivo'] = $m;
        } else {
            $nuevo = Anulacion::alternar('ventas_servicios', 'otro_servicio', 'servicios', $id, $motivo, 'el registro N.º ' . $id . ' (' . $actual['servicio'] . ')');
            flash('exito', 'Registro N.º ' . $id . ($nuevo ? ' habilitado: vuelve a sumar en los totales.' : ' anulado: ya no suma en los totales.'));
            terminar_formulario(url(RUTA_OTR, ['a' => 'historial']), true);
        }
    }
    view('operacion_estado', [
        'tituloPagina' => ((int) $actual['estado'] ? 'Anular' : 'Habilitar') . ' registro N.º ' . $id, 'subtitulo' => 'Servicios · Otros servicios',
        'accionUrl' => url(RUTA_OTR, ['a' => 'estado', 'id' => $id]), 'volver' => url(RUTA_OTR, ['a' => 'historial']), 'estado' => $actual['estado'],
        'campos' => ['Registro' => 'N.º ' . $id, 'Fecha' => date('d/m/Y H:i:s', strtotime($actual['creado_en'])), 'Servicio' => $actual['servicio'],
            'Total' => numero($actual['cantidad']) . ' × ' . money($actual['valor_unitario']) . ' = ' . money($actual['valor_total'])],
        'errores' => $errores, 'motivo' => $motivo, 'historial' => historial_registro('otro_servicio', $id),
    ]);
    return;
}

// --------------------------------------------------------------------- registro
$puedeCrear = Acl::puede('servicios', 'crear');
$errores = [];
$form = ['servicio_id' => '', 'cantidad' => '0', 'valor_unitario' => '0'];

if (is_post()) {
    Acl::exigir('servicios', 'crear');
    Csrf::exigir(url(RUTA_OTR));
    $form = ['servicio_id' => (int) post('servicio_id', '0'), 'cantidad' => post('cantidad'), 'valor_unitario' => post('valor_unitario', '0')];
    list($serv, $cantidad, $unit) = validar_otro($form, $servicios, $errores);
    if (!$errores) {
        $datos = ['servicio_id' => (int) $serv['id'], 'cantidad' => $cantidad];
        $previo = Operacion::duplicado('ventas_servicios', $datos, $u['id']);
        if ($previo && post('confirmar_duplicado') !== '1') {
            $errores['duplicado'] = Operacion::mensajeDuplicado($previo);
        } else {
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

$dia = Db::one('SELECT COUNT(*) n, COALESCE(SUM(valor_total), 0) total FROM ventas_servicios WHERE fecha = ? AND estado = 1', [$hoy]);
$porServicio = Db::all('SELECT s.nombre, SUM(v.cantidad) cantidad, SUM(v.valor_total) total FROM ventas_servicios v
    JOIN servicios s ON s.id = v.servicio_id WHERE v.fecha = ? AND v.estado = 1 GROUP BY s.id ORDER BY total DESC', [$hoy]);
$recientes = Db::all('SELECT v.id, v.creado_en, s.nombre servicio, v.cantidad, v.valor_unitario, v.valor_total, us.nombre usuario
    FROM ventas_servicios v JOIN servicios s ON s.id = v.servicio_id JOIN usuarios us ON us.id = v.usuario_id
    WHERE v.fecha = ? AND v.estado = 1 ORDER BY v.id DESC LIMIT 15', [$hoy]);

view('servicios/otros', [
    'tituloPagina' => 'Otros servicios', 'subtitulo' => 'Servicios · Papelería y otros servicios',
    'form' => $form, 'errores' => $errores, 'servicios' => $servicios, 'dia' => $dia, 'porServicio' => $porServicio,
    'recientes' => $recientes, 'puedeCrear' => $puedeCrear,
]);
