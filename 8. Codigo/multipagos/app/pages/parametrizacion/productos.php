<?php
/**
 * RF-PAR-PRO-01 a 04 y datos del producto (6.3).
 * Código numérico = id; SKU = prefijo de la categoría + consecutivo (LLA-001).
 */
const RUTA_PROD = 'parametrizacion/productos';
$accion = get('a', 'lista');
$campos = ['nombre', 'categoria_id', 'costo', 'precio', 'stock_inicial', 'stock_minimo', 'estado', 'descripcion'];

function producto_o_404($id)
{
    $p = $id > 0 ? Db::one('SELECT p.*, c.nombre categoria, c.codigo categoria_codigo, c.estado categoria_estado
        FROM productos p JOIN categorias c ON c.id = p.categoria_id WHERE p.id = ?', [$id]) : null;
    if (!$p) {
        abort(404, 'El producto solicitado no existe.');
    }
    return $p;
}

if ($accion === 'nuevo' || $accion === 'editar') {
    $editando = $accion === 'editar';
    Acl::exigir('parametrizacion', $editando ? 'editar' : 'crear');
    $id = get_int('id');
    $actual = $editando ? producto_o_404($id) : null;
    $errores = [];
    $form = $actual ?: ['nombre' => '', 'categoria_id' => get_int('categoria'), 'costo' => 0, 'precio' => 0,
        'stock_inicial' => 0, 'stock_minimo' => 0, 'estado' => 1, 'descripcion' => ''];
    $stockEditable = !$editando || (int) $actual['stock_bloqueado'] === 0;

    // Categorías activas (y la actual aunque esté inactiva, para no perderla al editar)
    $categorias = Db::all('SELECT id, codigo, nombre, estado FROM categorias WHERE estado = 1 OR id = ? ORDER BY nombre',
        [$editando ? (int) $actual['categoria_id'] : 0]);
    $idsCategorias = array_map('intval', array_column($categorias, 'id'));

    if (is_post()) {
        Csrf::exigir(url(RUTA_PROD));
        $form = [
            'nombre'       => post('nombre'),
            'categoria_id' => (int) post('categoria_id', '0'),
            'costo'        => post('costo'),
            'precio'       => post('precio'),
            'stock_inicial'=> $stockEditable ? post('stock_inicial') : $actual['stock_inicial'],
            'stock_minimo' => post('stock_minimo'),
            'estado'       => post('estado', '1') === '0' ? 0 : 1,
            'descripcion'  => post('descripcion'),
        ];
        $v = new Validator($form);
        $v->requerido('nombre', 'El nombre')->max('nombre', 100, 'El nombre')->max('descripcion', 500, 'La descripción');
        if (!in_array($form['categoria_id'], $idsCategorias, true)) {
            $v->error('categoria_id', 'Seleccione una categoría activa.');
        }
        $costo = parse_money($form['costo']);
        $precio = parse_money($form['precio']);
        $inicial = parse_entero($form['stock_inicial']);
        $minimo = parse_entero($form['stock_minimo']);
        if ($costo === null) { $v->error('costo', 'El costo debe ser un valor entero en pesos, sin decimales ni negativos.'); }
        if ($precio === null) { $v->error('precio', 'El precio debe ser un valor entero en pesos, sin decimales ni negativos.'); }
        elseif ($precio <= 0) { $v->error('precio', 'El precio de venta es obligatorio y debe ser mayor a $0.'); }
        if ($inicial === null) { $v->error('stock_inicial', 'El stock inicial debe ser un número entero no negativo.'); }
        if ($minimo === null) { $v->error('stock_minimo', 'El stock mínimo debe ser un número entero no negativo.'); }
        $errores = $v->errores();
        if (!isset($errores['nombre']) && Db::val('SELECT 1 FROM productos WHERE nombre = ? AND id <> ?', [$form['nombre'], $editando ? $id : 0])) {
            $errores['nombre'] = 'Ya existe un producto con este nombre.';
        }

        if (!$errores) {
            $datos = ['nombre' => $form['nombre'], 'categoria_id' => $form['categoria_id'], 'costo' => $costo, 'precio' => $precio,
                'stock_inicial' => $inicial, 'stock_minimo' => $minimo, 'estado' => $form['estado'], 'descripcion' => $form['descripcion']];
            $u = Auth::user();
            try {
                if ($editando) {
                    $stockAplicado = Db::tx(function () use ($datos, $id, $stockEditable) {
                        // Se relee con bloqueo: si mientras se editaba hubo una venta o entrada, el stock ya no es editable.
                        $bloqueado = (int) Db::val('SELECT stock_bloqueado FROM productos WHERE id = ? FOR UPDATE', [$id]);
                        Db::exec('UPDATE productos SET nombre = :nom, categoria_id = :cat, costo = :costo, precio = :precio,
                            stock_minimo = :min, estado = :est, descripcion = :des WHERE id = :id',
                            [':nom' => $datos['nombre'], ':cat' => $datos['categoria_id'], ':costo' => $datos['costo'], ':precio' => $datos['precio'],
                             ':min' => $datos['stock_minimo'], ':est' => $datos['estado'], ':des' => $datos['descripcion'], ':id' => $id]);
                        if ($stockEditable && $bloqueado === 0) {
                            Db::exec('UPDATE productos SET stock_inicial = ?, stock_actual = ? WHERE id = ? AND stock_bloqueado = 0',
                                [$datos['stock_inicial'], $datos['stock_inicial'], $id]);
                            return true;
                        }
                        return false;
                    });
                    if ($stockEditable && !$stockAplicado) {
                        $datos['stock_inicial'] = $actual['stock_inicial'];
                        flash('aviso', 'El stock inicial no se cambió: el producto ya tiene movimientos de inventario.');
                    }
                    $cambios = Audit::diff($actual, $datos, $campos);
                    if ($cambios) {
                        Audit::log('editar', 'parametrizacion', 'producto', $id, 'Producto ' . $actual['sku'] . ' · ' . $datos['nombre'], $cambios);
                    }
                    flash('exito', $cambios ? 'Producto actualizado correctamente.' : 'No hubo cambios para guardar.');
                } else {
                    $res = Db::tx(function () use ($datos, $u) {
                        $sku = Catalogo::siguienteSku($datos['categoria_id']);
                        $nuevoId = Db::insert('INSERT INTO productos (sku, nombre, categoria_id, costo, precio, stock_inicial, stock_actual,
                            stock_minimo, estado, descripcion, creado_por) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                            [$sku, $datos['nombre'], $datos['categoria_id'], $datos['costo'], $datos['precio'], $datos['stock_inicial'],
                                $datos['stock_inicial'], $datos['stock_minimo'], $datos['estado'], $datos['descripcion'], $u['id']]);
                        return [$nuevoId, $sku];
                    });
                    list($id, $sku) = $res;
                    Audit::log('crear', 'parametrizacion', 'producto', $id, 'Producto ' . $sku . ' · ' . $datos['nombre'], $datos);
                    flash('exito', 'Producto creado con el código ' . $sku . '.');
                }
                if ($precio < $costo) {
                    flash('aviso', 'Atención: el precio de venta es menor que el costo de adquisición.');
                }
                terminar_formulario(url(RUTA_PROD, ['a' => 'ver', 'id' => $id]), true);
            } catch (PDOException $ex) {
                if ($ex->getCode() !== '23000') {
                    throw $ex;
                }
                $errores['nombre'] = 'Otro usuario acaba de registrar un producto con este nombre o código. Revise e intente de nuevo.';
            }
        }
    }

    view('parametrizacion/producto_form', [
        'tituloPagina' => $editando ? 'Editar producto' : 'Nuevo producto', 'subtitulo' => 'Parametrización · Productos',
        'form' => $form, 'errores' => $errores, 'editando' => $editando, 'actual' => $actual,
        'categorias' => $categorias, 'stockEditable' => $stockEditable,
        'historial' => $editando ? historial_registro('producto', $id) : [],
    ]);
    return;
}

