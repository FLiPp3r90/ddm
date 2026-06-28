<?php

require_once __DIR__ . '/app_config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isDevEnv()) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}
