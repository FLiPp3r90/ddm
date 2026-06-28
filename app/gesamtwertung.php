<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/includes/gesamtwertung_scoring.php';

if (getenv('APP_ENV') === 'dev') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

$navCurrent = 'gesamtwertung.php';

$aktuellesJahr = (int)date('Y');

/**
 * Jahre aus Rennterminen (nicht aus rennzeiten.YY — die Spalte kann leer sein)
 */
$jahreRes = $mysqli->query('
    SELECT DISTINCT YEAR(RennDatum) AS Jahr
    FROM rennen
    WHERE RennDatum IS NOT NULL
    ORDER BY Jahr DESC
');

if (!$jahreRes) {
    die('SQL Fehler (Jahre): ' . $mysqli->error);
}

$jahre = [];
while ($j = $jahreRes->fetch_assoc()) {
    $jahre[] = (int)$j['Jahr'];
}

if (!in_array($aktuellesJahr, $jahre, true)) {
    array_unshift($jahre, $aktuellesJahr);
    rsort($jahre);
}

$jahr = isset($_GET['jahr'])
    ? (int)$_GET['jahr']
    : (in_array($aktuellesJahr, $jahre, true) ? $aktuellesJahr : ($jahre[0] ?? $aktuellesJahr));

/**
 * Rennorte
 */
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
$orteRes = $orteStmt->get_result();

$orte = $orteRes->fetch_all(MYSQLI_ASSOC);

/**
 * Daten laden — nur abgeschlossene Rennen (rennen.Beendet = 1)
 */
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

/**
 * Matrix bauen
 */
$matrix = [];

while ($row = $res->fetch_assoc()) {
    $fid = $row['FahrerID'];
    $ort = $row['RennOrtID'];

    if (!isset($matrix[$fid])) {
        $matrix[$fid] = [
            'name' => $row['Vorname'] . ' ' . $row['Nachname'],
            'gesamt' => 0,
            'daten' => [],
        ];
    }

    $matrix[$fid]['daten'][$ort] = [
        'pos' => $row['Pos'],
        'punkte' => $row['Punkte'],
    ];

    $matrix[$fid]['gesamt'] += $row['Punkte'];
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
?>
<?php
$pageTitle = 'Gesamtwertung ' . (int)$jahr;
require __DIR__ . '/includes/head.php';
?>
</head>
<body class="container mt-4 mb-5">

<?php require __DIR__ . '/includes/nav.php'; ?>

<h1 class="ddm-page-title">Gesamtwertung <?= (int)$jahr ?></h1>

<p class="text-muted mb-3">
    Es zählen nur Ergebnisse von Rennen, die unter
    <em>Ergebnisse → Rennen abschließen</em> als abgeschlossen markiert sind.
    Bei Punktgleichstand entscheidet die Summe der Platzierungen (niedriger ist besser).
    Fehlende Rennen zählen als virtuelle Platzierung <?= GESAMTWERTUNG_VIRTUAL_POS ?>.
</p>

<form method="GET" class="mb-3">
    <label class="form-label">Jahr auswählen</label>

    <select name="jahr" class="form-select" onchange="this.form.submit()">
        <?php foreach ($jahre as $j): ?>
            <option value="<?= $j ?>" <?= $jahr === $j ? 'selected' : '' ?>>
                <?= $j ?>
            </option>
        <?php endforeach; ?>
    </select>
</form>

<?php if ($orte === []): ?>
<div class="alert alert-info">Für <?= (int)$jahr ?> sind noch keine Rennen angelegt.</div>
<?php endif; ?>

<div class="ddm-table-wrap">
<div class="table-responsive">
<table class="table table-striped table-hover ddm-table mb-0">
<thead>
<tr>
    <th class="center">Platz</th>
    <th>Fahrer</th>

    <?php foreach ($orte as $o): ?>
        <th class="center"><?= htmlspecialchars($o['RoName']) ?></th>
    <?php endforeach; ?>

    <th class="num">Σ Plätze</th>
    <th class="num">Gesamt</th>
</tr>
</thead>

<tbody>
<?php if ($matrix === []): ?>
<tr>
    <td colspan="<?= 3 + count($orte) ?>" class="empty-row">
        Noch keine abgeschlossenen Rennen mit Ergebnissen für dieses Jahr.
    </td>
</tr>
<?php else: ?>
<?php
$platz = 1;
$letztePunkte = null;
$letztePlatzSum = null;
$offset = 0;
?>
<?php foreach ($matrix as $fahrer): ?>
<tr>
    <td class="center num">
        <?php
        if ($letztePunkte !== null && (
            $fahrer['gesamt'] < $letztePunkte
            || ($fahrer['gesamt'] === $letztePunkte && $fahrer['platz_sum'] > $letztePlatzSum)
        )) {
            $platz += 1 + $offset;
            $offset = 0;
        } elseif ($letztePunkte !== null
            && $fahrer['gesamt'] === $letztePunkte
            && $fahrer['platz_sum'] === $letztePlatzSum
        ) {
            $offset++;
        }

        echo $platz;
        $letztePunkte = $fahrer['gesamt'];
        $letztePlatzSum = $fahrer['platz_sum'];
        ?>
    </td>

    <td><?= htmlspecialchars($fahrer['name']) ?></td>

    <?php foreach ($orte as $o): ?>
        <td class="center">
            <?php
            $d = $fahrer['daten'][$o['RoID']] ?? null;

            if ($d) {
                $class = '';
                if ((int)$d['pos'] === 1) {
                    $class = 'pos-1';
                } elseif ((int)$d['pos'] === 2) {
                    $class = 'pos-2';
                } elseif ((int)$d['pos'] === 3) {
                    $class = 'pos-3';
                }

                echo '<div class="' . htmlspecialchars($class) . '">[' . (int)$d['pos'] . '] ' . (int)$d['punkte'] . '</div>';
            } else {
                echo '<div class="text-muted">[' . GESAMTWERTUNG_VIRTUAL_POS . ']</div>';
            }
            ?>
        </td>
    <?php endforeach; ?>

    <td class="num"><?= (int)$fahrer['platz_sum'] ?></td>
    <td class="num"><strong><?= (int)$fahrer['gesamt'] ?></strong></td>
</tr>
<?php endforeach; ?>
<?php endif; ?>
</tbody>
</table>
</div>
</div>

</body>
</html>
