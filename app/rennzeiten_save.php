<?php
require_once __DIR__ . '/database.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

$rennen = intval($_POST['rennen'] ?? 0);
$rows = $_POST['rows'] ?? [];

if (!$rennen || !is_array($rows)) {
    die("❌ Ungültige Daten");
}

/**
 * Zeitformat: MM:SS:CS → Centiseconds
 */
function parseTimeToCs($t)
{
    if (!$t) return 0;

    $t = trim($t);

    if (preg_match('/^(\d{1,2}):(\d{2}):(\d{2})$/', $t, $m)) {
        return ($m[1] * 6000) + ($m[2] * 100) + $m[3];
    }

    if (ctype_digit($t)) {
        return intval($t);
    }

    return 0;
}

/**
 * Jahr vom Rennen holen
 */
$res = $mysqli->query("
    SELECT YEAR(RennDatum) AS Y
    FROM rennen
    WHERE RennID = $rennen
    LIMIT 1
");

if (!$res) {
    die("❌ Fehler Jahr: " . $mysqli->error);
}

$yy = intval($res->fetch_assoc()['Y'] ?? 0);

if (!$yy) {
    die("❌ Kein Jahr gefunden");
}

/**
 * TRANSACTION START
 */
$mysqli->begin_transaction();

try {

    foreach ($rows as $i => $row) {

        $fahrerID = intval($row['fahrer'] ?? 0);
        if (!$fahrerID) {
            throw new Exception("Zeile $i: Fahrer fehlt");
        }

        $zeit = parseTimeToCs($row['zeit'] ?? '');
        $reifen = intval($row['reifen'] ?? 0);
        $dnf = !empty($row['dnf']) ? 1 : 0;

        $pos = isset($row['pos']) ? intval($row['pos']) : 0;
        $punkte = isset($row['punkte']) ? intval($row['punkte']) : 0;

        /**
         * Fahrer → Verein Snapshot
         */
        $res = $mysqli->query("
            SELECT VID
            FROM personal
            WHERE ID = $fahrerID
            LIMIT 1
        ");

        if (!$res) {
            throw new Exception("DB Fehler Fahrer: " . $mysqli->error);
        }

        $f = $res->fetch_assoc();
        $vereinID = intval($f['VID'] ?? 0);

        /**
         * Gesamtzeit berechnen
         */
        $gzeit = $zeit + ($reifen * 100);

        /**
         * UPSERT
         */
        $ok = $mysqli->query("
            INSERT INTO rennzeiten (
                VereinID,
                RennID,
                FahrerID,
                YY,
                Zeit,
                GZeit,
                Reifen,
                Pos,
                Punkte,
                Ausfall,
                VereinIDSnapshot
            )
            VALUES (
                $vereinID,
                $rennen,
                $fahrerID,
                $yy,
                $zeit,
                $gzeit,
                $reifen,
                $pos,
                $punkte,
                $dnf,
                $vereinID
            )
            ON DUPLICATE KEY UPDATE
                VereinID = VALUES(VereinID),
                YY = VALUES(YY),
                Zeit = VALUES(Zeit),
                GZeit = VALUES(GZeit),
                Reifen = VALUES(Reifen),
                Pos = VALUES(Pos),
                Punkte = VALUES(Punkte),
                Ausfall = VALUES(Ausfall),
                VereinIDSnapshot = VALUES(VereinIDSnapshot)
        ");

        if (!$ok) {
            throw new Exception("Insert Fehler Zeile $i: " . $mysqli->error);
        }
    }

    $mysqli->commit();

    header("Location: rennzeiten_edit.php?rennen=" . $rennen);
    exit;

} catch (Exception $e) {

    $mysqli->rollback();
    die("❌ SAVE FEHLER: " . $e->getMessage());
}