if ($accion === 'estado' && is_post()) {
    Acl::exigir('parametrizacion', 'editar');
    Csrf::exigir(url(RUTA_PROD));
    $p = producto_o_404((int) post('id'));
    $nuevo = (int) $p['estado'] === 1 ? 0 : 1;
    Db::exec('UPDATE productos SET estado = ? WHERE id = ?', [$nuevo, $p['id']]);
    Audit::log($nuevo ? 'activar' : 'desactivar', 'parametrizacion', 'producto', $p['id'], 'Producto ' . $p['sku'] . ' · ' . $p['nombre'],
        ['estado' => ['antes' => $p['estado'], 'despues' => $nuevo]]);
    flash('exito', 'Producto ' . ($nuevo ? 'activado' : 'desactivado') . '.' . ($nuevo ? '' : ' No estará disponible para nuevas ventas ni entradas.'));
    terminar_formulario(url(RUTA_PROD, ['a' => 'ver', 'id' => $p['id']]));
}

if ($accion === 'ver') {
    $p = producto_o_404(get_int('id'));
    view('parametrizacion/producto_ver', [
        'tituloPagina' => $p['nombre'], 'subtitulo' => 'Parametrización · Producto ' . $p['sku'],
        'p' => $p,
    ]);
    return;
}

// --------------------------------------------------------------------- listado (por bloques)
$puedeEditar = Acl::puede('parametrizacion', 'editar');
$f = [
    'categoria' => implode(',', ids_csv(get('categoria'))),
    'estado'    => in_array(get('estado'), ['0', '1'], true) ? get('estado') : '',
    // Disponibilidad del stock: «disponible» (stock sobre el mínimo) o «reponer» (en el mínimo o por debajo).
    // ?reponer=1 se mantiene por compatibilidad con enlaces anteriores (p. ej. alertas del inicio).
    'disp'      => in_array(get('disp'), ['disponible', 'reponer'], true) ? get('disp') : (get('reponer') === '1' ? 'reponer' : ''),
];
$q = mb_substr(get('q', get('nombre')), 0, 100);
$where = ['1 = 1'];
$params = [];
if ($q !== '') {
    $where[] = '(p.nombre LIKE ? OR p.sku LIKE ?' . (ctype_digit($q) && strlen($q) <= 10 ? ' OR p.id = ?' : '') . ')';
    array_push($params, Db::like($q), Db::like($q));
    if (ctype_digit($q) && strlen($q) <= 10) {
        $params[] = (int) $q;
    }
}
if ($f['categoria'] !== '') {
    $where[] = sql_en('p.categoria_id', ids_csv($f['categoria']), $params);
}
if ($f['estado'] !== '') {
    $where[] = 'p.estado = ?';
    $params[] = (int) $f['estado'];
}
if ($f['disp'] === 'reponer') {
    $where[] = 'p.stock_actual <= p.stock_minimo';
} elseif ($f['disp'] === 'disponible') {
    $where[] = 'p.stock_actual > p.stock_minimo';
}

