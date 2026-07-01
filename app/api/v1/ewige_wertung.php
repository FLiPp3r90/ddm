<?php

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../database.php';
require_once __DIR__ . '/../../includes/api_helpers.php';
require_once __DIR__ . '/../../includes/ewige_wertung_data.php';

try {
    $standings = ewigeWertungLoad($mysqli);
    apiJsonResponse([
        'standings' => $standings,
    ]);
} catch (RuntimeException $e) {
    if (isDevEnv()) {
        apiJsonError($e->getMessage(), 500);
    }
    apiJsonError('Daten konnten nicht geladen werden.', 500);
} catch (JsonException $e) {
    apiJsonError('Antwort konnte nicht erstellt werden', 500);
}
