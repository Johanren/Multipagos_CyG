<?php
/**
 * Matriz de roles y permisos (sección 2.2 / PD-10).
 * El rol Administrador siempre tiene acceso completo y no se edita.
 */
$roles = Db::all('SELECT r.*, (SELECT COUNT(*) FROM usuarios u WHERE u.rol_id = r.id AND u.estado = 1) usuarios FROM roles r ORDER BY r.id');
$modulos = Acl::modulos();
$acciones = ['ver', 'crear', 'editar'];
$soloVer = ['inicio']; // módulos sin acciones de registro

if (is_post()) {
    Acl::exigir('seguridad', 'editar');
    Csrf::exigir(url('seguridad/roles'));
    $rolId = (int) post('rol_id', '0');
    $rol = null;
    foreach ($roles as $r) {
        if ((int) $r['id'] === $rolId) {
            $rol = $r;
        }
    }
    if (!$rol || (int) $rol['es_admin'] === 1) {
        abort(403, 'El rol Administrador tiene acceso completo y no se puede modificar.');
    }
    $enviado = isset($_POST['p']) && is_array($_POST['p']) ? $_POST['p'] : [];
    $antes = [];
    foreach (Db::all('SELECT * FROM rol_permisos WHERE rol_id = ?', [$rolId]) as $fila) {
        $antes[$fila['modulo_codigo']] = $fila;
    }
    $cambios = [];
    Db::tx(function () use ($modulos, $acciones, $enviado, $rolId, $antes, $soloVer, &$cambios) {
        foreach ($modulos as $codigo => $m) {
            $val = [];
            foreach ($acciones as $a) {
                $val[$a] = isset($enviado[$codigo][$a]) && $enviado[$codigo][$a] === '1' ? 1 : 0;
            }
            if (in_array($codigo, $soloVer, true)) {
                $val['crear'] = 0;
                $val['editar'] = 0;
            }
            if ($val['crear'] || $val['editar']) {
                $val['ver'] = 1; // registrar o editar implica consultar
            }
            Db::exec('INSERT INTO rol_permisos (rol_id, modulo_codigo, ver, crear, editar) VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE ver = VALUES(ver), crear = VALUES(crear), editar = VALUES(editar)',
                [$rolId, $codigo, $val['ver'], $val['crear'], $val['editar']]);
            foreach ($acciones as $a) {
                $previo = isset($antes[$codigo]) ? (int) $antes[$codigo][$a] : 0;
                if ($previo !== $val[$a]) {
                    $cambios[$codigo . '.' . $a] = ['antes' => $previo, 'despues' => $val[$a]];
                }
            }
        }
    });
    if ($cambios) {
        Audit::log('permisos', 'seguridad', 'rol', $rolId, 'Permisos del rol ' . $rol['nombre'], $cambios);
        flash('exito', 'Permisos del rol «' . $rol['nombre'] . '» actualizados (' . count($cambios) . ' cambio(s)). Aplican desde la siguiente acción de cada usuario.');
    } else {
        flash('aviso', 'No hubo cambios en los permisos.');
    }
    terminar_formulario(url('seguridad/roles', ['rol' => $rolId]));
}

$seleccionado = get_int('rol', 2);
$permisos = [];
foreach (Db::all('SELECT * FROM rol_permisos') as $p) {
    $permisos[(int) $p['rol_id']][$p['modulo_codigo']] = $p;
}

view('seguridad/roles', [
    'tituloPagina' => 'Roles y permisos', 'subtitulo' => 'Seguridad · Qué puede hacer cada rol en cada módulo',
    'roles' => $roles, 'modulos' => $modulos, 'acciones' => $acciones, 'permisos' => $permisos, 'soloVer' => $soloVer,
    'seleccionado' => $seleccionado, 'puedeEditar' => Acl::puede('seguridad', 'editar'),
]);
