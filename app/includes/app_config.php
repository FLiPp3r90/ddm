<?php

function appConfigPath(): string
{
    return dirname(__DIR__, 2) . '/config.php';
}

function appConfig(): array
{
    static $config = null;

    if ($config !== null) {
        return $config;
    }

    $path = appConfigPath();
    if (!is_readable($path)) {
        http_response_code(500);
        exit(
            'Konfiguration fehlt. Bitte config.example.php nach config.php kopieren '
            . '(im Projektroot, neben app/).'
        );
    }

    $loaded = require $path;
    if (!is_array($loaded)) {
        http_response_code(500);
        exit('config.php muss ein Array zurückgeben.');
    }

    $config = $loaded;

    return $config;
}

function configValue(string $key, mixed $default = null): mixed
{
    $value = appConfig();
    foreach (explode('.', $key) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }

    return $value;
}

function appEnv(): string
{
    $env = configValue('app.env', 'prod');

    return is_string($env) && $env !== '' ? $env : 'prod';
}

function isDevEnv(): bool
{
    return appEnv() === 'dev';
}
