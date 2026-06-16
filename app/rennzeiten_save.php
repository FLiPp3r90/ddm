<?php
require_once __DIR__ . '/database.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

$rennen = intval($_POST['rennen'] ?? 0);
$rows = $_POST['rows'] ?? [];

if (!$rennen || !is_array($rows)) {
    die("Ungültige Daten");
}

foreach ($rows as $row) {

    $fahrerID = intval($row['fahrer'] ?? 0);
    if (!$fahrerID) continue;

    $zeit = $mysqli->real_escape_string($row['zeit'] ?? '');
    $reifen = intval($row['reifen'] ?? 0);
    $dnf = !empty($row['dnf']) ? 1 : 0;

    $pos = isset($row['pos']) ? intval($row['pos']) : null;
    $punkte = isset($row['punkte']) ? intval($row['punkte']) : 0;

    /**
     * 🔥 Verein zum Zeitpunkt des Speicherns fixieren
     */
    $res = $mysqli->query("
        SELECT VID
        FROM personal
        WHERE ID = $fahrerID
        LIMIT 1
    ");

    $fahrerData = $res->fetch_assoc();
    $vereinIDSnapshot = $fahrerData['VID'] ?? null;

    /**
     * UPSERT
     */
    $mysqli->query("
        INSERT INTO rennzeiten (
            RennID,
            FahrerID,
            VereinIDSnapshot,
            Zeit,
            Reifen,
            Ausfall,
            Pos,
            Punkte
        )
        VALUES (
            $rennen,
            $fahrerID,
            " . ($vereinIDSnapshot ? $vereinIDSnapshot : "NULL") . ",
            '$zeit',
            $reifen,
            $dnf,
            " . ($pos !== null ? $pos : "NULL") . ",
            $punkte
        )
        ON DUPLICATE KEY UPDATE
            Zeit = VALUES(Zeit),
            Reifen = VALUES(Reifen),
            Ausfall = VALUES(Ausfall),
            Pos = VALUES(Pos),
            Punkte = VALUES(Punkte),
            VereinIDSnapshot = VALUES(VereinIDSnapshot)
    ");
}

echo "OK";