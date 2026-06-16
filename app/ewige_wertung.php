<?php
require_once __DIR__ . '/database.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

/**
 * EWIGE WERTUNG (All-Time Ranking + Titel aus Jahreswertung)
 */
$sql = "
SELECT
    z.FahrerID,
    p.Vorname,
    p.Nachname,
    v.Name AS Team,

    COUNT(DISTINCT z.YY) AS Saisons,
    MIN(z.YY) AS ErsteSaison,
    MAX(z.YY) AS LetzteSaison,

    SUM(z.Punkte) AS Punkte,

    COUNT(DISTINCT z.RennID) AS Rennen,

    SUM(CASE WHEN z.Pos = 1 THEN 1 ELSE 0 END) AS Siege,
    SUM(CASE WHEN z.Pos = 2 THEN 1 ELSE 0 END) AS Zweite,
    SUM(CASE WHEN z.Pos = 3 THEN 1 ELSE 0 END) AS Dritte,

    -- 🏆 Titel aus Jahresgesamtwertung
    COALESCE(t.Meistertitel, 0) AS Meistertitel,
    COALESCE(t.Vizetitel, 0) AS Vizetitel,
    COALESCE(t.DritteTitel, 0) AS DritteTitel

FROM rennzeiten z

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
            YY,
            FahrerID,
            SUM(Punkte) AS Gesamtpunkte,
            DENSE_RANK() OVER (
                PARTITION BY YY
                ORDER BY SUM(Punkte) DESC
            ) AS Rang
        FROM rennzeiten
        GROUP BY YY, FahrerID
    ) jahrwertung

    GROUP BY jahrwertung.FahrerID
) t ON t.FahrerID = z.FahrerID

GROUP BY z.FahrerID, p.Vorname, p.Nachname, v.Name

ORDER BY Punkte DESC
";

$res = $mysqli->query($sql);

if (!$res) {
    die("SQL Fehler: " . $mysqli->error);
}

/**
 * Daten vorbereiten
 */
$rows = [];

while ($r = $res->fetch_assoc()) {

    $r['ProR'] = $r['Rennen'] > 0
        ? round($r['Punkte'] / $r['Rennen'], 2)
        : 0;

    $rows[] = $r;
}
?>

<!doctype html>
<html lang="de">
<head>
<meta charset="UTF-8">
<title>Ewige Wertung</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
    td { white-space: nowrap; }
</style>
</head>

<body class="container mt-4">

<h1>Ewige Wertung</h1>

<table class="table table-striped table-bordered">

<thead>
<tr>
    <th>POS</th>
    <th>Fahrer</th>
    <th>Team</th>
    <th>Saisons</th>
    <th>Erste Saison</th>
    <th>Letzte Saison</th>
    <th>Rennen</th>
    <th>1st</th>
    <th>2nd</th>
    <th>3rd</th>
    <th>Punkte</th>
    <th>Ø pro Rennen</th>
    <th>🏆 Titel</th>
</tr>
</thead>

<tbody>

<?php
$pos = 1;
?>

<?php foreach ($rows as $r): ?>

<tr>
    <td><?= $pos++ ?></td>

    <td><?= htmlspecialchars($r['Vorname'] . ' ' . $r['Nachname']) ?></td>

    <td><?= htmlspecialchars($r['Team'] ?? '-') ?></td>

    <td><?= $r['Saisons'] ?></td>
    <td><?= $r['ErsteSaison'] ?></td>
    <td><?= $r['LetzteSaison'] ?></td>
    <td><?= $r['Rennen'] ?></td>

    <td><?= $r['Siege'] ?></td>
    <td><?= $r['Zweite'] ?></td>
    <td><?= $r['Dritte'] ?></td>

    <td><b><?= $r['Punkte'] ?></b></td>

    <td><?= $r['ProR'] ?></td>

    <td class="text-nowrap">
        🏆 <?= $r['Meistertitel'] ?>
        | 🥈 <?= $r['Vizetitel'] ?>
        | 🥉 <?= $r['DritteTitel'] ?>
    </td>
</tr>

<?php endforeach; ?>

</tbody>

</table>

</body>
</html>