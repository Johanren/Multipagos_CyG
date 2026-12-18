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
// Corregir una transacción ya registrada: solo el rol Administrador (ciclo de pruebas 1 del Sprint 2, 14/12/2026)
$esAdmin = (int) $u['es_admin'] === 1;
$tipos = Db::all('SELECT id, nombre, regla, porcentaje FROM tipos_transaccion WHERE estado = 1 ORDER BY orden, nombre');
$plataformas = Db::all('SELECT id, nombre, palabra_clave FROM plataformas WHERE estado = 1 ORDER BY orden, nombre');

/**
 * Valida tipo, plataforma (con su palabra clave), valor y valor digitado. Lo usan el registro y la edición.
 * @return array [$tipo, $valor, $digitado]
 */
function validar_transaccion(array $form, array $tipos, array $plataformas, array &$errores)
{
    $tipo = null;
    foreach ($tipos as $t) {
        if ((int) $t['id'] === $form['tipo_id']) { $tipo = $t; }
    }
    if (!$tipo) {
        $errores['tipo_id'] = 'Seleccione el tipo de transacción.';
    }
    $plataforma = null;
    foreach ($plataformas as $p) {
        if ((int) $p['id'] === $form['plataforma_id']) { $plataforma = $p; }
    }
    if (!$plataforma) {
        $errores['plataforma_id'] = 'Seleccione la plataforma.';
    } elseif ($tipo && !Plataformas::coincide($tipo['nombre'], $plataforma['palabra_clave'], Plataformas::todasLasClaves($plataformas))) {
        $errores['tipo_id'] = 'El tipo «' . $tipo['nombre'] . '» no corresponde a la plataforma ' . $plataforma['nombre'] . '.';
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
    return [$tipo, $valor, $digitado];
}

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
    $bloque = Bloques::consultar('t.id, t.creado_en, t.tipo_id, t.plataforma_id, t.valor_transaccion, t.valor_servicio, t.usuario_id, t.estado',
        $base, $params, Orden::sql(['numero' => 't.id', 'fecha' => 't.creado_en', 'tipo' => '(SELECT x.nombre FROM tipos_transaccion x WHERE x.id = t.tipo_id)',
            'plataforma' => '(SELECT x.nombre FROM plataformas x WHERE x.id = t.plataforma_id)', 'valor' => 't.valor_transaccion',
            'servicio' => 't.valor_servicio', 'registro' => '(SELECT u.nombre FROM usuarios u WHERE u.id = t.usuario_id)', 'estado' => 't.estado'], 't.fecha DESC, t.id DESC', 't.id'), $accion === 'datos' ? Bloques::numero() : 0);
    $nomTipo = array_column(Db::all('SELECT id, nombre FROM tipos_transaccion'), 'nombre', 'id');
    $nomPlat = array_column(Db::all('SELECT id, nombre FROM plataformas'), 'nombre', 'id');
    $usuarios = Operacion::mapa('usuarios', array_column($bloque['filas'], 'usuario_id'));
    $bloque['filas'] = array_map(function ($t) use ($nomTipo, $nomPlat, $usuarios, $esAdmin) {
        $t['tipo'] = $nomTipo[$t['tipo_id']];
        $t['plataforma'] = $nomPlat[$t['plataforma_id']];
        $t['usuario'] = $usuarios[(int) $t['usuario_id']]['nombre'];
        $d = [
            ['t' => 'codigo', 'v' => (string) $t['id']],
            ['t' => 'texto', 'v' => date('d/m/Y H:i:s', strtotime($t['creado_en']))],
            ['t' => 'fuerte', 'v' => $t['tipo']],
            ['t' => 'texto', 'v' => $t['plataforma']],
            ['t' => 'num', 'v' => money($t['valor_transaccion'])],
            ['t' => 'num', 'v' => money($t['valor_servicio']), 'b' => 1],
            ['t' => 'texto', 'v' => $t['usuario']],
            ['t' => 'estado', 'on' => (int) $t['estado'] === 1, 'v' => (int) $t['estado'] === 1 ? 'Vigente' : 'Anulada'],
        ];
        if ($esAdmin) {
            $acc = (int) $t['estado'] === 1 ? [['u' => url(RUTA_TRA, ['a' => 'editar', 'id' => $t['id']]), 'i' => 'edit', 'l' => 'Editar', 'm' => 'Editar transacción N.º ' . $t['id']]] : [];
            $acc[] = Anulacion::accion(RUTA_TRA, $t['id'], $t['estado'], 'transacción N.º ' . $t['id']);
            $d[] = ['t' => 'acciones', 'a' => $acc];
        }
        return ['c' => (int) $t['estado'] === 1 ? '' : 'fila-off', 'd' => $d];
    }, $bloque['filas']);
    if ($accion === 'datos') {
        Bloques::responder($bloque);
    }
    $totales = Db::one('SELECT COALESCE(SUM(t.n), 0) n, COALESCE(SUM(t.valor_servicio), 0) servicio, COALESCE(SUM(t.valor_transaccion), 0) transado
        FROM resumen_transacciones t WHERE ' . implode(' AND ', $where), $params);
    view('servicios/transacciones_historial', [
        'tituloPagina' => 'Historial de transacciones', 'subtitulo' => 'Servicios · Consulta por fecha, tipo y plataforma',
        'bloque' => $bloque, 'filtros' => $f, 'errF' => $errF, 'totales' => $totales, 'tipos' => $tipos, 'plataformas' => $plataformas, 'esAdmin' => $esAdmin,
        'urlDatos' => url(RUTA_TRA, ['a' => 'datos'] + array_filter($f, 'strlen')),
    ]);
    return;
}

// --------------------------------------------------------------------- editar (solo Administrador)
if ($accion === 'editar') {
    if (!$esAdmin) {
        abort(403, 'Solo el rol Administrador puede editar transacciones registradas.');
    }
    $id = get_int('id');
    $actual = $id > 0 ? Db::one('SELECT * FROM transacciones WHERE id = ?', [$id]) : null;
    if (!$actual) {
        abort(404, 'La transacción solicitada no existe.');
    }
    if ((int) $actual['estado'] !== 1) {
        abort(409, 'La transacción está anulada: habilítela antes de editarla.');
    }
    // Se ofrecen los tipos y plataformas activos, más los de la transacción aunque hoy estén inactivos
    $tiposEd = Db::all('SELECT id, nombre, regla, porcentaje FROM tipos_transaccion WHERE estado = 1 OR id = ? ORDER BY orden, nombre', [$actual['tipo_id']]);
    $platEd = Db::all('SELECT id, nombre, palabra_clave FROM plataformas WHERE estado = 1 OR id = ? ORDER BY orden, nombre', [$actual['plataforma_id']]);
    $errores = [];
    $form = ['tipo_id' => (int) $actual['tipo_id'], 'plataforma_id' => (int) $actual['plataforma_id'], 'valor' => (string) $actual['valor_transaccion'],
        'valor_servicio' => (string) $actual['valor_servicio'], 'motivo' => ''];
    if (is_post()) {
        Csrf::exigir(url(RUTA_TRA, ['a' => 'historial']));
        $form = ['tipo_id' => (int) post('tipo_id', '0'), 'plataforma_id' => (int) post('plataforma_id', '0'), 'valor' => post('valor'),
            'valor_servicio' => post('valor_servicio', '0'), 'motivo' => mb_substr(post('motivo'), 0, 300)];
        list($tipo, $valor, $digitado) = validar_transaccion($form, $tiposEd, $platEd, $errores);
        if (mb_strlen(trim($form['motivo'])) < 5) {
            $errores['motivo'] = 'Escriba el motivo de la corrección (mínimo 5 caracteres): queda en la bitácora.';
        }
        if (!$errores) {
            $servicio = Tarifa::porTipo($tipo, $valor, $digitado);
            $nuevo = ['tipo_id' => $form['tipo_id'], 'plataforma_id' => $form['plataforma_id'], 'valor_transaccion' => $valor, 'valor_servicio' => $servicio];
            $cambios = Audit::diff($actual, $nuevo, array_keys($nuevo));
            if (!$cambios) {
                flash('exito', 'No hubo cambios para guardar.');
            } else {
                Db::tx(function () use ($nuevo, $id) {
                    Db::conEdicion(function () use ($nuevo, $id) {
                        Db::exec('UPDATE transacciones SET tipo_id = ?, plataforma_id = ?, valor_transaccion = ?, valor_servicio = ? WHERE id = ?',
                            [$nuevo['tipo_id'], $nuevo['plataforma_id'], $nuevo['valor_transaccion'], $nuevo['valor_servicio'], $id]);
                    });
                });
                $nom = function ($tabla, $idx) { return (string) Db::val('SELECT nombre FROM ' . $tabla . ' WHERE id = ?', [$idx]); };
                // En la bitácora se muestran los nombres, no los códigos internos
                if (isset($cambios['tipo_id'])) {
                    $cambios = ['tipo' => ['antes' => $nom('tipos_transaccion', $actual['tipo_id']), 'despues' => $tipo['nombre']]] + $cambios;
                    unset($cambios['tipo_id']);
                }
                if (isset($cambios['plataforma_id'])) {
                    $cambios = ['plataforma' => ['antes' => $nom('plataformas', $actual['plataforma_id']), 'despues' => $nom('plataformas', $nuevo['plataforma_id'])]] + $cambios;
                    unset($cambios['plataforma_id']);
                }
                $cambios['motivo'] = trim($form['motivo']);
                Audit::log('editar', 'servicios', 'transaccion', $id, 'Corrección de la transacción N.º ' . $id . ': ' . trim($form['motivo']), $cambios);
                flash('exito', 'Transacción N.º ' . $id . ' actualizada. Valor del servicio: ' . money($servicio) . '.');
            }
            terminar_formulario(url(RUTA_TRA, ['a' => 'historial']), true);
        }
    }
    view('servicios/transaccion_editar', [
        'tituloPagina' => 'Editar transacción N.º ' . $id, 'subtitulo' => 'Servicios · Corrección por el Administrador',
        'form' => $form, 'errores' => $errores, 'actual' => $actual, 'tipos' => $tiposEd, 'plataformas' => $platEd,
        'historial' => historial_registro('transaccion', $id),
    ]);
    return;
}

// --------------------------------------------------------------------- anular / habilitar (solo Administrador)
if ($accion === 'estado') {
    if (!$esAdmin) {
        abort(403, 'Solo el rol Administrador puede anular transacciones.');
    }
    $id = get_int('id');
    $actual = $id > 0 ? Db::one('SELECT t.*, tt.nombre tipo, pl.nombre plataforma FROM transacciones t JOIN tipos_transaccion tt ON tt.id = t.tipo_id
        JOIN plataformas pl ON pl.id = t.plataforma_id WHERE t.id = ?', [$id]) : null;
    if (!$actual) {
        abort(404, 'La transacción solicitada no existe.');
    }
    $errores = [];
    $motivo = '';
    if (is_post()) {
        Csrf::exigir(url(RUTA_TRA, ['a' => 'historial']));
        $motivo = mb_substr(post('motivo'), 0, 300);
        if ($m = Anulacion::validarMotivo($motivo)) {
            $errores['motivo'] = $m;
        } else {
            $nuevo = Anulacion::alternar('transacciones', 'transaccion', 'servicios', $id, $motivo, 'la transacción N.º ' . $id . ' (' . $actual['tipo'] . ' · ' . $actual['plataforma'] . ')');
            flash('exito', 'Transacción N.º ' . $id . ($nuevo ? ' habilitada: vuelve a sumar en los totales.' : ' anulada: ya no suma en los totales.'));
            terminar_formulario(url(RUTA_TRA, ['a' => 'historial']), true);
        }
    }
    view('operacion_estado', [
        'tituloPagina' => ((int) $actual['estado'] ? 'Anular' : 'Habilitar') . ' transacción N.º ' . $id, 'subtitulo' => 'Servicios · Transacciones',
        'accionUrl' => url(RUTA_TRA, ['a' => 'estado', 'id' => $id]), 'volver' => url(RUTA_TRA, ['a' => 'historial']), 'estado' => $actual['estado'],
        'campos' => ['Transacción' => 'N.º ' . $id, 'Fecha' => date('d/m/Y H:i:s', strtotime($actual['creado_en'])), 'Tipo' => $actual['tipo'],
            'Plataforma' => $actual['plataforma'], 'Valor' => money($actual['valor_transaccion']), 'Servicio' => money($actual['valor_servicio'])],
        'errores' => $errores, 'motivo' => $motivo, 'historial' => historial_registro('transaccion', $id),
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
    list($tipo, $valor, $digitado) = validar_transaccion($form, $tipos, $plataformas, $errores);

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
    FROM transacciones WHERE fecha = ? AND estado = 1', [$hoy]);
$recientes = Db::all('SELECT t.id, t.creado_en, tt.nombre tipo, pl.nombre plataforma, t.valor_transaccion, t.valor_servicio, us.nombre usuario
    FROM transacciones t JOIN tipos_transaccion tt ON tt.id = t.tipo_id JOIN plataformas pl ON pl.id = t.plataforma_id
    JOIN usuarios us ON us.id = t.usuario_id WHERE t.fecha = ? AND t.estado = 1 ORDER BY t.id DESC LIMIT 15', [$hoy]);

view('servicios/transacciones', [
    'tituloPagina' => 'Transacciones financieras', 'subtitulo' => 'Servicios · Registro de operación de billetera / plataforma',
    'form' => $form, 'errores' => $errores, 'tipos' => $tipos, 'plataformas' => $plataformas,
    'especiales' => array_values(array_filter($tipos, function ($t) { return $t['regla'] !== 'rangos'; })),
    'dia' => $dia, 'recientes' => $recientes, 'puedeCrear' => $puedeCrear,
]);
