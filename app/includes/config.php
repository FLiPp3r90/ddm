<?php

require_once __DIR__ . '/app_config.php';

function appBaseUrl(): string
{
    $fromConfig = configValue('app.base_url');
    if (is_string($fromConfig) && $fromConfig !== '') {
        return rtrim($fromConfig, '/');
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    return $scheme . '://' . $host;
}

function mailFromAddress(): string
{
    $from = configValue('mail.from');

    return is_string($from) && $from !== '' ? $from : 'noreply@localhost';
}

function mailFromName(): string
{
    $name = configValue('mail.from_name');

    return is_string($name) && $name !== '' ? $name : 'DDM Rennverwaltung';
}

function mailTransport(): string
{
    $transport = configValue('mail.transport', 'mail');

    return is_string($transport) && $transport !== '' ? $transport : 'mail';
}

function mailSmtpConfig(): array
{
    $smtp = configValue('mail.smtp', []);

    return is_array($smtp) ? $smtp : [];
}

function loginTokenTtlDays(): int
{
    return 7;
}

function adminPasswordMinLength(): int
{
    return 8;
}
