<?php
/**
 * Pruebas unitarias — Sprint 1 (seguridad, parametrización, utilidades) y
 * Sprint 2 (tarifa, inventario, venta integrada, duplicados: unitarias_sprint2.inc.php).
 * Usa una base de datos aparte: multipagos_cyg_test (se recrea en cada corrida).
 *
 *   php tests/unitarias.php
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
ob_start();
$_SERVER['REMOTE_ADDR'] = '10.0.0.' . random_int(2, 250);
$_SERVER['HTTP_USER_AGENT'] = 'PruebasUnitarias/1.0';
$_SERVER['SCRIPT_NAME'] = '/multipagos/index.php';

require dirname(__DIR__) . '/app/bootstrap.php';
require __DIR__ . '/lib/Prueba.php';

const BD_PRUEBA = 'multipagos_cyg_test';
$php = escapeshellarg(PHP_BINARY);
exec($php . ' ' . escapeshellarg(APP_ROOT . '/instalar.php') . ' --db=' . BD_PRUEBA . ' --reiniciar --si --silencioso', $out, $rc);
if ($rc !== 0) {
    ob_end_flush();
    fwrite(STDERR, "No se pudo preparar la base de pruebas:\n" . implode("\n", $out) . "\n");
    exit(1);
}
@unlink(APP_ROOT . '/storage/credenciales_iniciales_' . BD_PRUEBA . '.txt');
$GLOBALS['APP_CONFIG']['db']['nombre'] = BD_PRUEBA;
Db::set(null);
// La base de pruebas se instala sin prefijo: este proceso trabaja como DEV aunque el sistema tenga otro ambiente activo
Ambientes::fijarParaProceso('dev');

Session::start('app');

/** Crea un usuario de prueba y devuelve [id, clave]. */
function crear_usuario($usuario, $rol, $estado = 1)
{
    $clave = 'Prueba' . random_int(1000, 9999) . 'Xy';
    $id = Db::insert('INSERT INTO usuarios (usuario, nombre, password_hash, rol_id, estado, debe_cambiar_clave) VALUES (?, ?, ?, ?, ?, 0)',
        [$usuario, 'Usuario ' . $usuario, Auth::hash($clave), $rol, $estado]);
    return [$id, $clave];
}
function como($id)
{
    $_SESSION['uid'] = $id;
    $_SESSION['_clave'] = hash_hmac('sha256', (string) Db::val('SELECT password_hash FROM usuarios WHERE id = ?', [$id]), 'mpcyg-sesion');
    Auth::limpiarCache();
    Acl::reset();
}

// ============================================================ utilidades
Prueba::grupo('Utilidades y formato COP (RN-GEN-06)');
Prueba::caso('PU-UT-01', 'money() usa separador de miles y sin decimales', function () {
    igual('$1.234.567', money(1234567));
    igual('$0', money(0));
    igual('-$5.000', money(-5000));
});
Prueba::caso('PU-UT-02', 'parse_money() acepta formatos válidos', function () {
    igual(1000000, parse_money('$1.000.000'));
    igual(26001000, parse_money('26.001.000'));
    igual(500, parse_money('500'));
    igual(0, parse_money(''));
});
Prueba::caso('PU-UT-03', 'parse_money() rechaza texto, negativos y decimales', function () {
    foreach (['abc', '-500', '12,5', '1e5', '10.000,50', '$ 5 OR 1=1', '99999999999'] as $v) {
        igual(null, parse_money($v), "Valor «{$v}»");
    }
});
Prueba::caso('PU-UT-04', 'parse_entero() solo enteros no negativos', function () {
    igual(25, parse_entero('25'));
    igual(null, parse_entero('-1'));
    igual(null, parse_entero('2.5'));
    igual(null, parse_entero('10a'));
});
Prueba::caso('PU-UT-05', 'e() escapa HTML (anti-XSS)', function () {
    igual('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', e('<script>alert("x")</script>'));
    igual('&#039;onmouseover=&#039;', e("'onmouseover='"));
});
Prueba::caso('PU-UT-06', 'limpiar_texto() elimina caracteres de control y UTF-8 inválido', function () {
    igual('hola', limpiar_texto("  ho\x00la\x07 "));
    igual('', limpiar_texto("\xC3\x28"));
});
Prueba::caso('PU-UT-07', 'estado_stock() clasifica reponer / en mínimo / disponible (RN-INV-04)', function () {
    igual(['rojo', 'Reponer'], estado_stock(4, 5));
    igual(['ambar', 'En mínimo'], estado_stock(6, 6));
    igual(['verde', 'Disponible'], estado_stock(20, 5));
    afirmar(Catalogo::requiereReposicion(5, 5) && !Catalogo::requiereReposicion(6, 5));
});

