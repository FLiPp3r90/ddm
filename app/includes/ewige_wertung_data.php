<?php

require_once __DIR__ . '/gesamtwertung_data.php';

/**
 * @return list<array<string, mixed>>
 */
function ewigeWertungLoad(mysqli $mysqli): array
{
    $championshipTitles = gesamtwertungChampionshipTitles($mysqli);

    $sql = '
        SELECT
            z.FahrerID,
            p.Vorname,
            p.Nachname,
            v.Name AS Team,

            COUNT(DISTINCT YEAR(r.RennDatum)) AS Saisons,
            MIN(YEAR(r.RennDatum)) AS ErsteSaison,
            MAX(YEAR(r.RennDatum)) AS LetzteSaison,

            SUM(z.Punkte) AS Punkte,

            COUNT(DISTINCT z.RennID) AS Rennen,

            SUM(CASE WHEN z.Pos = 1 THEN 1 ELSE 0 END) AS Siege,
            SUM(CASE WHEN z.Pos = 2 THEN 1 ELSE 0 END) AS Zweite,
            SUM(CASE WHEN z.Pos = 3 THEN 1 ELSE 0 END) AS Dritte

        FROM rennzeiten z
        JOIN rennen r ON z.RennID = r.RennID
        JOIN personal p ON z.FahrerID = p.ID
        LEFT JOIN vereine v ON p.VID = v.VereinID

        WHERE r.RennDatum IS NOT NULL

        GROUP BY z.FahrerID, p.Vorname, p.Nachname, v.Name

        ORDER BY Punkte DESC, Siege DESC, Rennen DESC, z.FahrerID ASC
    ';

    $res = $mysqli->query($sql);
    if (!$res) {
        throw new RuntimeException('SQL Fehler: ' . $mysqli->error);
    }

    $rows = [];
    while ($r = $res->fetch_assoc()) {
        $rennen = (int)$r['Rennen'];
        $punkte = (int)$r['Punkte'];
        $fahrerId = (int)$r['FahrerID'];
        $titles = $championshipTitles[$fahrerId] ?? [
            'meistertitel' => 0,
            'vizetitel' => 0,
            'dritte_titel' => 0,
        ];

        $rows[] = [
            'fahrer_id' => $fahrerId,
            'vorname' => $r['Vorname'],
            'nachname' => $r['Nachname'],
            'name' => $r['Vorname'] . ' ' . $r['Nachname'],
            'team' => $r['Team'],
            'saisons' => (int)$r['Saisons'],
            'erste_saison' => (int)$r['ErsteSaison'],
            'letzte_saison' => (int)$r['LetzteSaison'],
            'punkte' => $punkte,
            'rennen' => $rennen,
            'siege' => (int)$r['Siege'],
            'zweite' => (int)$r['Zweite'],
            'dritte' => (int)$r['Dritte'],
            'meistertitel' => $titles['meistertitel'],
            'vizetitel' => $titles['vizetitel'],
            'dritte_titel' => $titles['dritte_titel'],
            'punkte_pro_rennen' => $rennen > 0 ? round($punkte / $rennen, 2) : 0.0,
        ];
    }

    $rows = ewigeWertungApplyRanking($rows);

    return $rows;
}

/**
 * @param list<array<string, mixed>> $rows
 * @return list<array<string, mixed>>
 */
function ewigeWertungFilterRows(array $rows, string $search): array
{
    $search = trim($search);
    if ($search === '') {
        return $rows;
    }

    $needle = mb_strtolower($search);

    return array_values(array_filter($rows, static function (array $row) use ($needle): bool {
        $haystacks = [
            (string)($row['vorname'] ?? ''),
            (string)($row['nachname'] ?? ''),
            (string)($row['name'] ?? ''),
            trim((string)($row['nachname'] ?? '') . ' ' . (string)($row['vorname'] ?? '')),
            (string)($row['team'] ?? ''),
        ];

        foreach ($haystacks as $haystack) {
            if ($haystack !== '' && mb_strpos(mb_strtolower($haystack), $needle) !== false) {
                return true;
            }
        }

        return false;
    }));
}

/**
 * @param list<array<string, mixed>> $rows
 * @return list<array<string, mixed>>
 */
function ewigeWertungApplyRanking(array $rows): array
{
    $pos = 1;
    $letztePunkte = null;
    $offset = 0;
    $result = [];

    foreach ($rows as $row) {
        $punkte = (int)$row['punkte'];

        if ($letztePunkte !== null && $punkte < $letztePunkte) {
            $pos += 1 + $offset;
            $offset = 0;
        } elseif ($letztePunkte !== null && $punkte === $letztePunkte) {
            $offset++;
        }

        $letztePunkte = $punkte;
        $row['rang'] = $pos;
        $result[] = $row;
    }

    return $result;
}
