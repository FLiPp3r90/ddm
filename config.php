<?php

/**
 * Lokale Konfiguration — nicht versionieren (siehe .gitignore).
 * Vorlage: config.example.php
 */
return [
    'app' => [
        'env' => 'dev',
        'base_url' => 'http://localhost:8080',
    ],

    'db' => [
        'host' => '127.0.0.1',
        'port' => 3307,
        'user' => 'ddm',
        'password' => 'ddm',
        'database' => 'ddm',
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