// ============================================================ validación
Prueba::grupo('Validaciones de formulario (10.1)');
Prueba::caso('PU-VA-01', 'Campo obligatorio y longitud máxima', function () {
    $v = new Validator(['nombre' => '', 'desc' => str_repeat('a', 501)]);
    $v->requerido('nombre', 'El nombre')->max('desc', 500, 'La descripción');
    afirmar(!$v->ok());
    igual(['nombre', 'desc'], array_keys($v->errores()));
});
Prueba::caso('PU-VA-02', 'Longitud cuenta caracteres con tilde como uno solo', function () {
    $v = new Validator(['n' => str_repeat('ñ', 100)]);
    $v->max('n', 100, 'N');
    afirmar($v->ok());
});
Prueba::caso('PU-VA-03', 'Lista cerrada de opciones', function () {
    $v = new Validator(['tipo' => 'Billetera; DROP TABLE']);
    $v->en('tipo', ['Billetera', 'Papelería'], 'tipo');
    afirmar(!$v->ok());
});

// ============================================================ contraseñas
Prueba::grupo('Política de contraseñas');
Prueba::caso('PU-PW-01', 'Rechaza contraseñas débiles', function () {
    foreach (['corta1A', 'sinmayusculas123', 'SINMINUSCULAS123', 'SinNumerosAqui', 'Password12345', 'Multipagos2026'] as $c) {
        afirmar(Auth::validarClave($c, 'maria') !== [], "Debió rechazar «{$c}»");
    }
});
Prueba::caso('PU-PW-02', 'Rechaza contraseña que contiene el usuario', function () {
    afirmar(Auth::validarClave('Maria.lopez2026', 'maria.lopez') !== []);
});
Prueba::caso('PU-PW-03', 'Acepta contraseña fuerte', function () {
    igual([], Auth::validarClave('Ventanilla7Dorada', 'maria'));
});
Prueba::caso('PU-PW-04', 'Consola exige 14+ caracteres y símbolo', function () {
    afirmar(Auth::validarClave('Ventanilla7Dorada', 'dueno', 'consola') !== []);
    igual([], Auth::validarClave('Ventanilla#7Dorada', 'dueno', 'consola'));
});
Prueba::caso('PU-PW-05', 'Las claves temporales cumplen la política (200 muestras) y no se repiten', function () {
    $vistas = [];
    for ($i = 0; $i < 200; $i++) {
        $c = Auth::claveTemporal(18);
        igual([], Auth::validarClave($c, 'usuario.prueba', 'consola'), "Clave {$c}");
        $vistas[$c] = true;
    }
    igual(200, count($vistas));
});
Prueba::caso('PU-PW-06', 'Hash con Argon2id/bcrypt y sal única', function () {
    $a = Auth::hash('Ventanilla7Dorada');
    $b = Auth::hash('Ventanilla7Dorada');
    afirmar($a !== $b, 'Dos hashes iguales: falta sal');
    afirmar(password_verify('Ventanilla7Dorada', $a));
    afirmar(strpos($a, '$argon2id$') === 0 || strpos($a, '$2y$') === 0);
});

