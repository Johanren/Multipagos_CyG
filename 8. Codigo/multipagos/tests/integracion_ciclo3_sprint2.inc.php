<?php
/**
 * Pruebas de integración del ciclo de pruebas 3 del Sprint 2 (El Contratante, 22/12/2026).
 * Se incluyen desde tests/integracion.php: reutilizan $admin.
 */
Prueba::grupo('Ciclo de pruebas 3 del Sprint 2');
Prueba::caso('PI-C3-01', 'Precio unitario: sin asterisco (opcional) en los servicios «Otro» y obligatorio en Papelería', function () use ($admin) {
    $ver = function ($tipo) use ($admin) {
        $id = Db::insert("INSERT INTO servicios (nombre, tipo, precio_unitario, estado, descripcion) VALUES (?, ?, 500, 1, '')", ['QA Libre C3 ' . $tipo . random_int(1000, 9999), $tipo]);
        try {
            $admin->get('index.php?r=parametrizacion/servicios&a=editar&id=' . $id);
            igual(200, $admin->estado);
            return $admin->cuerpo;
        } finally {
            Db::exec('DELETE FROM servicios WHERE id = ?', [$id]);
        }
    };
    $otro = $ver('Otro');
    contiene('data-precio-obligatorio hidden>*', $otro);
    contiene('data-precio-opcional>· opcional', $otro);
    $pap = $ver('Papelería');
    contiene('data-precio-obligatorio>*', $pap);
    contiene('data-precio-opcional hidden>', $pap);
});
Prueba::caso('PI-C3-02', 'Los historiales cargan el ícono de cada acción (ver, editar, anular y habilitar) en todos los módulos', function () use ($admin) {
    foreach (['servicios/transacciones&a=historial', 'servicios/otros&a=historial', 'productos/ventas&a=historial', 'inventario/movimientos'] as $r) {
        $admin->get('index.php?r=' . $r);
        igual(200, $admin->estado, $r);
        foreach (['eye', 'edit', Anulacion::accion('x', 1, 1, '')['i'], Anulacion::accion('x', 1, 0, '')['i']] as $i) {
            afirmar((bool) preg_match('#<span data-i="' . $i . '"><svg.*?<(path|circle)#s', $admin->cuerpo), $r . ': falta el ícono «' . $i . '»');
        }
    }
});
Prueba::caso('PI-C3-03', 'Cambio de contraseña: opción de ver cada clave y parámetros que se marcan al cumplirse', function () use ($admin) {
    $admin->get('index.php?r=clave');
    igual(200, $admin->estado);
    igual(3, substr_count($admin->cuerpo, 'data-ver-clave'));
    igual(3, substr_count($admin->cuerpo, 'type="password"'), 'las claves siguen ocultas al abrir');
    foreach (['largo', 'mezcla', 'igual'] as $x) {
        contiene('data-regla="' . $x . '"', $admin->cuerpo);
    }
});
