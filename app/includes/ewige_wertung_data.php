<?php

/**
 * @return list<array<string, mixed>>
 */
function ewigeWertungLoad(mysqli $mysqli): array
{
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
            SUM(CASE WHEN z.Pos = 3 THEN 1 ELSE 0 END) AS Dritte,

            COALESCE(t.Meistertitel, 0) AS Meistertitel,
            COALESCE(t.Vizetitel, 0) AS Vizetitel,
            COALESCE(t.DritteTitel, 0) AS DritteTitel

        FROM rennzeiten z
        JOIN rennen r ON z.RennID = r.RennID
        JOIN personal p ON z.FahrerID = p.ID
        LEFT JOIN vereine v ON p.VID = v.VereinID

        LEFT JOIN (
            SELECT
                jahrwertung.FahrerID,

                SUM(CASE WHEN jahrwertung.Rang = 1 THEN 1 ELSE 0 END) AS Meistertitel,
                SUM(CASE WHEN jahrwertung.Rang = 2 THEN 1 ELSE 0 END) AS Vizetitel,
                SUM(CASE WHEN jahrwertung.Rang = 3 THEN 1 ELSE 0 END) AS DritteTitel

            FROM (
                SELECT
                    YEAR(r2.RennDatum) AS Jahr,
                    z2.FahrerID,
                    SUM(z2.Punkte) AS Gesamtpunkte,
                    DENSE_RANK() OVER (
                        PARTITION BY YEAR(r2.RennDatum)
                        ORDER BY SUM(z2.Punkte) DESC, z2.FahrerID ASC
                    ) AS Rang
                FROM rennzeiten z2
                JOIN rennen r2 ON z2.RennID = r2.RennID
                JOIN saisons s2 ON s2.Jahr = YEAR(r2.RennDatum) AND s2.Abgeschlossen = 1
                WHERE r2.RennDatum IS NOT NULL
                GROUP BY YEAR(r2.RennDatum), z2.FahrerID
            ) jahrwertung

            GROUP BY jahrwertung.FahrerID
        ) t ON t.FahrerID = z.FahrerID

        WHERE r.RennDatum IS NOT NULL

        GROUP BY z.FahrerID, p.Vorname, p.Nachname, v.Name,
                 t.Meistertitel, t.Vizetitel, t.DritteTitel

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

        $rows[] = [
            'fahrer_id' => (int)$r['FahrerID'],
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
            'meistertitel' => (int)$r['Meistertitel'],
            'vizetitel' => (int)$r['Vizetitel'],
            'dritte_titel' => (int)$r['DritteTitel'],
            'punkte_pro_rennen' => $rennen > 0 ? round($punkte / $rennen, 2) : 0.0,
        ];
    }

    return ewigeWertungApplyRanking($rows);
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
