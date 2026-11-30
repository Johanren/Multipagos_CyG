<?php
/**
 * Copie este archivo como config.local.php (no se versiona) y ajuste
 * los valores del ambiente. Solo incluya lo que cambia.
 */
return [
    'app' => [
        'entorno' => 'prod',
    ],
    'db' => [
        'host'    => 'localhost',
        'nombre'  => 'multipagos_cyg',
        'usuario' => 'multipagos_app',
        'clave'   => 'CAMBIAR_POR_UNA_CLAVE_SEGURA',
    ],
    'seguridad' => [
        'forzar_https' => true,
        'consola' => [
            'ips_permitidas' => [],
        ],
    ],
];
