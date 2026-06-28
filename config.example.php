<?php

/**
 * Lokale Konfiguration — nach config.php kopieren und anpassen.
 * Liegt bewusst AUSSERHALB von app/ (Webroot) und darf nicht öffentlich erreichbar sein.
 */
return [
    'app' => [
        // dev: Fehler anzeigen, Mails optional ins Log
        'env' => 'dev',
        // Basis-URL für Login-Links in E-Mails (ohne trailing slash)
        'base_url' => 'http://localhost:8080',
    ],

    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'user' => 'mysql_user',
        'password' => 'mysql_password',
        'database' => 'usr_web30_1',
        'charset' => 'utf8mb4',
    ],

    'mail' => [
        'from' => 'noreply@localhost',
        'from_name' => 'DDM Rennverwaltung',
        /**
         * Transport:
         * - log   → schreibt nach app/var/mail.log (ideal für lokale Entwicklung)
         * - mail  → PHP mail()
         * - smtp  → SMTP-Server (z. B. Mailpit)
         */
        'transport' => 'log',
        'smtp' => [
            'host' => '127.0.0.1',
            'port' => 1025,
            // '', 'tls' oder 'ssl'
            'encryption' => '',
            'username' => '',
            'password' => '',
        ],
    ],
];
