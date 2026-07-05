<?php

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../database.php';
require_once __DIR__ . '/../../includes/ewige_wertung_pdf.php';

try {
    $search = trim((string)($_GET['q'] ?? ''));
    ewigeWertungPdfStream($mysqli, $search);
} catch (RuntimeException $e) {
    if (isDevEnv()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo $e->getMessage();
        exit;
    }

    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'PDF konnte nicht erstellt werden.';
    exit;
}
