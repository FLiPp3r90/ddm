<?php

require_once __DIR__ . '/gesamtwertung_scoring.php';

function gesamtwertungAvailableYears(mysqli $mysqli): array
{
    $jahreRes = $mysqli->query('
        SELECT DISTINCT YEAR(RennDatum) AS Jahr
        FROM rennen
        WHERE RennDatum IS NOT NULL
        ORDER BY Jahr DESC
    ');

    if (!$jahreRes) {
        return [];
    }

    $jahre = [];
    while ($j = $jahreRes->fetch_assoc()) {
        $jahre[] = (int)$j['Jahr'];
    }

    $aktuellesJahr = (int)date('Y');
    if (!in_array($aktuellesJahr, $jahre, true)) {
        array_unshift($jahre, $aktuellesJahr);
        rsort($jahre);
    }

    return $jahre;
}

/**
 * @return array{jahr: int, orte: list<array{RoID: int, RoName: string}>, standings: list<array<string, mixed>>}
 */
function gesamtwertungLoad(mysqli $mysqli, int $jahr): array
{
    $orteStmt = $mysqli->prepare('
        SELECT o.RoID, o.RoName
        FROM rennen r
        JOIN rennorte o ON r.RennOrtID = o.RoID
        WHERE YEAR(r.RennDatum) = ?
        GROUP BY o.RoID, o.RoName
        ORDER BY MIN(r.RennDatum)
    ');
    $orteStmt->bind_param('i', $jahr);
    $orteStmt->execute();
    $orte = $orteStmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $dataStmt = $mysqli->prepare('
        SELECT
            z.FahrerID,
            p.Vorname,
            p.Nachname,
            z.Punkte,
            z.Pos,
            z.RennID,
            r.RennOrtID
        FROM rennzeiten z
        JOIN personal p ON z.FahrerID = p.ID
        JOIN rennen r ON z.RennID = r.RennID
        WHERE YEAR(r.RennDatum) = ?
          AND r.Beendet = 1
    ');
    $dataStmt->bind_param('i', $jahr);
    $dataStmt->execute();
    $res = $dataStmt->get_result();

    $matrix = [];

    while ($row = $res->fetch_assoc()) {
        $fid = $row['FahrerID'];
        $ort = $row['RennOrtID'];

        if (!isset($matrix[$fid])) {
            $matrix[$fid] = [
                'fahrer_id' => (int)$fid,
                'name' => $row['Vorname'] . ' ' . $row['Nachname'],
                'gesamt' => 0,
                'daten' => [],
            ];
        }

        $matrix[$fid]['daten'][$ort] = [
            'pos' => (int)$row['Pos'],
            'punkte' => (int)$row['Punkte'],
        ];

        $matrix[$fid]['gesamt'] += (int)$row['Punkte'];
    }

    foreach ($matrix as &$fahrer) {
        $fahrer['platz_sum'] = gesamtwertungPlacementSum($fahrer['daten'], $orte);
    }
    unset($fahrer);

    uasort($matrix, static function (array $a, array $b): int {
        if ($a['gesamt'] !== $b['gesamt']) {
            return $b['gesamt'] <=> $a['gesamt'];
        }

        return $a['platz_sum'] <=> $b['platz_sum'];
    });

    $standings = [];
    $rank = 0;
    foreach ($matrix as $entry) {
        $rank++;
        $rennen = [];
        foreach ($orte as $ort) {
            $ortId = (int)$ort['RoID'];
            $cell = $entry['daten'][$ortId] ?? null;
            $rennen[] = [
                'ort_id' => $ortId,
                'ort_name' => $ort['RoName'],
                'pos' => $cell['pos'] ?? null,
                'punkte' => $cell['punkte'] ?? null,
            ];
        }

        $standings[] = [
            'rang' => $rank,
            'fahrer_id' => $entry['fahrer_id'],
            'name' => $entry['name'],
            'punkte_gesamt' => $entry['gesamt'],
            'platz_sum' => $entry['platz_sum'],
            'rennen' => $rennen,
        ];
    }

    return [
        'jahr' => $jahr,
        'orte' => $orte,
        'standings' => $standings,
    ];
}

/**
 * Meister-/Vize-/Bronze-Titel für abgeschlossene Saisons.
 * Gleiche Sortierung und Gleichstands-Regeln wie die Gesamtwertung (platz_sum).
 *
 * @return array<int, array{meistertitel: int, vizetitel: int, dritte_titel: int}>
 */
function gesamtwertungChampionshipTitles(mysqli $mysqli): array
{
    $res = $mysqli->query('SELECT Jahr FROM saisons WHERE Abgeschlossen = 1 ORDER BY Jahr');
    if (!$res) {
        throw new RuntimeException('SQL Fehler: ' . $mysqli->error);
    }

    $titles = [];

    while ($row = $res->fetch_assoc()) {
        $data = gesamtwertungLoad($mysqli, (int)$row['Jahr']);

        $entries = [];
        foreach ($data['standings'] as $standing) {
            $entries[] = [
                'fahrer_id' => $standing['fahrer_id'],
                'gesamt' => $standing['punkte_gesamt'],
                'platz_sum' => $standing['platz_sum'],
            ];
        }

        foreach (gesamtwertungAssignRanks($entries) as $ranked) {
            $fid = $ranked['fahrer_id'];
            if (!isset($titles[$fid])) {
                $titles[$fid] = [
                    'meistertitel' => 0,
                    'vizetitel' => 0,
                    'dritte_titel' => 0,
                ];
            }

            if ($ranked['platz'] === 1) {
                $titles[$fid]['meistertitel']++;
            } elseif ($ranked['platz'] === 2) {
                $titles[$fid]['vizetitel']++;
            } elseif ($ranked['platz'] === 3) {
                $titles[$fid]['dritte_titel']++;
            }
        }
    }

    return $titles;
}
