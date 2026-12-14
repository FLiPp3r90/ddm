<?php

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../database.php';
require_once __DIR__ . '/../../includes/api_helpers.php';
require_once __DIR__ . '/../../includes/renntermine_data.php';

$jahr = isset($_GET['jahr']) ? (int)$_GET['jahr'] : null;

if ($jahr !== null && ($jahr < 2000 || $jahr > 2100)) {
    apiJsonError('Ungültiges Jahr', 400);
}

try {
    apiJsonResponse(renntermineLoad($mysqli, $jahr));
} catch (JsonException $e) {
    apiJsonError('Antwort konnte nicht erstellt werden', 500);
}
