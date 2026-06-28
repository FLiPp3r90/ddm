<?php

function appBaseUrl(): string
{
    $fromEnv = getenv('APP_BASE_URL');
    if (is_string($fromEnv) && $fromEnv !== '') {
        return rtrim($fromEnv, '/');
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    return $scheme . '://' . $host;
}

function mailFromAddress(): string
{
    $from = getenv('MAIL_FROM');

    return is_string($from) && $from !== '' ? $from : 'noreply@localhost';
}

function mailFromName(): string
{
    $name = getenv('MAIL_FROM_NAME');

    return is_string($name) && $name !== '' ? $name : 'DDM Rennverwaltung';
}

function loginTokenTtlDays(): int
{
    return 7;
}

function adminPasswordMinLength(): int
{
    return 8;
}