// ============================================================ autenticación
Prueba::grupo('Autenticación y bloqueos');
list($idAdmin, $claveAdmin) = crear_usuario('t.admin', 1);
list($idCajero, $claveCajero) = crear_usuario('t.cajero', 2);
list($idAuditor, $claveAuditor) = crear_usuario('t.auditor', 3);
list($idInactivo, $claveInactivo) = crear_usuario('t.inactivo', 2, 0);
list($idBloq, $claveBloq) = crear_usuario('t.bloqueo', 2);

Prueba::caso('PU-AU-01', 'Ingreso correcto crea sesión y registra en bitácora', function () use ($idAdmin, $claveAdmin) {
    $r = Auth::intentar('app', 'T.Admin ', $claveAdmin); // mayúsculas y espacios se normalizan
    afirmar($r['ok'], $r['error']);
    igual($idAdmin, (int) $_SESSION['uid']);
    igual('login', Db::val("SELECT accion FROM bitacora WHERE usuario_id = ? ORDER BY id DESC LIMIT 1", [$idAdmin]));
});
Prueba::caso('PU-AU-02', 'Ingreso con clave errada falla con mensaje genérico', function () {
    $_SESSION = [];
    $r = Auth::intentar('app', 't.admin', 'ClaveIncorrecta1');
    afirmar(!$r['ok']);
    igual('Usuario o contraseña incorrectos.', $r['error']);
    afirmar(empty($_SESSION['uid']));
});
Prueba::caso('PU-AU-03', 'Usuario inexistente da el mismo mensaje (no revela cuentas)', function () {
    $r = Auth::intentar('app', 'no.existe', 'Cualquiera123');
    igual('Usuario o contraseña incorrectos.', $r['error']);
});
Prueba::caso('PU-AU-04', 'Usuario inactivo no puede ingresar', function () use ($claveInactivo) {
    $r = Auth::intentar('app', 't.inactivo', $claveInactivo);
    afirmar(!$r['ok']);
    contiene('inactivo', $r['error']);
});
Prueba::caso('PU-AU-05', '5 fallos seguidos bloquean la cuenta aunque luego se use la clave correcta', function () use ($claveBloq, $idBloq) {
    for ($i = 0; $i < 5; $i++) {
        Auth::intentar('app', 't.bloqueo', 'Errada' . $i . 'Abc');
    }
    afirmar(Db::val('SELECT bloqueado_hasta FROM usuarios WHERE id = ?', [$idBloq]) !== null, 'No quedó bloqueada');
    $r = Auth::intentar('app', 't.bloqueo', $claveBloq);
    afirmar(!$r['ok']);
    contiene('bloqueada', $r['error']);
    igual('cuenta_bloqueada', Db::val("SELECT accion FROM bitacora WHERE accion = 'cuenta_bloqueada' AND entidad_id = ? LIMIT 1", [(string) $idBloq]));
});
Prueba::caso('PU-AU-06', 'Límite por IP: 20 fallos en 15 min bloquean la IP', function () use ($claveCajero) {
    $ipOriginal = $_SERVER['REMOTE_ADDR'];
    $_SERVER['REMOTE_ADDR'] = '10.9.9.9';
    for ($i = 0; $i < 20; $i++) {
        Db::exec("INSERT INTO login_intentos (ambito, usuario, ip, exito) VALUES ('app', 'x', '10.9.9.9', 0)");
    }
    $r = Auth::intentar('app', 't.cajero', $claveCajero);
    $_SERVER['REMOTE_ADDR'] = $ipOriginal;
    afirmar(!$r['ok']);
    contiene('Demasiados intentos', $r['error']);
});
Prueba::caso('PU-AU-07', 'El ingreso exitoso reinicia el contador de fallos', function () use ($claveCajero, $idCajero) {
    Auth::intentar('app', 't.cajero', 'Errada1Abc');
    igual(1, (int) Db::val('SELECT intentos_fallidos FROM usuarios WHERE id = ?', [$idCajero]));
    afirmar(Auth::intentar('app', 't.cajero', $claveCajero)['ok']);
    igual(0, (int) Db::val('SELECT intentos_fallidos FROM usuarios WHERE id = ?', [$idCajero]));
});
Prueba::caso('PU-AU-08', 'Un usuario desactivado pierde la sesión en la siguiente solicitud', function () use ($idCajero) {
    como($idCajero);
    afirmar(Auth::user() !== null);
    Db::exec('UPDATE usuarios SET estado = 0 WHERE id = ?', [$idCajero]);
    Auth::limpiarCache();
    igual(null, Auth::user());
    Db::exec('UPDATE usuarios SET estado = 1 WHERE id = ?', [$idCajero]);
});
Prueba::caso('PU-AU-09', 'Usuarios de consola y de operación están separados', function () use ($claveAdmin) {
    $r = Auth::intentar('consola', 't.admin', $claveAdmin);
    afirmar(!$r['ok'], 'Un usuario de la operación no debe entrar a la consola');
});
Prueba::caso('PU-AU-10', 'Cambio de contraseña: verifica la actual y quita la marca de temporal', function () use ($idAuditor, $claveAuditor) {
    Db::exec('UPDATE usuarios SET debe_cambiar_clave = 1 WHERE id = ?', [$idAuditor]);
    afirmar(!Auth::verificarClaveActual('app', $idAuditor, 'otra'));
    afirmar(Auth::verificarClaveActual('app', $idAuditor, $claveAuditor));
    Auth::cambiarClave('app', $idAuditor, 'NuevaClave2026Ok');
    afirmar(Auth::verificarClaveActual('app', $idAuditor, 'NuevaClave2026Ok'));
    igual(0, (int) Db::val('SELECT debe_cambiar_clave FROM usuarios WHERE id = ?', [$idAuditor]));
});

