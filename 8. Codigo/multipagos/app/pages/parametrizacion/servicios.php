<?php
/**
 * RF-PAR-SER-01 a 04: crear, editar, consultar detalle y listado de servicios.
 */
const RUTA_SERV = 'parametrizacion/servicios';
$tipos = ['Billetera', 'Papelería', 'Otro'];   // «Otro»: ciclo de pruebas 1 del Sprint 2 (14/12/2026)
$accion = get('a', 'lista');
$campos = ['nombre', 'tipo', 'precio_unitario', 'estado', 'descripcion'];

function servicio_o_404($id)
{
    $s = $id > 0 ? Db::one('SELECT * FROM servicios WHERE id = ?', [$id]) : null;
    if (!$s) {
        abort(404, 'El servicio solicitado no existe.');
    }
    return $s;
}

function servicio_desde_post(array $tipos, &$errores)
{
    $d = [
        'nombre'          => post('nombre'),
        'tipo'            => post('tipo'),
        'precio_texto'    => post('precio_unitario'),
        'estado'          => post('estado', '1') === '0' ? 0 : 1,
        'descripcion'     => post('descripcion'),
    ];
    $v = new Validator($d);
    $v->requerido('nombre', 'El nombre')->max('nombre', 100, 'El nombre')
      ->requerido('tipo', 'El tipo')->en('tipo', $tipos, 'el tipo')
      ->max('descripcion', 500, 'La descripción');
    $precio = parse_money($d['precio_texto']);
    if ($precio === null) {
        $v->error('precio_unitario', 'El precio debe ser un valor entero en pesos, sin decimales ni negativos.');
        $precio = 0;
    }
    // «Otro»: precio opcional (ciclo de pruebas 2, 17/12/2026): sin tarifa fija, el valor unitario se digita en cada registro
    if ($d['tipo'] === 'Papelería' && $precio <= 0) {
        $v->error('precio_unitario', 'Los servicios de papelería requieren un precio unitario mayor a $0.');
    }
    if ($d['tipo'] === 'Billetera') {
        $precio = 0; // Su valor se calcula por tarifa en cada transacción (RN-SER-01 a 06).
    }
    $d['precio_unitario'] = $precio;
    $errores = $v->errores();
    return $d;
}

// --------------------------------------------------------------------- crear / editar
if ($accion === 'nuevo' || $accion === 'editar') {
    $editando = $accion === 'editar';
    Acl::exigir('parametrizacion', $editando ? 'editar' : 'crear');
    $id = get_int('id');
    $actual = $editando ? servicio_o_404($id) : null;
    $errores = [];
    $form = $actual ?: ['nombre' => '', 'tipo' => 'Papelería', 'precio_unitario' => 0, 'estado' => 1, 'descripcion' => ''];

    if (is_post()) {
        Csrf::exigir(url(RUTA_SERV));
        $form = servicio_desde_post($tipos, $errores);
        $dup = Db::val('SELECT id FROM servicios WHERE nombre = ? AND id <> ?', [$form['nombre'], $editando ? $id : 0]);
        if ($dup) {
            $errores['nombre'] = 'Ya existe un servicio con este nombre (código ' . codigo_servicio($dup) . ').';
        }
        if (!$errores) {
            $u = Auth::user();
            if ($editando) {
                Db::exec('UPDATE servicios SET nombre = ?, tipo = ?, precio_unitario = ?, estado = ?, descripcion = ? WHERE id = ?',
                    [$form['nombre'], $form['tipo'], $form['precio_unitario'], $form['estado'], $form['descripcion'], $id]);
                $cambios = Audit::diff($actual, $form, $campos);
                if ($cambios) {
                    Audit::log('editar', 'parametrizacion', 'servicio', $id, 'Servicio ' . codigo_servicio($id) . ' · ' . $form['nombre'], $cambios);
                }
                flash('exito', $cambios ? 'Servicio actualizado correctamente.' : 'No hubo cambios para guardar.');
            } else {
                $id = Db::insert('INSERT INTO servicios (nombre, tipo, precio_unitario, estado, descripcion, creado_por) VALUES (?, ?, ?, ?, ?, ?)',
                    [$form['nombre'], $form['tipo'], $form['precio_unitario'], $form['estado'], $form['descripcion'], $u['id']]);
                Audit::log('crear', 'parametrizacion', 'servicio', $id, 'Servicio ' . codigo_servicio($id) . ' · ' . $form['nombre'],
                    array_intersect_key($form, array_flip($campos)));
                flash('exito', 'Servicio creado con el código ' . codigo_servicio($id) . '.');
            }
            terminar_formulario(url(RUTA_SERV, ['a' => 'ver', 'id' => $id]), true);
        }
        $form['precio_unitario'] = $form['precio_texto'];
    }

    view('parametrizacion/servicio_form', [
        'tituloPagina' => $editando ? 'Editar servicio' : 'Nuevo servicio',
        'subtitulo' => 'Parametrización · Servicios',
        'form' => $form, 'errores' => $errores, 'editando' => $editando, 'actual' => $actual, 'tipos' => $tipos,
        'historial' => $editando ? historial_registro('servicio', $id) : [],
    ]);
    return;
}

