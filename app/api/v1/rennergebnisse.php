<?php

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../database.php';
require_once __DIR__ . '/../../includes/api_helpers.php';
require_once __DIR__ . '/../../includes/rennergebnisse_data.php';

$jahr = isset($_GET['jahr']) ? (int)$_GET['jahr'] : null;
$rennID = isset($_GET['rennen']) ? (int)$_GET['rennen'] : null;

try {
    $data = rennergebnisseLoad($mysqli, $jahr, $rennID);
    apiJsonResponse([
        'jahr' => $data['jahr'],
        'jahre' => $data['jahre'],
        'rennen_id' => $data['rennen_id'],
        'rennen' => array_map(static fn(array $r): array => [
            'id' => (int)$r['RennID'],
            'datum' => $r['RennDatum'],
            'ort' => $r['RoName'],
        ], $data['rennen']),
        'rennen_info' => $data['rennen_info'],
        'ergebnisse' => $data['ergebnisse'],
    ]);
} catch (JsonException $e) {
    apiJsonError('Antwort konnte nicht erstellt werden', 500);
}