Prueba::caso('PU-AU-11', 'Si la contraseña se restablece en otra parte, la sesión abierta se cierra', function () use ($idCajero) {
    como($idCajero);
    afirmar(Auth::user() !== null);
    Db::exec('UPDATE usuarios SET password_hash = ? WHERE id = ?', [Auth::hash('OtraClave2026Nueva'), $idCajero]);
    Auth::limpiarCache();
    igual(null, Auth::user(), 'La sesión siguió activa tras el restablecimiento');
});

// ============================================================ sesión
Prueba::grupo('Sesión: expiración y protección (13.1 Seguridad)');
/** Reabre la sesión después de manipular sus marcas de tiempo, como lo haría la siguiente solicitud. */
function siguiente_solicitud(array $cambios)
{
    foreach ($cambios as $k => $v) {
        $_SESSION[$k] = $v;
    }
    session_write_close();
    Auth::limpiarCache();
    Session::start('app');
}
Prueba::caso('PU-SE-01', 'La sesión se cierra tras 30 minutos de inactividad', function () use ($idAdmin) {
    como($idAdmin);
    siguiente_solicitud(['_actividad' => time() - 31 * 60]);
    afirmar(empty($_SESSION['uid']), 'La sesión siguió activa');
    igual('inactividad', isset($_SESSION['_motivo_cierre']) ? $_SESSION['_motivo_cierre'] : null);
});
Prueba::caso('PU-SE-02', 'Con actividad reciente la sesión se mantiene', function () use ($idAdmin) {
    como($idAdmin);
    siguiente_solicitud(['_actividad' => time() - 29 * 60]);
    igual($idAdmin, (int) $_SESSION['uid']);
});
Prueba::caso('PU-SE-03', 'La sesión se cierra al superar la duración máxima (10 h)', function () use ($idAdmin) {
    como($idAdmin);
    siguiente_solicitud(['_creada' => time() - 11 * 3600, '_actividad' => time()]);
    afirmar(empty($_SESSION['uid']));
    igual('expirada', $_SESSION['_motivo_cierre']);
});
Prueba::caso('PU-SE-04', 'Una cookie robada usada desde otro navegador no sirve', function () use ($idAdmin) {
    como($idAdmin);
    $ua = $_SERVER['HTTP_USER_AGENT'];
    $_SERVER['HTTP_USER_AGENT'] = 'NavegadorDelAtacante/9.9';
    siguiente_solicitud([]);
    $_SERVER['HTTP_USER_AGENT'] = $ua;
    afirmar(empty($_SESSION['uid']));
    igual('huella', $_SESSION['_motivo_cierre']);
    Session::fresh();
});
Prueba::caso('PU-SE-05', 'La consola tiene tiempos más estrictos (15 min / 2 h)', function () {
    igual(15, config('seguridad.consola.inactividad_min'));
    igual(2, config('seguridad.consola.sesion_max_horas'));
    igual(3, config('seguridad.consola.max_fallos_cuenta'));
});

