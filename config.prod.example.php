<?php

/**
 * Produktions-Konfiguration (Lehndorf Dumper Club) — nach config.php kopieren und anpassen.
 * Liegt AUSSERHALB von app/ (Webroot), z. B. neben dem Ordner ddm-tool/.
 */
return [
    'app' => [
        'env' => 'prod',
        // Document Root zeigt auf app/ unter https://www.lehndorf-dumperclub.de/ddm-tool/
        'base_url' => 'https://www.lehndorf-dumperclub.de/ddm-tool',
    ],

    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'user' => '…',
        'password' => '…',
        'database' => '…',
        'charset' => 'utf8mb4',
    ],

    'mail' => [
        'from' => 'noreply@lehndorf-dumperclub.de',
        'from_name' => 'DDM Rennverwaltung',
        'transport' => 'mail',
        'smtp' => [
            'host' => '',
            'port' => 587,
            'encryption' => 'tls',
            'username' => '',
            'password' => '',
        ],
    ],
];
