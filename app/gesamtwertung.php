<?php
require_once __DIR__ . '/database.php';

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

uasort($matrix, static function (array $a, array $b): int {
    return $b['gesamt'] <=> $a['gesamt'];
});
?>
<!doctype html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <title>Gesamtwertung</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    td { white-space: nowrap; }

    .pos-1 {
        background: gold !important;
        font-weight: bold;
    }

    .pos-2 {
        background: silver !important;
        font-weight: bold;
    }

    .pos-3 {
        background: #cd7f32 !important;
        color: white;
        font-weight: bold;
    }
  </style>
</head>

<body class="container mt-4">

<?php require __DIR__ . '/includes/nav.php'; ?>

<h1>Gesamtwertung <?= (int)$jahr ?></h1>

<p class="text-muted mb-3">
    Es zählen nur Ergebnisse von Rennen, die unter
    <em>Ergebnisse → Rennen abschließen</em> als abgeschlossen markiert sind.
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

<table class="table table-bordered table-striped">
<thead>
<tr>
    <th>Platz</th>
    <th>Fahrer</th>

    <?php foreach ($orte as $o): ?>
        <th><?= htmlspecialchars($o['RoName']) ?></th>
    <?php endforeach; ?>

    <th>Gesamt</th>
</tr>
</thead>

<tbody>
<?php if ($matrix === []): ?>
<tr>
    <td colspan="<?= 3 + count($orte) ?>" class="text-muted">
        Noch keine abgeschlossenen Rennen mit Ergebnissen für dieses Jahr.
    </td>
</tr>
<?php else: ?>
<?php
$platz = 1;
$letzte = null;
$offset = 0;
?>
<?php foreach ($matrix as $fahrer): ?>
<tr>
    <td>
        <?php
        if ($letzte !== null && $fahrer['gesamt'] < $letzte) {
            $platz += 1 + $offset;
            $offset = 0;
        } elseif ($letzte !== null && $fahrer['gesamt'] === $letzte) {
            $offset++;
        }

        echo $platz;
        $letzte = $fahrer['gesamt'];
        ?>
    </td>

    <td><?= htmlspecialchars($fahrer['name']) ?></td>

    <?php foreach ($orte as $o): ?>
        <td>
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
                echo '-';
            }
            ?>
        </td>
    <?php endforeach; ?>

    <td><b><?= (int)$fahrer['gesamt'] ?></b></td>
</tr>
<?php endforeach; ?>
<?php endif; ?>
</tbody>
</table>

</body>
</html>
