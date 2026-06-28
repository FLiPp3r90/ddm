<?php

require_once __DIR__ . '/includes/app_config.php';

$db = configValue('db', []);
$host = (string)($db['host'] ?? '127.0.0.1');
$port = (int)($db['port'] ?? 3306);
$user = (string)($db['user'] ?? '');
$password = (string)($db['password'] ?? '');
$database = (string)($db['database'] ?? '');
$charset = (string)($db['charset'] ?? 'utf8mb4');

$mysqli = new mysqli($host, $user, $password, $database, $port);

if ($mysqli->connect_error) {
    if (isDevEnv()) {
        die('DB-Verbindung fehlgeschlagen: ' . $mysqli->connect_error);
    }
    http_response_code(500);
    exit('Datenbankverbindung fehlgeschlagen.');
}

if (!$mysqli->set_charset($charset)) {
    if (isDevEnv()) {
        die('DB-Zeichensatz konnte nicht gesetzt werden: ' . $mysqli->error);
    }
    http_response_code(500);
    exit('Datenbankverbindung fehlgeschlagen.');
}