// --------------------------------------------------------------------- activar / desactivar
if ($accion === 'estado' && is_post()) {
    Acl::exigir('parametrizacion', 'editar');
    Csrf::exigir(url(RUTA_SERV));
    $s = servicio_o_404((int) post('id'));
    $nuevo = (int) $s['estado'] === 1 ? 0 : 1;
    Db::exec('UPDATE servicios SET estado = ? WHERE id = ?', [$nuevo, $s['id']]);
    Audit::log($nuevo ? 'activar' : 'desactivar', 'parametrizacion', 'servicio', $s['id'],
        'Servicio ' . codigo_servicio($s['id']) . ' · ' . $s['nombre'], ['estado' => ['antes' => $s['estado'], 'despues' => $nuevo]]);
    flash('exito', 'Servicio ' . ($nuevo ? 'activado' : 'desactivado') . '.');
    terminar_formulario(url(RUTA_SERV, ['a' => 'ver', 'id' => $s['id']]));
}

// --------------------------------------------------------------------- detalle
if ($accion === 'ver') {
    $s = servicio_o_404(get_int('id'));
    view('parametrizacion/servicio_ver', [
        'tituloPagina' => $s['nombre'], 'subtitulo' => 'Parametrización · Servicio ' . codigo_servicio($s['id']),
        's' => $s,
    ]);
    return;
}

// --------------------------------------------------------------------- listado (por bloques)
$puedeEditar = Acl::puede('parametrizacion', 'editar');
$f = [
    'tipo'   => in_array(get('tipo'), $tipos, true) ? get('tipo') : '',
    'estado' => in_array(get('estado'), ['0', '1'], true) ? get('estado') : '',
];
$q = mb_substr(get('q', get('nombre')), 0, 100);
$where = ['1 = 1'];
$params = [];
if ($q !== '') {
    $esCodigo = ctype_digit($q) && strlen($q) <= 10;
    $where[] = '(nombre LIKE ? OR descripcion LIKE ?' . ($esCodigo ? ' OR id = ?' : '') . ')';
    array_push($params, Db::like($q), Db::like($q));
    if ($esCodigo) {
        $params[] = (int) $q;
    }
}
if ($f['tipo'] !== '') {
    $where[] = 'tipo = ?';
    $params[] = $f['tipo'];
}
if ($f['estado'] !== '') {
    $where[] = 'estado = ?';
    $params[] = (int) $f['estado'];
}

function celdas_servicio(array $s, $puedeEditar)
{
    $acc = [['u' => url(RUTA_SERV, ['a' => 'ver', 'id' => $s['id']]), 'i' => 'eye', 'l' => 'Ver detalle', 'm' => 'Detalle del servicio']];
    if ($puedeEditar) {
        $acc[] = ['u' => url(RUTA_SERV, ['a' => 'editar', 'id' => $s['id']]), 'i' => 'edit', 'l' => 'Editar', 'm' => 'Editar servicio'];
    }
    $billetera = $s['tipo'] === 'Billetera';
    return ['c' => (int) $s['estado'] ? '' : 'fila-off', 'd' => [
        ['t' => 'codigo', 'v' => codigo_servicio($s['id'])],
        ['t' => 'fuerte', 'v' => $s['nombre']],
        ['t' => 'chip', 'v' => $s['tipo'], 'c' => $billetera ? 'azul' : ($s['tipo'] === 'Otro' ? 'oro' : 'rojo')],
        ['t' => 'num', 'v' => $billetera ? 'Por tarifa' : money($s['precio_unitario'])],
        ['t' => 'estado', 'on' => (int) $s['estado'] === 1, 'v' => (int) $s['estado'] ? 'Activo' : 'Inactivo'],
        ['t' => 'acciones', 'a' => $acc],
    ]];
}

$bloque = Bloques::consultar('id, nombre, tipo, precio_unitario, estado', 'FROM servicios WHERE ' . implode(' AND ', $where),
    $params, Orden::sql(['codigo' => 'id', 'servicio' => 'nombre', 'tipo' => 'tipo', 'precio' => 'precio_unitario', 'estado' => 'estado'], 'tipo, nombre', 'id'),
    $accion === 'datos' ? Bloques::numero() : 0);
$bloque['filas'] = array_map(function ($s) use ($puedeEditar) { return celdas_servicio($s, $puedeEditar); }, $bloque['filas']);
if ($accion === 'datos') {
    Bloques::responder($bloque);
}

$filtros = array_filter($f, 'strlen');
$resumen = Db::one("SELECT COUNT(*) total, SUM(estado=1) activos, SUM(tipo='Billetera') billetera, SUM(tipo='Papelería') papeleria, SUM(tipo='Otro') otro FROM servicios");
view('parametrizacion/servicios_lista', [
    'tituloPagina' => 'Servicios', 'subtitulo' => 'Parametrización · Catálogo de servicios',
    'bloque' => $bloque, 'filtros' => $f, 'q' => $q, 'f' => $filtros + ($q !== '' ? ['q' => $q] : []), 'tipos' => $tipos,
    'resumen' => $resumen, 'urlDatos' => url(RUTA_SERV, ['a' => 'datos'] + $filtros),
    'puedeCrear' => Acl::puede('parametrizacion', 'crear'),
]);
