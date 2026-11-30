<?php
/**
 * Configuración por defecto. NO edite este archivo en cada ambiente:
 * copie app/config.local.example.php como app/config.local.php y
 * sobrescriba solo lo necesario (credenciales, entorno, etc.).
 */
$config = [
    'app' => [
        'nombre'   => 'Multipagos C&G',
        'entorno'  => 'dev',              // dev | uat | prod
        'zona'     => 'America/Bogota',   // PD-12
        'version'  => '1.2.0-sprint3',
    ],
    // Valores de un XAMPP local. Las credenciales reales de cada servidor (hosting) van SOLO en
    // app/config.local.php, que no se versiona (ver config.local.example.php).
    'db' => [
        'host'    => 'localhost',
        'port'    => 3306,
        'nombre'  => 'multipagos_cyg',
        'usuario' => 'root',
        'clave'   => '',
    ],
    // Ruta de los scripts SQL: carpeta bd/ dentro del código (viaja con la aplicación al servidor)
    'sql_dir' => dirname(__DIR__) . DIRECTORY_SEPARATOR . 'bd',

    'seguridad' => [
        'app' => [
            'inactividad_min'   => 30,   // cierre por inactividad
            'sesion_max_horas'  => 10,   // duración máxima de la sesión
            'max_fallos_cuenta' => 5,    // fallos seguidos antes de bloquear la cuenta
            'bloqueo_min'       => 15,
            'max_fallos_ip'     => 20,   // fallos por IP dentro de la ventana
            'ventana_ip_min'    => 15,
            'clave_min'         => 10,
        ],
        'consola' => [
            'inactividad_min'   => 15,
            'sesion_max_horas'  => 2,
            'max_fallos_cuenta' => 3,
            'bloqueo_min'       => 30,
            'max_fallos_ip'     => 10,
            'ventana_ip_min'    => 30,
            'clave_min'         => 14,
            // Lista de IP permitidas para la consola. Vacía = cualquier IP.
            // Ejemplo: ['127.0.0.1', '::1', '190.25.10.4']
            'ips_permitidas'    => [],
        ],
        // Si la app está detrás de un proxy/balanceador de confianza, indique su IP
        // para tomar la IP real del encabezado X-Forwarded-For.
        'proxies_confiables' => [],
        // Forzar cookies "Secure" (activar en UAT/PROD con HTTPS)
        'forzar_https' => false,
    ],
    'paginacion' => 15,
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $override = require $local;
    if (is_array($override)) {
        $config = array_replace_recursive($config, $override);
    }
}

return $config;
