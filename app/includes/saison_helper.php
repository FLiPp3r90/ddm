<?php

function saisonAbgeschlossen(mysqli $mysqli, int $jahr): bool
{
    if ($jahr <= 0) {
        return false;
    }

    $stmt = $mysqli->prepare('SELECT Abgeschlossen FROM saisons WHERE Jahr = ?');
    $stmt->bind_param('i', $jahr);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    return $row !== null && (int)$row['Abgeschlossen'] === 1;
}

function isRennenEditable(mysqli $mysqli, int $rennenID): bool
{
    $stmt = $mysqli->prepare('
        SELECT YEAR(RennDatum) AS Jahr
        FROM rennen
        WHERE RennID = ?
    ');
    $stmt->bind_param('i', $rennenID);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if (!$row) {
        return false;
    }

    return !saisonAbgeschlossen($mysqli, (int)$row['Jahr']);
}

function isJahrEditable(mysqli $mysqli, int $jahr): bool
{
    return !saisonAbgeschlossen($mysqli, $jahr);
}

function loadRennen(mysqli $mysqli, int $rennenID): ?array
{
    $stmt = $mysqli->prepare('
        SELECT r.*, o.RoName, YEAR(r.RennDatum) AS SaisonJahr,
               COALESCE(s.Abgeschlossen, 0) AS SaisonAbgeschlossen
        FROM rennen r
        LEFT JOIN rennorte o ON o.RoID = r.RennOrtID
        LEFT JOIN saisons s ON s.Jahr = YEAR(r.RennDatum)
        WHERE r.RennID = ?
    ');
    $stmt->bind_param('i', $rennenID);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    return $row ?: null;
}

function saisonGesperrtMeldung(int $jahr): string
{
    return "Die Saison {$jahr} ist abgeschlossen. Rennen dieser Saison können nicht mehr bearbeitet werden.";
}

function isRennenBeendet(mysqli $mysqli, int $rennenID): bool
{
    $stmt = $mysqli->prepare('SELECT Beendet FROM rennen WHERE RennID = ?');
    $stmt->bind_param('i', $rennenID);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    return $row !== null && (int)$row['Beendet'] === 1;
}

function rennenErgebnisseBearbeitbar(mysqli $mysqli, int $rennenID): bool
{
    return !isRennenBeendet($mysqli, $rennenID);
}

function rennenErgebnisseGesperrtMeldung(): string
{
    return 'Das Rennen ist abgeschlossen. Ergebnisse können nicht mehr bearbeitet werden. '
        . 'Öffnen Sie das Rennen wieder, um Änderungen vorzunehmen.';
}
