<?php

/**
 * Docker-Konfiguration — wird im ddm-Container als /var/www/config.php gemountet.
 * Lokal ohne Docker weiterhin config.php verwenden.
 */
return [
    'app' => [
        'env' => 'dev',
        'base_url' => 'http://localhost:8080',
    ],

    'db' => [
        'host' => 'mysql',
        'port' => 3306,
        'user' => 'mysql_user',
        'password' => 'mysql_password',
        'database' => 'usr_web30_1',
        'charset' => 'utf8mb4',
    ],

    'mail' => [
        'from' => 'noreply@localhost',
        'from_name' => 'DDM Rennverwaltung',
        'transport' => 'log',
        'smtp' => [
            'host' => '127.0.0.1',
            'port' => 1025,
            'encryption' => '',
            'username' => '',
            'password' => '',
        ],
    ],
];
