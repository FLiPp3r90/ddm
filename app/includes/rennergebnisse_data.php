<?php

/**
 * @return array{jahr: int, rennen_id: int, rennen: list<array<string, mixed>>, ergebnisse: list<array<string, mixed>>}
 */
function rennergebnisseLoad(mysqli $mysqli, ?int $jahr = null, ?int $rennID = null): array
{
    $jahre = [];
    $res = $mysqli->query('
        SELECT DISTINCT YEAR(RennDatum) AS Jahr
        FROM rennen
        WHERE COALESCE(Beendet, 0) = 1
        ORDER BY Jahr DESC
    ');

    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $j = (int)$row['Jahr'];
            if ($j > 0) {
                $jahre[] = $j;
            }
        }
    }

    $jahr = $jahr ?? ($jahre[0] ?? (int)date('Y'));

    $rennen = [];
    $stmtRennen = $mysqli->prepare('
        SELECT r.RennID, r.RennDatum, o.RoName
        FROM rennen r
        JOIN rennorte o ON o.RoID = r.RennOrtID
        WHERE YEAR(r.RennDatum) = ?
          AND COALESCE(r.Beendet, 0) = 1
        ORDER BY r.RennDatum
    ');
    $stmtRennen->bind_param('i', $jahr);
    $stmtRennen->execute();
    $resRennen = $stmtRennen->get_result();

    while ($row = $resRennen->fetch_assoc()) {
        $rennen[] = $row;
    }

    $rennIDsInYear = array_map(static fn(array $r): int => (int)$r['RennID'], $rennen);
    $rennID = $rennID ?? 0;

    if ($rennID <= 0 || !in_array($rennID, $rennIDsInYear, true)) {
        if ($rennen !== []) {
            $rennID = (int)$rennen[array_key_last($rennen)]['RennID'];
        } else {
            $rennID = 0;
        }
    }

    $rennenInfo = null;

    if ($rennID > 0) {
        $stmtInfo = $mysqli->prepare('
            SELECT r.RennDatum, o.RoName, COUNT(z.DatenID) AS Starter
            FROM rennen r
            JOIN rennorte o ON o.RoID = r.RennOrtID
            LEFT JOIN rennzeiten z ON z.RennID = r.RennID
            WHERE r.RennID = ?
            GROUP BY r.RennID, r.RennDatum, o.RoName
        ');
        $stmtInfo->bind_param('i', $rennID);
        $stmtInfo->execute();
        $rennenInfo = $stmtInfo->get_result()->fetch_assoc();
    }

    $ergebnisse = [];

    if ($rennID > 0) {
        $stmtErgebnisse = $mysqli->prepare('
            SELECT
                z.Pos,
                p.Vorname,
                p.Nachname,
                v.Name AS Team,
                z.Punkte,
                z.Zeit,
                z.Reifen,
                z.GZeit,
                z.Ausfall
            FROM rennzeiten z
            JOIN personal p ON p.ID = z.FahrerID
            LEFT JOIN vereine v ON v.VereinID = z.VereinID
            WHERE z.RennID = ?
            ORDER BY z.Pos
        ');
        $stmtErgebnisse->bind_param('i', $rennID);
        $stmtErgebnisse->execute();
        $resErgebnisse = $stmtErgebnisse->get_result();

        while ($row = $resErgebnisse->fetch_assoc()) {
            $ergebnisse[] = [
                'pos' => (int)$row['Pos'],
                'vorname' => $row['Vorname'],
                'nachname' => $row['Nachname'],
                'name' => $row['Vorname'] . ' ' . $row['Nachname'],
                'team' => $row['Team'],
                'punkte' => (int)$row['Punkte'],
                'zeit' => $row['Zeit'],
                'reifen' => $row['Reifen'],
                'gzeit' => $row['GZeit'],
                'ausfall' => (bool)$row['Ausfall'],
            ];
        }
    }

    return [
        'jahr' => $jahr,
        'jahre' => $jahre,
        'rennen_id' => $rennID,
        'rennen' => $rennen,
        'rennen_info' => $rennenInfo,
        'ergebnisse' => $ergebnisse,
    ];
}
