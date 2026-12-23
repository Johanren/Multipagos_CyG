<?php
/**
 * Pruebas de integración y seguridad por HTTP contra el servidor real (DEV/UAT).
 *
 *   php tests/integracion.php [--url=http://localhost/harol_soft/8.%20Codigo/multipagos/dev]
 *
 * Prepara cuentas QA (tests/qa_usuarios.php), ejecuta ataques y flujos
 * completos, y deja los módulos y permisos como estaban.
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';
require __DIR__ . '/lib/Prueba.php';
require __DIR__ . '/lib/Cliente.php';

$opts = getopt('', ['url:']);
$BASE = isset($opts['url']) ? $opts['url'] : 'http://localhost/harol_soft/8.%20Codigo/multipagos/dev';   // las pruebas corren en DEV

exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/qa_usuarios.php'), $o, $rc);
if ($rc !== 0) {
    fwrite(STDERR, implode("\n", $o) . "\n");
    exit(1);
}
$Q = json_decode(file_get_contents(APP_ROOT . '/storage/qa_credenciales.json'), true);
$sufijo = date('His') . random_int(10, 99);
$nuevo = function () use ($BASE) { return new Cliente($BASE); };

// Sesiones reutilizables
$admin = $nuevo();
$admin->ingresar('qa_admin', $Q['qa_admin']);
$cajero = $nuevo();
$cajero->ingresar('qa_cajero', $Q['qa_cajero']);
$auditor = $nuevo();
$auditor->ingresar('qa_auditor', $Q['qa_auditor']);

// ============================================================ servidor
Prueba::grupo('Servidor y superficie expuesta');
Prueba::caso('PI-SV-01', 'Encabezados de seguridad (CSP, anti-clickjacking, nosniff, no-store)', function () use ($nuevo) {
    $c = $nuevo()->get('index.php?r=login');
    igual(200, $c->estado);
    contiene("default-src 'self'", $c->encabezado('content-security-policy'));
    contiene("frame-ancestors 'none'", $c->encabezado('content-security-policy'));
    igual('DENY', $c->encabezado('x-frame-options'));
    igual('nosniff', $c->encabezado('x-content-type-options'));
    contiene('no-store', $c->encabezado('cache-control'));
    igual(null, $c->encabezado('x-powered-by'), 'No debe revelar la versión de PHP');
});
Prueba::caso('PI-SV-02', 'Cookie de sesión HttpOnly, SameSite=Strict y limitada a la ruta de la app', function () use ($nuevo) {
    $c = $nuevo()->get('index.php?r=login');
    $sc = $c->encabezado('set-cookie');
    contiene('MPCYG_APP=', $sc);
    contiene('HttpOnly', $sc);
    contiene('SameSite=Strict', $sc);
    contiene('path=/harol_soft/8.%20Codigo/multipagos/', $sc);
});
Prueba::caso('PI-SV-03', 'Archivos internos no son accesibles por web', function () use ($nuevo) {
    $c = $nuevo();
    foreach (['app/config.php', 'app/lib/Db.php', 'app/views/layout.php', 'storage/qa_credenciales.json', 'storage/logs/',
              'instalar.php', 'tests/unitarias.php', 'tests/lib/Cliente.php', '.htaccess', '.gitignore',
              '../../9.%20Base%20de%20datos/01_esquema.sql', '../../9.%20Base%20de%20datos/02_datos_iniciales.sql'] as $r) {
        $c->get($r, false);
        afirmar(in_array($c->estado, [403, 404], true), "$r respondió {$c->estado}");
    }
});
Prueba::caso('PI-SV-04', 'Sin listado de directorios', function () use ($nuevo) {
    $c = $nuevo()->get('assets/img/', false);
    afirmar(in_array($c->estado, [403, 404], true), 'assets/img/ respondió ' . $c->estado);
});
Prueba::caso('PI-SV-05', 'Métodos no permitidos y rutas inexistentes', function () use ($nuevo) {
    $c = $nuevo();
    igual(405, $c->pedir('PUT', 'index.php?r=login')->estado);
    igual(405, $c->pedir('DELETE', 'index.php?r=inicio')->estado);
    igual(404, $c->get('index.php?r=no/existe')->estado);
    igual(404, $c->get('index.php?r=../app/config')->estado);
    igual(404, $c->get('index.php?r=inicio%00')->estado);
});

// ============================================================ autenticación
Prueba::grupo('Autenticación y sesión');
Prueba::caso('PI-AU-01', 'Sin sesión, cualquier página redirige al ingreso', function () use ($nuevo) {
    foreach (['index.php?r=inicio', 'index.php?r=parametrizacion/productos', 'index.php?r=seguridad/bitacora'] as $r) {
        $c = $nuevo()->get($r, false);
        igual(303, $c->estado, $r);
        contiene('r=login', $c->ubicacion);
    }
});
Prueba::caso('PI-AU-02', 'Ingreso sin token CSRF es rechazado', function () use ($nuevo, $Q) {
    $c = $nuevo();
    $c->get('index.php?r=login');
    $c->post('index.php?r=login', ['usuario' => 'qa_admin', 'clave' => $Q['qa_admin']]);
    contiene('demasiado tiempo', $c->cuerpo);
    igual(303, $c->get('index.php?r=inicio', false)->estado);
});
Prueba::caso('PI-AU-03', 'Clave errada: mensaje genérico, sin sesión', function () use ($nuevo) {
    $c = $nuevo()->ingresar('qa_admin', 'NoEsLaClave123');
    contiene('Usuario o contraseña incorrectos', $c->cuerpo);
    igual(303, $c->get('index.php?r=inicio', false)->estado);
});
Prueba::caso('PI-AU-04', 'Ingreso correcto lleva al panel principal', function () use ($admin) {
    $admin->get('index.php?r=inicio');
    igual(200, $admin->estado);
    contiene('Panel principal', $admin->cuerpo);
    contiene('QA Administradora', $admin->cuerpo);
});
Prueba::caso('PI-AU-05', 'Fijación de sesión: el identificador cambia al ingresar', function () use ($nuevo, $Q) {
    $c = $nuevo();
    $c->get('index.php?r=login');
    $antes = $c->cookie('MPCYG_APP');
    $c->post('index.php?r=login', $c->tokens() + ['usuario' => 'qa_admin', 'clave' => $Q['qa_admin']]);
    afirmar($c->cookie('MPCYG_APP') && $c->cookie('MPCYG_APP') !== $antes, 'El ID de sesión no se regeneró');
});
Prueba::caso('PI-AU-06', 'Identificador de sesión inventado por un atacante es descartado', function () use ($nuevo) {
    $c = $nuevo();
    $c->fijarCookie('MPCYG_APP', 'atacante' . str_repeat('A', 40));
    $c->get('index.php?r=login');
    afirmar($c->cookie('MPCYG_APP') !== 'atacante' . str_repeat('A', 40), 'Aceptó un ID de sesión no emitido por el servidor');
});
Prueba::caso('PI-AU-07', 'Cerrar sesión solo por POST con token; la cookie vieja deja de servir', function () use ($nuevo, $Q) {
    $c = $nuevo()->ingresar('qa_cajero', $Q['qa_cajero']);
    $vieja = $c->cookie('MPCYG_APP');
    $c->get('index.php?r=salir');
    igual(200, $c->get('index.php?r=inicio')->estado, 'GET a salir no debe cerrar la sesión');
    $c->post('index.php?r=salir', $c->tokens('r=salir'));
    contiene('Sesión cerrada', $c->cuerpo);
    $robada = $nuevo();
    $robada->fijarCookie('MPCYG_APP', $vieja);
    igual(303, $robada->get('index.php?r=inicio', false)->estado, 'La cookie anterior sigue activa');
});
Prueba::caso('PI-AU-08', 'Bloqueo de cuenta tras 5 intentos (fuerza bruta)', function () use ($nuevo, $Q) {
    for ($i = 0; $i < 5; $i++) {
        $nuevo()->ingresar('qa_bloqueo', 'Intento' . $i . 'Errado');
    }
    $c = $nuevo()->ingresar('qa_bloqueo', $Q['qa_bloqueo']);
    contiene('bloqueada', $c->cuerpo);
    igual(303, $c->get('index.php?r=inicio', false)->estado);
});
Prueba::caso('PI-AU-10', 'Restablecer la contraseña de alguien cierra sus sesiones abiertas', function () use ($nuevo, $admin, $Q) {
    $victima = $nuevo()->ingresar('qa_auditor', $Q['qa_auditor']);
    igual(200, $victima->get('index.php?r=inicio')->estado);
    $id = (int) Db::val("SELECT id FROM usuarios WHERE usuario = 'qa_auditor'");
    $admin->get('index.php?r=seguridad/usuarios&a=ver&id=' . $id);
    $admin->post('index.php?r=seguridad/usuarios&a=restablecer', $admin->tokens('a=restablecer') + ['id' => (string) $id]);
    contiene('nueva contraseña temporal', $admin->cuerpo);
    igual(303, $victima->get('index.php?r=inicio', false)->estado, 'La sesión anterior siguió activa');
    // Deja la cuenta como estaba para las pruebas siguientes
    Db::exec('UPDATE usuarios SET password_hash = ?, debe_cambiar_clave = 0 WHERE id = ?', [Auth::hash($Q['qa_auditor']), $id]);
});
Prueba::caso('PI-AU-09', 'La sesión de la operación no abre la consola', function () use ($admin, $Q, $nuevo) {
    $admin->get('consola/index.php', false);
    igual(303, $admin->estado);
    contiene('a=login', $admin->ubicacion);
    $c = $nuevo()->ingresar('qa_admin', $Q['qa_admin'], true);
    contiene('Usuario o contraseña incorrectos', $c->cuerpo, 'Credenciales de la operación no valen en la consola');
});

// ============================================================ autorización
Prueba::grupo('Autorización por rol');
Prueba::caso('PI-RO-01', 'Cajero: sin acceso a Seguridad (ni en menú ni por URL)', function () use ($cajero) {
    $cajero->get('index.php?r=inicio');
    no_contiene('r=seguridad%2Fusuarios', $cajero->cuerpo);
    igual(403, $cajero->get('index.php?r=seguridad/usuarios')->estado);
    igual(403, $cajero->get('index.php?r=seguridad/bitacora')->estado);
});
Prueba::caso('PI-RO-02', 'Cajero: consulta productos pero no crea ni edita', function () use ($cajero) {
    igual(200, $cajero->get('index.php?r=parametrizacion/productos')->estado);
    no_contiene('Nuevo producto', $cajero->cuerpo);
    igual(403, $cajero->get('index.php?r=parametrizacion/productos&a=nuevo')->estado);
    igual(403, $cajero->get('index.php?r=parametrizacion/productos&a=editar&id=1')->estado);
});
Prueba::caso('PI-RO-03', 'Cajero: un POST directo (sin pasar por la pantalla) también se bloquea', function () use ($cajero) {
    $cajero->get('index.php?r=parametrizacion/productos&a=ver&id=1');
    $cajero->post('index.php?r=parametrizacion/productos&a=estado', ['id' => 1, '_csrf' => 'x', '_nonce' => 'y']);
    igual(403, $cajero->estado);
});
Prueba::caso('PI-RO-04', 'Auditoría: ve la bitácora pero no puede registrar', function () use ($auditor, $Q) {
    $auditor->ingresar('qa_auditor', $Q['qa_auditor']);
    igual(200, $auditor->get('index.php?r=seguridad/bitacora')->estado);
    contiene('Bitácora de auditoría', $auditor->cuerpo);
    igual(403, $auditor->get('index.php?r=parametrizacion/servicios&a=nuevo')->estado);
    igual(403, $auditor->get('index.php?r=seguridad/usuarios&a=nuevo')->estado);
});
Prueba::caso('PI-RO-05', 'Los accesos denegados quedan en la bitácora', function () {
    afirmar((int) Db::val("SELECT COUNT(*) FROM bitacora WHERE accion = 'acceso_denegado' AND usuario_nombre LIKE '%qa_cajero%' AND creado_en >= NOW() - INTERVAL 5 MINUTE") > 0);
});

// ============================================================ CSRF y formularios
Prueba::grupo('CSRF, doble envío y validaciones');
Prueba::caso('PI-FO-01', 'POST sin tokens: rechazado (403) y no se guarda nada', function () use ($admin, $sufijo) {
    $admin->post('index.php?r=parametrizacion/servicios&a=nuevo', ['nombre' => 'CSRF ' . $sufijo, 'tipo' => 'Papelería', 'precio_unitario' => '500']);
    igual(403, $admin->estado);
    igual(null, Db::val('SELECT id FROM servicios WHERE nombre = ?', ['CSRF ' . $sufijo]));
});
Prueba::caso('PI-FO-02', 'POST desde otro sitio (Origin ajeno) es rechazado aunque tenga token', function () use ($admin, $sufijo) {
    $admin->get('index.php?r=parametrizacion/servicios&a=nuevo');
    $t = $admin->tokens('a=nuevo');
    $admin->origen = 'https://atacante.example';
    $admin->post('index.php?r=parametrizacion/servicios&a=nuevo', $t + ['nombre' => 'Origen ' . $sufijo, 'tipo' => 'Papelería', 'precio_unitario' => '500', 'estado' => '1']);
    $admin->origen = null;
    igual(403, $admin->estado);
    igual(null, Db::val('SELECT id FROM servicios WHERE nombre = ?', ['Origen ' . $sufijo]));
});
Prueba::caso('PI-FO-03', 'Doble envío del mismo formulario registra una sola vez', function () use ($admin, $sufijo) {
    $admin->get('index.php?r=parametrizacion/servicios&a=nuevo');
    $datos = $admin->tokens('a=nuevo') + ['nombre' => 'Doble ' . $sufijo, 'tipo' => 'Papelería', 'precio_unitario' => '700', 'estado' => '1'];
    $admin->post('index.php?r=parametrizacion/servicios&a=nuevo', $datos);
    $admin->post('index.php?r=parametrizacion/servicios&a=nuevo', $datos);
    contiene('ya había sido enviado', $admin->cuerpo);
    igual(1, (int) Db::val('SELECT COUNT(*) FROM servicios WHERE nombre = ?', ['Doble ' . $sufijo]));
});
Prueba::caso('PI-FO-04', 'CA-02: servicio sin nombre ni tipo no se guarda e informa los campos', function () use ($admin) {
    $admin->get('index.php?r=parametrizacion/servicios&a=nuevo');
    $admin->post('index.php?r=parametrizacion/servicios&a=nuevo', $admin->tokens('a=nuevo') + ['nombre' => '', 'tipo' => '', 'precio_unitario' => '']);
    igual(200, $admin->estado);
    contiene('El nombre es obligatorio', $admin->cuerpo);
    contiene('El tipo es obligatorio', $admin->cuerpo);
});
Prueba::caso('PI-FO-05', 'Papelería exige precio > 0; texto y negativos en precio se rechazan', function () use ($admin, $sufijo) {
    foreach (['0' => 'mayor a $0', '-500' => 'sin decimales ni negativos', 'abc' => 'sin decimales ni negativos', '1,5' => 'sin decimales ni negativos'] as $valor => $msg) {
        $admin->get('index.php?r=parametrizacion/servicios&a=nuevo');
        $admin->post('index.php?r=parametrizacion/servicios&a=nuevo', $admin->tokens('a=nuevo') + ['nombre' => 'Precio ' . $sufijo, 'tipo' => 'Papelería', 'precio_unitario' => $valor, 'estado' => '1']);
        contiene($msg, $admin->cuerpo, "precio «{$valor}»");
    }
    igual(null, Db::val('SELECT id FROM servicios WHERE nombre = ?', ['Precio ' . $sufijo]));
});
Prueba::caso('PI-FO-06', 'Longitudes máximas: nombre de 101 caracteres se rechaza', function () use ($admin) {
    $admin->get('index.php?r=parametrizacion/categorias&a=nuevo');
    $admin->post('index.php?r=parametrizacion/categorias&a=nuevo', $admin->tokens('a=nuevo') + ['codigo' => 'ZZQ', 'nombre' => str_repeat('n', 101), 'estado' => '1']);
    contiene('máximo 100 caracteres', $admin->cuerpo);
});

// ============================================================ inyección
Prueba::grupo('Inyección (XSS y SQL)');
$xss = '<script>alert(1)</script><img src=x onerror=alert(2)> ' . $sufijo;
Prueba::caso('PI-IN-01', 'XSS almacenado: el nombre malicioso se muestra escapado', function () use ($admin, $xss) {
    $admin->get('index.php?r=parametrizacion/productos&a=nuevo');
    $admin->post('index.php?r=parametrizacion/productos&a=nuevo', $admin->tokens('a=nuevo') + [
        'nombre' => $xss, 'categoria_id' => '1', 'costo' => '1000', 'precio' => '2000', 'stock_inicial' => '1', 'stock_minimo' => '0', 'estado' => '1', 'descripcion' => '"><svg onload=alert(3)>']);
    igual(200, $admin->estado);
    no_contiene('<script>alert(1)</script>', $admin->cuerpo);
    no_contiene('<img src=x onerror', $admin->cuerpo);
    no_contiene('<svg onload', $admin->cuerpo);
    contiene('&lt;script&gt;alert(1)&lt;/script&gt;', $admin->cuerpo);
    $admin->get('index.php?r=parametrizacion/productos&nombre=' . rawurlencode($xss));
    no_contiene('<script>alert(1)</script>', $admin->cuerpo);
    $admin->get('index.php?r=seguridad/bitacora');
    no_contiene('<script>alert(1)</script>', $admin->cuerpo);
});
Prueba::caso('PI-IN-02', 'XSS reflejado en filtros de búsqueda', function () use ($admin) {
    $admin->get('index.php?r=parametrizacion/servicios&nombre=' . rawurlencode('"><script>alert(9)</script>'));
    no_contiene('<script>alert(9)</script>', $admin->cuerpo);
});
Prueba::caso('PI-IN-03', 'Inyección SQL en filtros: sin error y sin filtrar datos', function () use ($admin) {
    $total = (int) Db::val('SELECT COUNT(*) FROM productos');
    foreach (["' OR '1'='1", "x' UNION SELECT usuario, password_hash FROM usuarios -- ", "1; DROP TABLE productos; --", "%' AND SLEEP(3) AND '%'='"] as $ataque) {
        $t = microtime(true);
        $admin->get('index.php?r=parametrizacion/productos&nombre=' . rawurlencode($ataque) . '&codigo=' . rawurlencode($ataque));
        igual(200, $admin->estado, "Ataque: $ataque");
        afirmar(microtime(true) - $t < 2.5, 'Posible inyección por tiempo');
        no_contiene('$argon2', $admin->cuerpo);
        contiene('No hay productos que coincidan', $admin->cuerpo);
    }
    igual($total, (int) Db::val('SELECT COUNT(*) FROM productos'));
});
Prueba::caso('PI-IN-04', 'Parámetros numéricos manipulados no rompen la app', function () use ($admin) {
    foreach (['1 OR 1=1', '-1', '99999999999', '1e3', '0x1'] as $id) {
        $admin->get('index.php?r=parametrizacion/productos&a=ver&id=' . rawurlencode($id));
        igual(404, $admin->estado, "id=$id");
    }
    $admin->get('index.php?r=parametrizacion/productos&p=' . rawurlencode('-5; DROP'));
    igual(200, $admin->estado);
});
Prueba::caso('PI-IN-05', 'Campos de tipo arreglo inesperado no generan errores', function () use ($admin) {
    $admin->get('index.php?r=parametrizacion/categorias&a=nuevo');
    $t = $admin->tokens('a=nuevo');
    $admin->post('index.php?r=parametrizacion/categorias&a=nuevo', $t + ['codigo[]' => 'AB', 'nombre[x]' => 'y']);
    igual(200, $admin->estado);
    contiene('es obligatorio', $admin->cuerpo);
});

// ============================================================ listados por bloques y modales
Prueba::grupo('Listados por bloques y ventanas modales');
Prueba::caso('PI-BL-01', 'El listado entrega como máximo 100 registros por bloque', function () use ($admin) {
    $total = (int) Db::val('SELECT COUNT(*) FROM productos');
    $admin->get('index.php?r=parametrizacion/productos&a=datos&bloque=0');
    contiene('application/json', $admin->encabezado('content-type'));
    $d = json_decode($admin->cuerpo, true);
    igual($total, $d['total']);
    igual(min(100, $total), count($d['filas']));
});
Prueba::caso('PI-BL-02', 'El bloque 1 empieza en el registro 101 (página 11)', function () use ($admin) {
    if ((int) Db::val('SELECT COUNT(*) FROM productos') <= 100) { return; }
    $sku101 = Db::val('SELECT sku FROM productos ORDER BY sku LIMIT 1 OFFSET 100');
    $admin->get('index.php?r=parametrizacion/productos&a=datos&bloque=1');
    $d = json_decode($admin->cuerpo, true);
    igual($sku101, $d['filas'][0]['d'][0]['v']);
});
Prueba::caso('PI-BL-03', 'La página inicial no trae más de 100 productos', function () use ($admin) {
    $admin->get('index.php?r=parametrizacion/productos');
    preg_match('#<script type="application/json" data-bloque-inicial>(.*?)</script>#s', $admin->cuerpo, $m);
    $d = json_decode($m[1], true);
    afirmar(count($d['filas']) <= 100, 'Se enviaron ' . count($d['filas']) . ' filas');
});
Prueba::caso('PI-BL-04', 'Búsqueda en la base de datos por código', function () use ($admin) {
    $sku = Db::val('SELECT sku FROM productos ORDER BY id DESC LIMIT 1');
    $admin->get('index.php?r=parametrizacion/productos&a=datos&bloque=0&q=' . rawurlencode($sku));
    $d = json_decode($admin->cuerpo, true);
    afirmar($d['total'] >= 1, 'No encontró ' . $sku);
    igual($sku, $d['filas'][0]['d'][0]['v']);
});
Prueba::caso('PI-BL-05', 'Los datos incrustados no permiten cerrar la etiqueta script (XSS)', function () use ($admin) {
    $admin->get('index.php?r=parametrizacion/productos&q=' . rawurlencode('script'));
    preg_match('#<script type="application/json" data-bloque-inicial>(.*?)</script>#s', $admin->cuerpo, $m);
    afirmar(isset($m[1]), 'Sin bloque inicial');
    no_contiene('<', $m[1], 'El JSON incrustado contiene <');
});
Prueba::caso('PI-BL-06', 'Servicios y detalle de categoría también van por bloques', function () use ($admin) {
    $admin->get('index.php?r=parametrizacion/servicios&a=datos&bloque=0');
    afirmar(is_array(json_decode($admin->cuerpo, true)['filas']));
    $admin->get('index.php?r=parametrizacion/categorias&a=productos&id=1&bloque=0');
    afirmar(is_array(json_decode($admin->cuerpo, true)['filas']));
});
Prueba::caso('PI-BL-07', 'Un bloque fuera de rango responde vacío sin error', function () use ($admin) {
    $admin->get('index.php?r=parametrizacion/productos&a=datos&bloque=99999');
    igual(200, $admin->estado);
    igual([], json_decode($admin->cuerpo, true)['filas']);
});
Prueba::caso('PI-MO-01', 'En modal el formulario llega sin el marco de la página', function () use ($admin) {
    $admin->pedir('GET', 'index.php?r=parametrizacion/servicios&a=nuevo', null, true, ['X-Modal: 1']);
    igual(200, $admin->estado);
    contiene('name="_nonce"', $admin->cuerpo);
    no_contiene('<html', $admin->cuerpo);
    no_contiene('class="side"', $admin->cuerpo);
});
Prueba::caso('PI-MO-02', 'Guardar desde el modal responde JSON con el aviso (sin recargar)', function () use ($admin, $sufijo) {
    $admin->pedir('GET', 'index.php?r=parametrizacion/categorias&a=nuevo', null, true, ['X-Modal: 1']);
    $cod = 'M' . chr(65 + random_int(0, 25)) . chr(65 + random_int(0, 25)) . chr(65 + random_int(0, 25));
    $admin->pedir('POST', 'index.php?r=parametrizacion/categorias&a=nuevo', $admin->tokens() + ['codigo' => $cod, 'nombre' => 'Modal ' . $sufijo, 'estado' => '1'], true, ['X-Modal: 1']);
    contiene('application/json', $admin->encabezado('content-type'));
    $d = json_decode($admin->cuerpo, true);
    igual(true, $d['ok']);
    contiene('creada', $d['avisos'][0]['mensaje']);
    afirmar(Db::val('SELECT id FROM categorias WHERE codigo = ?', [$cod]) !== null);
});
Prueba::caso('PI-MO-03', 'En modal los errores de validación vuelven en el mismo formulario', function () use ($admin) {
    $admin->pedir('GET', 'index.php?r=parametrizacion/productos&a=nuevo', null, true, ['X-Modal: 1']);
    $admin->pedir('POST', 'index.php?r=parametrizacion/productos&a=nuevo', $admin->tokens() + ['nombre' => '', 'precio' => '0'], true, ['X-Modal: 1']);
    contiene('El nombre es obligatorio', $admin->cuerpo);
    no_contiene('<html', $admin->cuerpo);
});
Prueba::caso('PI-MO-04', 'En modal, el doble envío responde JSON sin duplicar', function () use ($admin, $sufijo) {
    $admin->pedir('GET', 'index.php?r=parametrizacion/servicios&a=nuevo', null, true, ['X-Modal: 1']);
    $datos = $admin->tokens() + ['nombre' => 'ModalDoble ' . $sufijo, 'tipo' => 'Papelería', 'precio_unitario' => '400', 'estado' => '1'];
    $admin->pedir('POST', 'index.php?r=parametrizacion/servicios&a=nuevo', $datos, true, ['X-Modal: 1']);
    $admin->pedir('POST', 'index.php?r=parametrizacion/servicios&a=nuevo', $datos, true, ['X-Modal: 1']);
    $d = json_decode($admin->cuerpo, true);
    igual(false, $d['ok']);
    igual(1, (int) Db::val('SELECT COUNT(*) FROM servicios WHERE nombre = ?', ['ModalDoble ' . $sufijo]));
});
Prueba::caso('PI-MO-05', 'El encabezado de modal no salta la seguridad (sin token sigue rechazado)', function () use ($admin) {
    $admin->pedir('POST', 'index.php?r=parametrizacion/servicios&a=nuevo', ['nombre' => 'x', 'tipo' => 'Papelería'], true, ['X-Modal: 1']);
    igual(403, $admin->estado);
});
Prueba::caso('PI-MO-06', 'Permisos siguen aplicando en modal (auditor no puede crear)', function () use ($auditor) {
    $auditor->pedir('GET', 'index.php?r=parametrizacion/productos&a=nuevo', null, true, ['X-Modal: 1']);
    igual(403, $auditor->estado);
});

// ============================================================ negocio
Prueba::grupo('Parametrización: criterios de aceptación');
Prueba::caso('PI-NE-01', 'CA-01: crear servicio asigna código único y aparece en el listado', function () use ($admin, $sufijo) {
    $admin->get('index.php?r=parametrizacion/servicios&a=nuevo');
    $admin->post('index.php?r=parametrizacion/servicios&a=nuevo', $admin->tokens('a=nuevo') + ['nombre' => 'Plastificado ' . $sufijo, 'tipo' => 'Papelería', 'precio_unitario' => '2.500', 'estado' => '1', 'descripcion' => 'Prueba QA']);
    contiene('Servicio creado con el código', $admin->cuerpo);
    $id = (int) Db::val('SELECT id FROM servicios WHERE nombre = ?', ['Plastificado ' . $sufijo]);
    igual(2500, (int) Db::val('SELECT precio_unitario FROM servicios WHERE id = ?', [$id]));
    $admin->get('index.php?r=parametrizacion/servicios&nombre=' . rawurlencode($sufijo));
    contiene('Plastificado ' . $sufijo, $admin->cuerpo);
});
Prueba::caso('PI-NE-02', 'CA-03: editar servicio conserva el código y deja rastro antes/después', function () use ($admin, $sufijo) {
    $id = (int) Db::val('SELECT id FROM servicios WHERE nombre = ?', ['Plastificado ' . $sufijo]);
    $admin->get('index.php?r=parametrizacion/servicios&a=editar&id=' . $id);
    $admin->post('index.php?r=parametrizacion/servicios&a=editar&id=' . $id, $admin->tokens('a=editar') + ['nombre' => 'Plastificado ' . $sufijo, 'tipo' => 'Papelería', 'precio_unitario' => '3000', 'estado' => '1', 'descripcion' => 'Editado']);
    contiene('Servicio actualizado', $admin->cuerpo);
    igual(1, (int) Db::val('SELECT COUNT(*) FROM servicios WHERE nombre = ?', ['Plastificado ' . $sufijo]));
    $det = json_decode(Db::val("SELECT detalle FROM bitacora WHERE entidad = 'servicio' AND entidad_id = ? AND accion = 'editar' ORDER BY id DESC LIMIT 1", [(string) $id]), true);
    igual(['antes' => 2500, 'despues' => 3000], ['antes' => (int) $det['precio_unitario']['antes'], 'despues' => (int) $det['precio_unitario']['despues']]);
});
Prueba::caso('PI-NE-03', 'Servicio de Billetera guarda precio $0 (se calcula por tarifa)', function () use ($admin, $sufijo) {
    $admin->get('index.php?r=parametrizacion/servicios&a=nuevo');
    $admin->post('index.php?r=parametrizacion/servicios&a=nuevo', $admin->tokens('a=nuevo') + ['nombre' => 'Billetera ' . $sufijo, 'tipo' => 'Billetera', 'precio_unitario' => '99999', 'estado' => '1']);
    igual(0, (int) Db::val('SELECT precio_unitario FROM servicios WHERE nombre = ?', ['Billetera ' . $sufijo]));
});
Prueba::caso('PI-NE-04', 'Nombre duplicado de servicio se rechaza', function () use ($admin) {
    $admin->get('index.php?r=parametrizacion/servicios&a=nuevo');
    $admin->post('index.php?r=parametrizacion/servicios&a=nuevo', $admin->tokens('a=nuevo') + ['nombre' => 'Nequi', 'tipo' => 'Billetera', 'estado' => '1']);
    contiene('Ya existe un servicio con este nombre', $admin->cuerpo);
});
Prueba::caso('PI-NE-05', 'Producto: SKU consecutivo y se conserva al cambiar de categoría', function () use ($admin, $sufijo) {
    $catGor = (int) Db::val("SELECT id FROM categorias WHERE codigo = 'GOR'");
    $esperado = Db::tx(function () use ($catGor) { return Catalogo::siguienteSku($catGor); });
    $admin->get('index.php?r=parametrizacion/productos&a=nuevo');
    $admin->post('index.php?r=parametrizacion/productos&a=nuevo', $admin->tokens('a=nuevo') + ['nombre' => 'Gorra QA ' . $sufijo, 'categoria_id' => (string) $catGor, 'costo' => '15.000', 'precio' => '30.000', 'stock_inicial' => '8', 'stock_minimo' => '2', 'estado' => '1']);
    contiene('Producto creado con el código ' . $esperado, $admin->cuerpo);
    $p = Db::one('SELECT * FROM productos WHERE nombre = ?', ['Gorra QA ' . $sufijo]);
    igual(8, (int) $p['stock_actual']);
    $admin->get('index.php?r=parametrizacion/productos&a=editar&id=' . $p['id']);
    $admin->post('index.php?r=parametrizacion/productos&a=editar&id=' . $p['id'], $admin->tokens('a=editar') + ['nombre' => 'Gorra QA ' . $sufijo, 'categoria_id' => '1', 'costo' => '15000', 'precio' => '32000', 'stock_inicial' => '8', 'stock_minimo' => '2', 'estado' => '1']);
    igual($esperado, Db::val('SELECT sku FROM productos WHERE id = ?', [$p['id']]));
});
Prueba::caso('PI-NE-06', 'Producto con precio menor al costo: se guarda con advertencia', function () use ($admin, $sufijo) {
    $admin->get('index.php?r=parametrizacion/productos&a=nuevo');
    $admin->post('index.php?r=parametrizacion/productos&a=nuevo', $admin->tokens('a=nuevo') + ['nombre' => 'Mug QA ' . $sufijo, 'categoria_id' => '3', 'costo' => '10000', 'precio' => '8000', 'stock_inicial' => '0', 'stock_minimo' => '0', 'estado' => '1']);
    contiene('menor que el costo', $admin->cuerpo);
});
Prueba::caso('PI-NE-07', 'Categoría inactiva no se puede asignar a productos nuevos', function () use ($admin, $sufijo) {
    $cod = 'Q' . chr(65 + random_int(0, 25)) . chr(65 + random_int(0, 25)) . chr(65 + random_int(0, 25));
    Db::exec('INSERT INTO categorias (codigo, nombre, estado) VALUES (?, ?, 0)', [$cod, 'Inactiva ' . $sufijo]);
    $cat = (int) Db::val('SELECT id FROM categorias WHERE codigo = ?', [$cod]);
    $admin->get('index.php?r=parametrizacion/productos&a=nuevo');
    no_contiene('Inactiva ' . $sufijo, $admin->cuerpo);
    $admin->post('index.php?r=parametrizacion/productos&a=nuevo', $admin->tokens('a=nuevo') + ['nombre' => 'Huérfano ' . $sufijo, 'categoria_id' => (string) $cat, 'costo' => '1', 'precio' => '2', 'stock_inicial' => '0', 'stock_minimo' => '0', 'estado' => '1']);
    contiene('Seleccione una categoría activa', $admin->cuerpo);
});
Prueba::caso('PI-NE-08', 'CA-12: alerta de reposición cuando stock = mínimo', function () use ($admin, $sufijo) {
    $id = (int) Db::val('SELECT id FROM productos WHERE nombre = ?', ['Gorra QA ' . $sufijo]);
    Db::exec('UPDATE productos SET stock_actual = 2 WHERE id = ?', [$id]);
    $admin->get('index.php?r=parametrizacion/productos&reponer=1&nombre=' . rawurlencode('Gorra QA ' . $sufijo));
    // Desde el 05/12/2026 la columna Estado del catálogo muestra Activo/Inactivo; la alerta de
    // stock en el mínimo es la cifra resaltada en ámbar y el filtro «Solo por reponer».
    contiene('Gorra QA ' . $sufijo, $admin->cuerpo);
    contiene('"c":"t-ambar"', $admin->cuerpo);
    no_contiene('En mínimo', $admin->cuerpo);
    contiene('"v":"Activo"', $admin->cuerpo);
});

// ============================================================ reglas de negocio en la interfaz
Prueba::grupo('Reglas de negocio en pantalla (RN-GEN-01, RN-GEN-04, RN-INV-08)');
Prueba::caso('PI-RN-01', 'RN-GEN-01: código y campos calculados son de solo lectura', function () use ($admin) {
    $id = (int) Db::val('SELECT id FROM productos ORDER BY id LIMIT 1');
    $admin->get('index.php?r=parametrizacion/productos&a=editar&id=' . $id);
    afirmar(preg_match('/<label class="campo campo-ro"><span>Código<\/span>\s*<input type="text" value="[^"]+" readonly/', $admin->cuerpo) === 1, 'El código no es de solo lectura');
    no_contiene('name="stock_actual"', $admin->cuerpo, 'El stock actual no debe ser editable');
    no_contiene('name="sku"', $admin->cuerpo);
});
Prueba::caso('PI-RN-02', 'RN-GEN-01: el servidor ignora intentos de forzar código o stock actual', function () use ($admin, $sufijo) {
    $p = Db::one('SELECT * FROM productos ORDER BY id LIMIT 1');
    $admin->get('index.php?r=parametrizacion/productos&a=editar&id=' . $p['id']);
    $admin->post('index.php?r=parametrizacion/productos&a=editar&id=' . $p['id'], $admin->tokens('a=editar') + [
        'nombre' => $p['nombre'], 'categoria_id' => $p['categoria_id'], 'costo' => $p['costo'], 'precio' => $p['precio'],
        'stock_inicial' => $p['stock_inicial'], 'stock_minimo' => $p['stock_minimo'], 'estado' => $p['estado'],
        'sku' => 'HACK-999', 'stock_actual' => '99999', 'id' => '1']);
    $q = Db::one('SELECT sku, stock_actual FROM productos WHERE id = ?', [$p['id']]);
    igual($p['sku'], $q['sku']);
    igual((int) $p['stock_actual'], (int) $q['stock_actual']);
    $c = Db::one('SELECT * FROM categorias ORDER BY id LIMIT 1');
    $admin->get('index.php?r=parametrizacion/categorias&a=editar&id=' . $c['id']);
    $admin->post('index.php?r=parametrizacion/categorias&a=editar&id=' . $c['id'], $admin->tokens('a=editar') + [
        'codigo' => 'ZZZ', 'nombre' => $c['nombre'], 'descripcion' => $c['descripcion'], 'estado' => $c['estado']]);
    igual($c['codigo'], Db::val('SELECT codigo FROM categorias WHERE id = ?', [$c['id']]));
});
Prueba::caso('PI-RN-03', 'RN-GEN-04: crear, editar y activar/desactivar piden confirmación', function () use ($admin) {
    $pantallas = [
        'index.php?r=parametrizacion/servicios&a=nuevo', 'index.php?r=parametrizacion/productos&a=nuevo',
        'index.php?r=parametrizacion/categorias&a=nuevo', 'index.php?r=seguridad/usuarios&a=nuevo',
        'index.php?r=parametrizacion/productos&a=editar&id=' . Db::val('SELECT id FROM productos LIMIT 1'),
        'index.php?r=parametrizacion/servicios&a=ver&id=' . Db::val('SELECT id FROM servicios LIMIT 1'),
        'index.php?r=parametrizacion/productos&a=ver&id=' . Db::val('SELECT id FROM productos LIMIT 1'),
        'index.php?r=parametrizacion/categorias&a=ver&id=' . Db::val('SELECT id FROM categorias LIMIT 1'),
        'index.php?r=seguridad/roles&rol=2',
    ];
    foreach ($pantallas as $u) {
        $admin->get($u);
        preg_match_all('/<form method="post"[^>]*>/', $admin->cuerpo, $m);
        foreach ($m[0] as $f) {
            if (strpos($f, 'r=salir') !== false) { continue; }
            contiene('data-confirmar=', $f, "Formulario sin confirmación en $u");
        }
    }
});
Prueba::caso('PI-RN-04', 'RN-INV-08: el panel muestra el valor del inventario a costo de adquisición', function () use ($admin) {
    $valor = (int) Db::val('SELECT COALESCE(SUM(CASE WHEN estado = 1 THEN stock_actual * costo ELSE 0 END), 0) FROM productos');
    $admin->get('index.php?r=inicio');
    contiene(money($valor), $admin->cuerpo);
});
Prueba::caso('PI-RN-05', 'RN-INV-04 / CA-12: el panel alerta productos en o bajo el mínimo', function () use ($admin) {
    $n = (int) Db::val('SELECT COUNT(*) FROM productos WHERE estado = 1 AND stock_actual <= stock_minimo');
    $admin->get('index.php?r=inicio');
    contiene('<span class="insignia-reponer">' . numero($n) . ' por reponer</span>', $admin->cuerpo);
});
Prueba::caso('PI-RN-06', 'RN-INV-07: existencias por categoría y por producto', function () use ($admin) {
    $c = Db::one("SELECT id FROM categorias WHERE codigo = 'LLA'");
    $admin->get('index.php?r=parametrizacion/categorias&a=productos&id=' . $c['id'] . '&bloque=0');
    $d = json_decode($admin->cuerpo, true);
    igual((int) Db::val('SELECT COUNT(*) FROM productos WHERE categoria_id = ?', [$c['id']]), $d['total']);
    $p = Db::one('SELECT id, stock_actual FROM productos WHERE categoria_id = ? LIMIT 1', [$c['id']]);
    $admin->get('index.php?r=parametrizacion/productos&a=ver&id=' . $p['id']);
    contiene('<span>Stock actual</span><strong>' . numero($p['stock_actual']) . '</strong>', $admin->cuerpo);
});

// ============================================================ usuarios
Prueba::grupo('Administración de usuarios');
$nuevoUsr = 'qa_temp' . $sufijo;
Prueba::caso('PI-US-01', 'Crear usuario muestra la clave temporal una sola vez', function () use ($admin, $nuevoUsr) {
    $admin->get('index.php?r=seguridad/usuarios&a=nuevo');
    $admin->post('index.php?r=seguridad/usuarios&a=nuevo', $admin->tokens('a=nuevo') + ['usuario' => $nuevoUsr, 'nombre' => 'QA Temporal', 'correo' => '', 'rol_id' => '2', 'estado' => '1']);
    contiene('Contraseña temporal', $admin->cuerpo);
    preg_match('/data-copiar-origen>([^<]+)</', $admin->cuerpo, $m);
    afirmar(!empty($m[1]), 'No se mostró la clave');
    $GLOBALS['claveTemporal'] = html_entity_decode($m[1], ENT_QUOTES);
    $admin->get($admin->url('index.php?r=seguridad/usuarios&a=ver&id=' . Db::val('SELECT id FROM usuarios WHERE usuario = ?', [$nuevoUsr])));
    no_contiene('data-copiar-origen', $admin->cuerpo, 'La clave se mostró por segunda vez');
});
Prueba::caso('PI-US-02', 'Con clave temporal el sistema obliga a cambiarla antes de usarlo', function () use ($nuevo, $nuevoUsr) {
    $c = $nuevo()->ingresar($nuevoUsr, $GLOBALS['claveTemporal']);
    contiene('Defina su contraseña', $c->cuerpo);
    $c->get('index.php?r=parametrizacion/productos', false);
    igual(303, $c->estado);
    contiene('r=clave', $c->ubicacion);
    $c->get('index.php?r=clave');
    $c->post('index.php?r=clave', $c->tokens('r=clave') + ['actual' => $GLOBALS['claveTemporal'], 'nueva' => 'corta', 'confirma' => 'corta']);
    contiene('al menos 10 caracteres', $c->cuerpo);
    $c->post('index.php?r=clave', $c->tokens('r=clave') + ['actual' => $GLOBALS['claveTemporal'], 'nueva' => 'Ventanilla7Dorada', 'confirma' => 'Ventanilla7Dorada']);
    contiene('Contraseña actualizada', $c->cuerpo);
    igual(200, $c->get('index.php?r=parametrizacion/productos')->estado);
});
Prueba::caso('PI-US-03', 'El administrador no puede desactivarse a sí mismo', function () use ($admin) {
    $id = (int) Db::val("SELECT id FROM usuarios WHERE usuario = 'qa_admin'");
    $admin->get('index.php?r=seguridad/usuarios&a=ver&id=' . $id);
    no_contiene('a=estado', $admin->cuerpo);
    $admin->get('index.php?r=seguridad/usuarios&a=editar&id=' . $id);
    $admin->post('index.php?r=seguridad/usuarios&a=editar&id=' . $id, $admin->tokens('a=editar') + ['nombre' => 'QA Administradora', 'rol_id' => '1', 'estado' => '0']);
    contiene('No puede desactivar su propio usuario', $admin->cuerpo);
    igual(1, (int) Db::val('SELECT estado FROM usuarios WHERE id = ?', [$id]));
});
Prueba::caso('PI-US-04', 'Desactivar un usuario cierra su sesión activa', function () use ($admin, $nuevo, $nuevoUsr) {
    $c = $nuevo()->ingresar($nuevoUsr, 'Ventanilla7Dorada');
    igual(200, $c->get('index.php?r=inicio')->estado);
    $id = (int) Db::val('SELECT id FROM usuarios WHERE usuario = ?', [$nuevoUsr]);
    $admin->get('index.php?r=seguridad/usuarios&a=ver&id=' . $id);
    $admin->post('index.php?r=seguridad/usuarios&a=estado', $admin->tokens('a=estado') + ['id' => (string) $id]);
    contiene('Usuario desactivado', $admin->cuerpo);
    igual(303, $c->get('index.php?r=inicio', false)->estado);
});
Prueba::caso('PI-US-05', 'Cambiar permisos de un rol aplica de inmediato', function () use ($admin, $cajero) {
    $admin->get('index.php?r=seguridad/roles&rol=2');
    $datos = $admin->tokens('r=seguridad%2Froles') + ['rol_id' => '2'];
    foreach (Db::all('SELECT modulo_codigo, ver, crear, editar FROM rol_permisos WHERE rol_id = 2') as $p) {
        foreach (['ver', 'crear', 'editar'] as $a) {
            if ((int) $p[$a]) { $datos['p[' . $p['modulo_codigo'] . '][' . $a . ']'] = '1'; }
        }
    }
    $datos['p[parametrizacion][crear]'] = '1';
    $admin->post('index.php?r=seguridad/roles', $datos);
    contiene('Permisos del rol', $admin->cuerpo);
    igual(200, $cajero->get('index.php?r=parametrizacion/productos&a=nuevo')->estado);
    // Revertir
    unset($datos['p[parametrizacion][crear]']);
    $admin->get('index.php?r=seguridad/roles&rol=2');
    $admin->post('index.php?r=seguridad/roles', array_merge($datos, $admin->tokens('r=seguridad%2Froles')));
    igual(403, $cajero->get('index.php?r=parametrizacion/productos&a=nuevo')->estado);
});
Prueba::caso('PI-US-06', 'El rol Administrador no se puede modificar', function () use ($admin) {
    $admin->get('index.php?r=seguridad/roles&rol=1');
    no_contiene('Guardar permisos', $admin->cuerpo);
});

// ============================================================ Sprint 2
require __DIR__ . '/integracion_sprint2.inc.php';

// ============================================================ Sprint 3
require __DIR__ . '/integracion_sprint3.inc.php';

// ============================================================ ajustes del 25/11/2026
require __DIR__ . '/integracion_ajustes.inc.php';

// ============================================================ ciclo de pruebas 1 del Sprint 2 (14/12/2026)
require __DIR__ . '/integracion_ciclo1_sprint2.inc.php';

// ============================================================ ciclo de pruebas 2 del Sprint 2 (17/12/2026)
require __DIR__ . '/integracion_ciclo2_sprint2.inc.php';

// ============================================================ ciclo de pruebas 3 del Sprint 2 (22/12/2026)
require __DIR__ . '/integracion_ciclo3_sprint2.inc.php';

// ============================================================ consola
Prueba::grupo('Consola del propietario');
$consola = $nuevo();
Prueba::caso('PI-CO-01', 'Ingreso a la consola con su propia cuenta', function () use ($consola, $Q) {
    $consola->ingresar('qa_dueno', $Q['qa_dueno'], true);
    contiene('Módulos del sistema', $consola->cuerpo);
    afirmar($consola->cookie('MPCYG_CONSOLA') !== null);
});
Prueba::caso('PI-CO-02', 'Apagar un módulo lo bloquea para todos (incluido el administrador)', function () use ($consola, $admin, $cajero) {
    $consola->post('consola/index.php?a=alternar', $consola->tokens('a=alternar') + ['modulo' => 'parametrizacion']);
    contiene('apagado', $consola->cuerpo);
    $admin->get('index.php?r=inicio');
    no_contiene('r=parametrizacion', $admin->cuerpo, 'El menú aún muestra el módulo');
    igual(423, $admin->get('index.php?r=parametrizacion/productos')->estado);
    igual(423, $cajero->get('index.php?r=parametrizacion/servicios')->estado);
    igual(1, (int) Db::val("SELECT COUNT(*) FROM bitacora WHERE ambito = 'consola' AND accion = 'modulo_apagado' AND creado_en >= NOW() - INTERVAL 1 MINUTE") > 0 ? 1 : 0);
});
Prueba::caso('PI-CO-03', 'Encenderlo lo devuelve a los usuarios', function () use ($consola, $admin) {
    $consola->post('consola/index.php?a=alternar', $consola->tokens('a=alternar') + ['modulo' => 'parametrizacion']);
    contiene('encendido', $consola->cuerpo);
    igual(200, $admin->get('index.php?r=parametrizacion/productos')->estado);
});
Prueba::caso('PI-CO-04', 'El módulo esencial «Inicio» no se puede apagar', function () use ($consola) {
    $consola->post('consola/index.php?a=alternar', $consola->tokens('a=alternar') + ['modulo' => 'inicio']);
    contiene('esencial', $consola->cuerpo);
    igual(1, (int) Db::val("SELECT habilitado FROM modulos WHERE codigo = 'inicio'"));
});
Prueba::caso('PI-CO-05', 'La consola rechaza cambios sin token CSRF', function () use ($consola) {
    $consola->post('consola/index.php?a=alternar', ['modulo' => 'seguridad']);
    igual(403, $consola->estado);
    igual(1, (int) Db::val("SELECT habilitado FROM modulos WHERE codigo = 'seguridad'"));
});
Prueba::caso('PI-CO-06', 'Consola: bloqueo tras 3 intentos fallidos', function () use ($nuevo, $Q) {
    // Se prueba con una cuenta de consola desechable para no bloquear qa_dueno
    $u = 'qa_cbloq';
    Db::exec('DELETE FROM consola_usuarios WHERE usuario = ?', [$u]);
    $clave = Auth::claveTemporal(18);
    Db::exec('INSERT INTO consola_usuarios (usuario, nombre, password_hash, debe_cambiar_clave) VALUES (?, ?, ?, 0)', [$u, 'QA Bloqueo consola', Auth::hash($clave)]);
    for ($i = 0; $i < 3; $i++) {
        $nuevo()->ingresar($u, 'Errada' . $i . '#Clave', true);
    }
    $c = $nuevo()->ingresar($u, $clave, true);
    contiene('bloqueada', $c->cuerpo);
    Db::exec('UPDATE consola_usuarios SET estado = 0 WHERE usuario = ?', [$u]);
});
Prueba::caso('PI-CO-07', 'La sesión de consola no da acceso a la operación', function () use ($consola) {
    $consola->get('index.php?r=inicio', false);
    igual(303, $consola->estado);
    contiene('r=login', $consola->ubicacion);
});

$ok = Prueba::correr('PRUEBAS DE INTEGRACIÓN Y SEGURIDAD (HTTP) · MULTIPAGOS C&G · SPRINTS 1, 2 Y 3');
Db::exec('UPDATE modulos SET habilitado = 1');
exit($ok ? 0 : 1);
