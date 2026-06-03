<?php
require_once __DIR__ . '/database.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

/**
 * Jahre holen
 */
$jahreRes = $mysqli->query("
    SELECT DISTINCT YY AS Jahr
    FROM rennzeiten
    ORDER BY Jahr DESC
");

if (!$jahreRes) {
    die("SQL Fehler (Jahre): " . $mysqli->error);
}

$jahre = [];
while ($j = $jahreRes->fetch_assoc()) {
    $jahre[] = (int)$j['Jahr'];
}

/**
 * Default Jahr
 */
$jahr = isset($_GET['jahr'])
    ? intval($_GET['jahr'])
    : ($jahre[0] ?? 0);

/**
 * Rennorte
 */
$orteRes = $mysqli->query("
    SELECT o.RoID, o.RoName
    FROM rennen r
    JOIN rennorte o ON r.RennOrtID = o.RoID
    WHERE YEAR(r.RennDatum) = $jahr
    GROUP BY o.RoID, o.RoName
    ORDER BY MIN(r.RennDatum)
");

if (!$orteRes) {
    die("SQL Fehler (Rennorte): " . $mysqli->error);
}

$orte = [];
while ($o = $orteRes->fetch_assoc()) {
    $orte[] = $o;
}

/**
 * Daten laden
 */
$sql = "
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
";

if ($jahr > 0) {
    $sql .= " WHERE z.YY = $jahr";
}

$res = $mysqli->query($sql);

if (!$res) {
    die("SQL Fehler (Daten): " . $mysqli->error);
}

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
            'daten' => []
        ];
    }

    $matrix[$fid]['daten'][$ort] = [
        'pos' => $row['Pos'],
        'punkte' => $row['Punkte']
    ];

    $matrix[$fid]['gesamt'] += $row['Punkte'];
}

/**
 * Sortierung
 */
uasort($matrix, function($a, $b) {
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

<h1>Gesamtwertung</h1>

<form method="GET" class="mb-3">

    <label class="form-label">Jahr auswählen</label>

    <select name="jahr" class="form-select" onchange="this.form.submit()">

        <?php foreach ($jahre as $j): ?>
            <option value="<?= $j ?>" <?= $jahr == $j ? 'selected' : '' ?>>
                <?= $j ?>
            </option>
        <?php endforeach; ?>

    </select>

</form>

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
        } elseif ($letzte !== null && $fahrer['gesamt'] == $letzte) {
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

                if ($d['pos'] == 1) $class = 'pos-1';
                elseif ($d['pos'] == 2) $class = 'pos-2';
                elseif ($d['pos'] == 3) $class = 'pos-3';

                echo "<div class='$class'>[" . $d['pos'] . "] " . $d['punkte'] . "</div>";

            } else {
                echo '-';
            }
            ?>
        </td>

    <?php endforeach; ?>

    <td><b><?= $fahrer['gesamt'] ?></b></td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</body>
</html>