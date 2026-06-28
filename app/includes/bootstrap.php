<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (getenv('APP_ENV') === 'dev') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}
