<?php

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../database.php';
require_once __DIR__ . '/../../includes/api_helpers.php';
require_once __DIR__ . '/../../includes/gesamtwertung_data.php';

$jahre = gesamtwertungAvailableYears($mysqli);
$aktuellesJahr = (int)date('Y');

$jahr = isset($_GET['jahr'])
    ? (int)$_GET['jahr']
    : (in_array($aktuellesJahr, $jahre, true) ? $aktuellesJahr : ($jahre[0] ?? $aktuellesJahr));

if ($jahr <= 0) {
    apiJsonError('Ungültiges Jahr', 400);
}

try {
    $data = gesamtwertungLoad($mysqli, $jahr);
    apiJsonResponse([
        'jahr' => $data['jahr'],
        'jahre' => $jahre,
        'orte' => array_map(static fn(array $o): array => [
            'id' => (int)$o['RoID'],
            'name' => $o['RoName'],
        ], $data['orte']),
        'standings' => $data['standings'],
    ]);
} catch (JsonException $e) {
    apiJsonError('Antwort konnte nicht erstellt werden', 500);
}
