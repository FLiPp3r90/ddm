<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/database.php';

if (getenv('APP_ENV') === 'dev') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

$navCurrent = 'ewige_wertung.php';

/**
 * EWIGE WERTUNG (All-Time Ranking + Titel aus Jahreswertung)
 * Jahr immer aus rennen.RennDatum — nicht aus rennzeiten.YY
 * Meister/Vize/Dritte-Titel nur für Saisons mit saisons.Abgeschlossen = 1
 */
$sql = "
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
";

$res = $mysqli->query($sql);

if (!$res) {
    die('SQL Fehler: ' . $mysqli->error);
}

$rows = [];

while ($r = $res->fetch_assoc()) {
    $r['ProR'] = (int)$r['Rennen'] > 0
        ? round((float)$r['Punkte'] / (int)$r['Rennen'], 2)
        : 0.0;

    $rows[] = $r;
}
?>
<?php
$pageTitle = 'Ewige Wertung';
require __DIR__ . '/includes/head.php';
?>
</head>
<body class="container mt-4 mb-5">

<?php require __DIR__ . '/includes/nav-public.php'; ?>

<h1 class="ddm-page-title mb-2">Ewige Wertung</h1>
<p class="text-muted mb-4">
    Saison-Titel (🏆 🥈 🥉) zählen nur für Saisons, die im
    <a href="admin/saison_admin.php">Admin-Bereich</a> als abgeschlossen markiert sind.
</p>

<?php if ($rows === []): ?>
<div class="alert alert-info">Noch keine Ergebnisse vorhanden.</div>
<?php else: ?>

<div class="ddm-table-wrap">
<div class="table-responsive">
<table class="table table-striped table-hover ddm-table table-sm mb-0">
<thead>
<tr>
    <th class="center">Pos</th>
    <th>Fahrer</th>
    <th>Team</th>
    <th class="num">Saisons</th>
    <th class="center">Erste Saison</th>
    <th class="center">Letzte Saison</th>
    <th class="num">Rennen</th>
    <th class="num">1.</th>
    <th class="num">2.</th>
    <th class="num">3.</th>
    <th class="num">Punkte</th>
    <th class="num">Ø / Rennen</th>
    <th class="wrap">Titel</th>
</tr>
</thead>

<tbody>
<?php
$pos = 1;
$letztePunkte = null;
$offset = 0;
?>
<?php foreach ($rows as $r): ?>
<?php
$punkte = (int)$r['Punkte'];

if ($letztePunkte !== null && $punkte < $letztePunkte) {
    $pos += 1 + $offset;
    $offset = 0;
} elseif ($letztePunkte !== null && $punkte === $letztePunkte) {
    $offset++;
}

$letztePunkte = $punkte;
?>
<tr>
    <td class="center num"><?= $pos ?></td>
    <td><?= htmlspecialchars($r['Vorname'] . ' ' . $r['Nachname']) ?></td>
    <td class="wrap"><?= htmlspecialchars($r['Team'] ?? '-') ?></td>
    <td class="num"><?= (int)$r['Saisons'] ?></td>
    <td class="center"><?= (int)$r['ErsteSaison'] ?></td>
    <td class="center"><?= (int)$r['LetzteSaison'] ?></td>
    <td class="num"><?= (int)$r['Rennen'] ?></td>
    <td class="num"><?= (int)$r['Siege'] ?></td>
    <td class="num"><?= (int)$r['Zweite'] ?></td>
    <td class="num"><?= (int)$r['Dritte'] ?></td>
    <td class="num"><strong><?= $punkte ?></strong></td>
    <td class="num"><?= number_format($r['ProR'], 2, ',', '.') ?></td>
    <td class="wrap text-nowrap">
        🏆 <?= (int)$r['Meistertitel'] ?>
        | 🥈 <?= (int)$r['Vizetitel'] ?>
        | 🥉 <?= (int)$r['DritteTitel'] ?>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>

<?php endif; ?>

</body>
</html>
