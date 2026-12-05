<?php
/**
 * RF-PAR-CAT-01 y 02: crear, consultar y editar categorías de inventario.
 * El código de la categoría es el prefijo del SKU de sus productos (LLA-001).
 */
const RUTA_CAT = 'parametrizacion/categorias';
$accion = get('a', 'lista');
$campos = ['codigo', 'nombre', 'descripcion', 'estado'];

function categoria_o_404($id)
{
    $c = $id > 0 ? Db::one('SELECT * FROM categorias WHERE id = ?', [$id]) : null;
    if (!$c) {
        abort(404, 'La categoría solicitada no existe.');
    }
    return $c;
}

if ($accion === 'nuevo' || $accion === 'editar') {
    $editando = $accion === 'editar';
    Acl::exigir('parametrizacion', $editando ? 'editar' : 'crear');
    $id = get_int('id');
    $actual = $editando ? categoria_o_404($id) : null;
    $errores = [];
    $form = $actual ?: ['codigo' => '', 'nombre' => '', 'descripcion' => '', 'estado' => 1];

    if (is_post()) {
        Csrf::exigir(url(RUTA_CAT));
        $form = [
            'codigo'      => $editando ? $actual['codigo'] : mb_strtoupper(post('codigo'), 'UTF-8'),
            'nombre'      => post('nombre'),
            'descripcion' => post('descripcion'),
            'estado'      => post('estado', '1') === '0' ? 0 : 1,
        ];
        $v = new Validator($form);
        $v->requerido('codigo', 'El código')->patron('codigo', '/^[A-Z]{2,5}$/', 'El código debe tener de 2 a 5 letras (sin tildes ni números), ej. LLA.')
          ->requerido('nombre', 'El nombre')->max('nombre', 100, 'El nombre')
          ->max('descripcion', 500, 'La descripción');
        $errores = $v->errores();
        if (!$editando && !isset($errores['codigo']) && Db::val('SELECT 1 FROM categorias WHERE codigo = ?', [$form['codigo']])) {
            $errores['codigo'] = 'Ya existe una categoría con este código.';
        }
        if (!isset($errores['nombre']) && Db::val('SELECT 1 FROM categorias WHERE nombre = ? AND id <> ?', [$form['nombre'], $editando ? $id : 0])) {
            $errores['nombre'] = 'Ya existe una categoría con este nombre.';
        }
        if (!$errores) {
            $u = Auth::user();
            if ($editando) {
                Db::exec('UPDATE categorias SET nombre = ?, descripcion = ?, estado = ? WHERE id = ?',
                    [$form['nombre'], $form['descripcion'], $form['estado'], $id]);
                $cambios = Audit::diff($actual, $form, $campos);
                if ($cambios) {
                    Audit::log('editar', 'parametrizacion', 'categoria', $id, 'Categoría ' . $form['codigo'] . ' · ' . $form['nombre'], $cambios);
                }
                flash('exito', $cambios ? 'Categoría actualizada correctamente.' : 'No hubo cambios para guardar.');
            } else {
                $id = Db::insert('INSERT INTO categorias (codigo, nombre, descripcion, estado, creado_por) VALUES (?, ?, ?, ?, ?)',
                    [$form['codigo'], $form['nombre'], $form['descripcion'], $form['estado'], $u['id']]);
                Audit::log('crear', 'parametrizacion', 'categoria', $id, 'Categoría ' . $form['codigo'] . ' · ' . $form['nombre'], $form);
                flash('exito', 'Categoría «' . $form['nombre'] . '» creada.');
            }
            terminar_formulario(url(RUTA_CAT, ['a' => 'ver', 'id' => $id]), true);
        }
    }
    view('parametrizacion/categoria_form', [
        'tituloPagina' => $editando ? 'Editar categoría' : 'Nueva categoría', 'subtitulo' => 'Parametrización · Categorías',
        'form' => $form, 'errores' => $errores, 'editando' => $editando, 'actual' => $actual,
        'historial' => $editando ? historial_registro('categoria', $id) : [],
    ]);
    return;
}