// ============================================================ reglas transversales
Prueba::grupo('Reglas de negocio transversales del Sprint 1');
Prueba::caso('PU-RN-01', 'RN-INV-08: valor del inventario = existencias × costo (solo activos)', function () {
    $cat = (int) Db::val("SELECT id FROM categorias WHERE codigo = 'MUG'");
    Db::exec("INSERT INTO productos (sku, nombre, categoria_id, costo, precio, stock_inicial, stock_actual, estado) VALUES
        ('TST-001', 'Valor A', ?, 3000, 6000, 10, 10, 1), ('TST-002', 'Valor B', ?, 2500, 5000, 4, 4, 1), ('TST-003', 'Valor C', ?, 9999, 1, 7, 7, 0)", [$cat, $cat, $cat]);
    igual(40000, (int) Db::val("SELECT SUM(CASE WHEN estado = 1 THEN stock_actual * costo ELSE 0 END) FROM productos WHERE sku LIKE 'TST-%'"));
    Db::exec("DELETE FROM productos WHERE sku LIKE 'TST-%'");
});
Prueba::caso('PU-RN-02', 'RN-GEN-05: el código numérico admite hasta 10 dígitos y no se repite', function () {
    $tipo = Db::one("SELECT COLUMN_TYPE t, EXTRA e FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'servicios' AND COLUMN_NAME = 'id'");
    contiene('int', $tipo['t']);
    contiene('unsigned', $tipo['t']);
    contiene('auto_increment', $tipo['e']);
    afirmar((int) Db::val("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'productos' AND INDEX_NAME = 'uq_prod_sku' AND NON_UNIQUE = 0") === 1);
});
Prueba::caso('PU-RN-03', 'RN-GEN-06: los importes se guardan como enteros (sin decimales)', function () {
    foreach ([['productos', 'costo'], ['productos', 'precio'], ['servicios', 'precio_unitario']] as $c) {
        $t = Db::val('SELECT DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', $c);
        igual('int', $t, $c[0] . '.' . $c[1]);
    }
});
Prueba::caso('PU-RN-04', 'RN-GEN-07: cada operación guarda fecha/hora del servidor (zona Bogotá)', function () {
    igual('America/Bogota', date_default_timezone_get());
    Audit::log('editar', 'parametrizacion', 'prueba', 1, 'hora');
    $f = Db::val('SELECT creado_en FROM bitacora ORDER BY id DESC LIMIT 1');
    afirmar(abs(strtotime($f) - time()) < 5, 'La hora guardada difiere de la del servidor: ' . $f);
});

// ============================================================ CSRF
Prueba::grupo('Protección CSRF y doble envío');
Prueba::caso('PU-CS-01', 'Solicitud sin token se rechaza', function () {
    $_POST = [];
    igual('csrf', Csrf::verificar());
});
Prueba::caso('PU-CS-02', 'Token válido + nonce se acepta una sola vez', function () {
    $_POST = ['_csrf' => Csrf::token(), '_nonce' => Csrf::nonce()];
    igual('ok', Csrf::verificar());
    igual('duplicado', Csrf::verificar(), 'Segundo envío del mismo formulario');
});
Prueba::caso('PU-CS-03', 'Token alterado se rechaza', function () {
    $_POST = ['_csrf' => str_repeat('a', 64), '_nonce' => Csrf::nonce()];
    igual('csrf', Csrf::verificar());
});
Prueba::caso('PU-CS-04', 'Origen de otro sitio se rechaza aunque el token sea válido', function () {
    $_SERVER['HTTP_HOST'] = 'localhost';
    $_SERVER['HTTP_ORIGIN'] = 'https://sitio-malicioso.example';
    $_POST = ['_csrf' => Csrf::token(), '_nonce' => Csrf::nonce()];
    igual('csrf', Csrf::verificar());
    $_SERVER['HTTP_ORIGIN'] = 'http://localhost';
    $_POST = ['_csrf' => Csrf::token(), '_nonce' => Csrf::nonce()];
    igual('ok', Csrf::verificar());
    unset($_SERVER['HTTP_ORIGIN']);
});
Prueba::caso('PU-CS-05', 'La lista de nonces no crece sin límite', function () {
    for ($i = 0; $i < 500; $i++) {
        Csrf::nonce();
    }
    afirmar(count($_SESSION['_nonces']) <= Csrf::MAX_NONCES);
});

// ============================================================ permisos y módulos
Prueba::grupo('Roles, permisos y módulos (matriz 2.2)');
Prueba::caso('PU-PE-01', 'Administrador puede todo en módulos disponibles', function () use ($idAdmin) {
    como($idAdmin);
    afirmar(Acl::puede('parametrizacion', 'crear') && Acl::puede('seguridad', 'editar'));
});
Prueba::caso('PU-PE-02', 'Cajero consulta catálogos pero no los edita ni administra seguridad', function () use ($idCajero) {
    como($idCajero);
    afirmar(Acl::puede('parametrizacion', 'ver'));
    afirmar(!Acl::puede('parametrizacion', 'crear') && !Acl::puede('parametrizacion', 'editar'));
    afirmar(!Acl::puede('seguridad', 'ver'));
});
Prueba::caso('PU-PE-03', 'Auditoría solo consulta (incluida la bitácora)', function () use ($idAuditor) {
    como($idAuditor);
    afirmar(Acl::puede('seguridad', 'ver') && Acl::puede('parametrizacion', 'ver'));
    afirmar(!Acl::puede('seguridad', 'editar') && !Acl::puede('parametrizacion', 'crear'));
});
Prueba::caso('PU-PE-04', 'Módulo apagado bloquea incluso al administrador', function () use ($idAdmin) {
    Db::exec("UPDATE modulos SET habilitado = 0 WHERE codigo = 'parametrizacion'");
    como($idAdmin);
    afirmar(!Acl::puede('parametrizacion', 'ver'));
    Db::exec("UPDATE modulos SET habilitado = 1 WHERE codigo = 'parametrizacion'");
    Acl::reset();
    afirmar(Acl::puede('parametrizacion', 'ver'));
});
Prueba::caso('PU-PE-05', 'Módulos no construidos no están disponibles aunque estén encendidos', function () use ($idAdmin) {
    // Desde el Sprint 3 todos los módulos están construidos: se simula uno pendiente
    Db::exec("UPDATE modulos SET construido = 0, habilitado = 1 WHERE codigo = 'arqueo'");
    como($idAdmin);
    $ok = !Acl::disponible('arqueo') && !Acl::puede('arqueo', 'ver');
    Db::exec("UPDATE modulos SET construido = 1 WHERE codigo = 'arqueo'");
    Acl::reset();
    afirmar($ok);
});
Prueba::caso('PU-PE-06', 'Acción desconocida se niega', function () use ($idCajero) {
    como($idCajero);
    afirmar(!Acl::puede('parametrizacion', 'borrar'));
});

// ============================================================ bitácora
Prueba::grupo('Bitácora de auditoría (RN-GEN-07)');
Prueba::caso('PU-BI-01', 'Registra usuario, IP, acción y diferencias', function () use ($idAdmin) {
    como($idAdmin);
    Audit::log('editar', 'parametrizacion', 'producto', 99, 'prueba', Audit::diff(['precio' => 5000], ['precio' => 6000], ['precio']));
    $b = Db::one('SELECT * FROM bitacora ORDER BY id DESC LIMIT 1');
    igual($idAdmin, (int) $b['usuario_id']);
    igual($_SERVER['REMOTE_ADDR'], $b['ip']);
    igual(['precio' => ['antes' => 5000, 'despues' => 6000]], json_decode($b['detalle'], true));
});
Prueba::caso('PU-BI-02', 'La base de datos impide modificar registros de bitácora', function () {
    $ex = lanza(function () { Db::exec("UPDATE bitacora SET descripcion = 'alterado' ORDER BY id DESC LIMIT 1"); });
    contiene('no se puede modificar', $ex->getMessage());
});
Prueba::caso('PU-BI-03', 'La base de datos impide borrar registros de bitácora', function () {
    $ex = lanza(function () { Db::exec('DELETE FROM bitacora ORDER BY id DESC LIMIT 1'); });
    contiene('no se puede eliminar', $ex->getMessage());
});
Prueba::caso('PU-BI-04', 'diff() solo reporta campos cambiados', function () {
    igual([], Audit::diff(['a' => '1', 'b' => 'x'], ['a' => 1, 'b' => 'x'], ['a', 'b']));
    igual(['b' => ['antes' => 'x', 'despues' => 'y']], Audit::diff(['b' => 'x'], ['b' => 'y'], ['b']));
});

// ============================================================ catálogo
Prueba::grupo('Parametrización: catálogo (RF-PAR / RN-GEN-05)');
Prueba::caso('PU-PA-01', 'Carga inicial: 5 categorías unificadas', function () {
    igual(['Caimanes/moñas', 'Gorras', 'Llaveros', 'Mugs', 'Velas Arcoiris personalizadas'],
        array_column(Db::all('SELECT nombre FROM categorias ORDER BY nombre'), 'nombre'));
});
Prueba::caso('PU-PA-02', 'Carga inicial: 5 servicios de papelería con precio y billeteras en $0', function () {
    igual(5, (int) Db::val("SELECT COUNT(*) FROM servicios WHERE tipo = 'Papelería' AND precio_unitario > 0"));
    igual(0, (int) Db::val("SELECT COUNT(*) FROM servicios WHERE tipo = 'Billetera' AND precio_unitario <> 0"));
});
Prueba::caso('PU-PA-03', 'SKU consecutivo por categoría (LLA-012 tras 11 llaveros)', function () {
    $cat = (int) Db::val("SELECT id FROM categorias WHERE codigo = 'LLA'");
    igual('LLA-012', Db::tx(function () use ($cat) { return Catalogo::siguienteSku($cat); }));
    $caim = (int) Db::val("SELECT id FROM categorias WHERE codigo = 'CAI'");
    igual('CAI-001', Db::tx(function () use ($caim) { return Catalogo::siguienteSku($caim); }));
});
Prueba::caso('PU-PA-04', 'siguienteSku() exige transacción', function () {
    lanza(function () { Catalogo::siguienteSku(1); });
});
Prueba::caso('PU-PA-05', 'Códigos y nombres únicos en base de datos', function () {
    $ex = lanza(function () { Db::exec("INSERT INTO categorias (codigo, nombre) VALUES ('LLA', 'Otra')"); });
    contiene('Duplicate', $ex->getMessage());
    $ex = lanza(function () { Db::exec("INSERT INTO servicios (nombre, tipo) VALUES ('Nequi', 'Billetera')"); });
    contiene('Duplicate', $ex->getMessage());
});
Prueba::caso('PU-PA-06', 'El tipo de servicio solo admite Billetera, Papelería u Otro (modo estricto)', function () {
    lanza(function () { Db::exec("INSERT INTO servicios (nombre, tipo) VALUES ('X1', 'Ninguno')"); });
    contiene("'Otro'", (string) Db::val("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'tipo'",
        [Ambientes::prefijo() . 'servicios']));
});
Prueba::caso('PU-PA-07', 'Valores monetarios negativos son rechazados por la base de datos', function () {
    lanza(function () { Db::exec("UPDATE productos SET precio = -1 WHERE id = 1"); });
});
Prueba::caso('PU-PA-08', 'Transacción atómica: si falla, no queda nada guardado', function () {
    $antes = (int) Db::val('SELECT COUNT(*) FROM productos');
    lanza(function () {
        Db::tx(function () {
            Db::exec("INSERT INTO productos (sku, nombre, categoria_id) VALUES ('TMP-001', 'Temporal', 1)");
            throw new RuntimeException('fallo simulado');
        });
    });
    igual($antes, (int) Db::val('SELECT COUNT(*) FROM productos'));
});

// ============================================================ Sprint 2
require __DIR__ . '/unitarias_sprint2.inc.php';

// ============================================================ Sprint 3
require __DIR__ . '/unitarias_sprint3.inc.php';

// ============================================================ ajustes del 25/11/2026
require __DIR__ . '/unitarias_ajustes.inc.php';

// ============================================================ instalador
Prueba::grupo('Instalador y scripts SQL');
Prueba::caso('PU-IN-01', 'Los scripts SQL se dividen respetando DELIMITER', function () {
    require_once APP_ROOT . '/app/lib/sql.php';
    $s = dividir_sql("SELECT 1;\nDELIMITER $$\nCREATE TRIGGER t BEFORE UPDATE ON x FOR EACH ROW BEGIN SET @a = 1; END$$\nDELIMITER ;\nSELECT 2;");
    igual(3, count($s));
    contiene('SET @a = 1;', $s[1]);
});
Prueba::caso('PU-IN-02', 'El script de datos iniciales es idempotente (re-ejecutable)', function () {
    $contar = function () {
        return Db::one('SELECT (SELECT COUNT(*) FROM productos) p, (SELECT COUNT(*) FROM tipos_transaccion) t, (SELECT COUNT(*) FROM plataformas) pl,
            (SELECT COUNT(*) FROM movimientos) m, (SELECT COUNT(*) FROM ventas) v, (SELECT SUM(stock_actual) FROM productos) s,
            (SELECT SUM(n) FROM resumen_transacciones) rt, (SELECT SUM(n) FROM resumen_ventas) rv, (SELECT SUM(n) FROM resumen_movimientos) rm');
    };
    $antes = $contar();
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(APP_ROOT . '/instalar.php') . ' --db=' . BD_PRUEBA . ' --silencioso', $o, $rc);
    igual(0, $rc);
    igual($antes, $contar(), 'Re-ejecutar los scripts no debe cambiar datos');
    igual(37, (int) $antes['t']);   // 34 iniciales + Transacción familiar, Recarga Tu Llave y Transacciones Efecty (script 09)
    igual(5, (int) $antes['pl']);
});

$ok = Prueba::correr('PRUEBAS UNITARIAS · MULTIPAGOS C&G · SPRINTS 1, 2 Y 3');
ob_end_flush();
exit($ok ? 0 : 1);