/** Celdas de una fila del listado (el navegador las pinta sin interpretar HTML). */
function celdas_producto(array $p, $puedeEditar)
{
    list($tono) = estado_stock($p['stock_actual'], $p['stock_minimo']);
    $reponer = (int) $p['stock_actual'] <= (int) $p['stock_minimo'];
    $acc = [['u' => url(RUTA_PROD, ['a' => 'ver', 'id' => $p['id']]), 'i' => 'eye', 'l' => 'Ver detalle', 'm' => 'Detalle del producto']];
    if ($puedeEditar) {
        $acc[] = ['u' => url(RUTA_PROD, ['a' => 'editar', 'id' => $p['id']]), 'i' => 'edit', 'l' => 'Editar', 'm' => 'Editar producto'];
    }
    return ['c' => (int) $p['estado'] ? '' : 'fila-off', 'd' => [
        ['t' => 'codigo', 'v' => $p['sku']],
        ['t' => 'fuerte', 'v' => $p['nombre']],
        ['t' => 'texto', 'v' => $p['categoria']],
        ['t' => 'num', 'v' => money($p['costo'])],
        ['t' => 'num', 'v' => money($p['precio'])],
        ['t' => 'num', 'v' => numero($p['stock_actual']), 'c' => 't-' . $tono, 'b' => 1],
        ['t' => 'num', 'v' => numero($p['stock_minimo'])],
        $reponer ? ['t' => 'chip', 'v' => 'Reponer', 'c' => 'rojo'] : ['t' => 'chip', 'v' => 'Disponible', 'c' => 'verde'],
        ['t' => 'estado', 'on' => (int) $p['estado'] === 1, 'v' => (int) $p['estado'] ? 'Activo' : 'Inactivo'], // estado del producto; el stock se alerta con el color de la cifra
        ['t' => 'acciones', 'a' => $acc],
    ]];
}

$bloque = Bloques::consultar('p.id, p.sku, p.nombre, p.costo, p.precio, p.stock_actual, p.stock_minimo, p.estado, c.nombre categoria',
    'FROM productos p JOIN categorias c ON c.id = p.categoria_id WHERE ' . implode(' AND ', $where),
    $params, Orden::sql(['codigo' => 'p.sku', 'producto' => 'p.nombre', 'categoria' => 'c.nombre', 'costo' => 'p.costo', 'precio' => 'p.precio',
        'stock' => 'p.stock_actual', 'minimo' => 'p.stock_minimo',
        'disponibilidad' => '(p.stock_actual > p.stock_minimo)', 'estado' => 'p.estado'], 'p.sku', 'p.id'), $accion === 'datos' ? Bloques::numero() : 0);
$bloque['filas'] = array_map(function ($p) use ($puedeEditar) { return celdas_producto($p, $puedeEditar); }, $bloque['filas']);

if ($accion === 'datos') {
    Bloques::responder($bloque);
}

$filtros = array_filter($f, 'strlen');
view('parametrizacion/productos_lista', [
    'tituloPagina' => 'Catálogo de productos', 'subtitulo' => 'Parametrización · Consulta, búsqueda y administración',
    'bloque' => $bloque, 'filtros' => $f, 'q' => $q, 'f' => $filtros + ($q !== '' ? ['q' => $q] : []),
    'urlDatos' => url(RUTA_PROD, ['a' => 'datos'] + $filtros),
    'categorias' => Db::all('SELECT id, codigo, nombre FROM categorias ORDER BY nombre'),
    'puedeCrear' => Acl::puede('parametrizacion', 'crear'),
]);