if ($accion === 'estado' && is_post()) {
    Acl::exigir('parametrizacion', 'editar');
    Csrf::exigir(url(RUTA_CAT));
    $c = categoria_o_404((int) post('id'));
    $nuevo = (int) $c['estado'] === 1 ? 0 : 1;
    Db::exec('UPDATE categorias SET estado = ? WHERE id = ?', [$nuevo, $c['id']]);
    Audit::log($nuevo ? 'activar' : 'desactivar', 'parametrizacion', 'categoria', $c['id'],
        'Categoría ' . $c['codigo'] . ' · ' . $c['nombre'], ['estado' => ['antes' => $c['estado'], 'despues' => $nuevo]]);
    flash('exito', 'Categoría ' . ($nuevo ? 'activada' : 'desactivada') . '.' . ($nuevo ? '' : ' Sus productos se conservan, pero no podrá asignarla a productos nuevos.'));
    terminar_formulario(url(RUTA_CAT, ['a' => 'ver', 'id' => $c['id']]));
}

/** Celdas de un producto dentro del detalle de la categoría. */
function celdas_producto_cat(array $p)
{
    list($tono) = estado_stock($p['stock_actual'], $p['stock_minimo']);
    return ['c' => (int) $p['estado'] ? '' : 'fila-off', 'd' => [
        ['t' => 'codigo', 'v' => $p['sku']],
        ['t' => 'fuerte', 'v' => $p['nombre']],
        ['t' => 'num', 'v' => money($p['precio'])],
        ['t' => 'num', 'v' => numero($p['stock_actual']), 'c' => 't-' . $tono, 'b' => 1],
        ['t' => 'estado', 'on' => (int) $p['estado'] === 1, 'v' => (int) $p['estado'] ? 'Activo' : 'Inactivo'], // estado del producto; el stock se alerta con el color de la cifra
        ['t' => 'acciones', 'a' => [['u' => url('parametrizacion/productos', ['a' => 'ver', 'id' => $p['id']]), 'i' => 'eye', 'l' => 'Ver producto', 'm' => 'Detalle del producto']]],
    ]];
}

if ($accion === 'ver' || $accion === 'productos') {
    $c = categoria_o_404(get_int('id'));
    $q = mb_substr(get('q'), 0, 100);
    $where = 'FROM productos WHERE categoria_id = ?';
    $params = [(int) $c['id']];
    if ($q !== '') {
        $where .= ' AND (nombre LIKE ? OR sku LIKE ?)';
        array_push($params, Db::like($q), Db::like($q));
    }
    $productos = Bloques::consultar('id, sku, nombre, precio, stock_actual, stock_minimo, estado', $where, $params,
        Orden::sql(['codigo' => 'sku', 'producto' => 'nombre', 'precio' => 'precio', 'stock' => 'stock_actual', 'estado' => 'estado'], 'sku', 'id'),
        $accion === 'productos' ? Bloques::numero() : 0);
    $productos['filas'] = array_map('celdas_producto_cat', $productos['filas']);
    if ($accion === 'productos') {
        Bloques::responder($productos);
    }
    $resumen = Db::one('SELECT COUNT(*) total, COALESCE(SUM(estado = 1), 0) activos,
            COALESCE(SUM(estado = 1 AND stock_actual <= stock_minimo), 0) por_reponer,
            COALESCE(SUM(CASE WHEN estado = 1 THEN stock_actual * costo END), 0) valor
        FROM productos WHERE categoria_id = ?', [(int) $c['id']]);
    view('parametrizacion/categoria_ver', [
        'tituloPagina' => $c['nombre'], 'subtitulo' => 'Parametrización · Categoría ' . $c['codigo'],
        'c' => $c, 'productos' => $productos, 'resumen' => $resumen,
    ]);
    return;
}

$categorias = Db::all('SELECT c.*, COUNT(p.id) productos, SUM(p.estado = 1) activos,
        SUM(p.estado = 1 AND p.stock_actual <= p.stock_minimo) por_reponer
    FROM categorias c LEFT JOIN productos p ON p.categoria_id = c.id
    GROUP BY c.id ORDER BY c.estado DESC, c.nombre');

view('parametrizacion/categorias_lista', [
    'tituloPagina' => 'Categorías', 'subtitulo' => 'Parametrización · Catálogo unificado de inventario',
    'categorias' => $categorias, 'puedeCrear' => Acl::puede('parametrizacion', 'crear'),
    'puedeEditar' => Acl::puede('parametrizacion', 'editar'),
]);
