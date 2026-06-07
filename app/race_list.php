<?php
require_once __DIR__ . '/database.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

/**
 * Jahre laden
 */
$jahre = [];

$res = $mysqli->query("
    SELECT DISTINCT YEAR(RennDatum) AS Jahr
    FROM rennen
    ORDER BY Jahr DESC
");

while ($row = $res->fetch_assoc()) {
    $jahre[] = $row['Jahr'];
}

$jahr = isset($_GET['jahr'])
    ? intval($_GET['jahr'])
    : ($jahre[0] ?? date('Y'));

/**
 * Rennen des Jahres laden
 */
$rennen = [];

$res = $mysqli->query("
    SELECT
        r.RennID,
        r.RennDatum,
        o.RoName
    FROM rennen r
    JOIN rennorte o
        ON o.RoID = r.RennOrtID
    WHERE YEAR(r.RennDatum) = $jahr
    ORDER BY r.RennDatum
");

while ($row = $res->fetch_assoc()) {
    $rennen[] = $row;
}

/**
 * RennID bestimmen
 */
$rennID = isset($_GET['rennen'])
    ? intval($_GET['rennen'])
    : 0;

if ($rennID == 0 && count($rennen) > 0) {
    $rennID = $rennen[0]['RennID'];
}

/**
 * Renninfos laden
 */
$rennenInfo = null;

if ($rennID > 0) {

    $sql = "
        SELECT
            r.RennID,
            r.RennDatum,
            o.RoName,
            COUNT(z.DatenID) AS Starter
        FROM rennen r
        JOIN rennorte o
            ON o.RoID = r.RennOrtID
        LEFT JOIN rennzeiten z
            ON z.RennID = r.RennID
        WHERE r.RennID = $rennID
        GROUP BY
            r.RennID,
            r.RennDatum,
            o.RoName
    ";

    $res = $mysqli->query($sql);

    if ($res) {
        $rennenInfo = $res->fetch_assoc();
    }
}

/**
 * Ergebnisliste laden
 */
$ergebnisse = [];

if ($rennID > 0) {

    $sql = "
        SELECT
            z.Pos,
            p.Vorname,
            p.Nachname,
            v.Name,
            z.Punkte,
            z.Zeit,
            z.Ausfall
        FROM rennzeiten z

        JOIN personal p
            ON p.ID = z.FahrerID

        LEFT JOIN vereine v
            ON v.VereinID = p.VID

        WHERE z.RennID = $rennID

        ORDER BY z.Pos
    ";

    $res = $mysqli->query($sql);

    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $ergebnisse[] = $row;
        }
    }
}
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="UTF-8">
<title>Rennergebnisse</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
    .pos1 {
        background-color: gold;
        font-weight: bold;
    }

    .pos2 {
        background-color: silver;
        font-weight: bold;
    }

    .pos3 {
        background-color: #cd7f32;
        color: white;
        font-weight: bold;
    }
</style>

</head>
<body class="container mt-4">

<h1>Rennergebnisse</h1>

<form method="get" class="row mb-4">

    <div class="col-md-3">
        <label class="form-label">Jahr</label>

        <select
            name="jahr"
            class="form-select"
            onchange="this.form.submit()">

            <?php foreach ($jahre as $j): ?>
                <option
                    value="<?= $j ?>"
                    <?= $jahr == $j ? 'selected' : '' ?>>
                    <?= $j ?>
                </option>
            <?php endforeach; ?>

        </select>
    </div>

    <div class="col-md-6">
        <label class="form-label">Rennen</label>

        <select
            name="rennen"
            class="form-select"
            onchange="this.form.submit()">

            <?php foreach ($rennen as $r): ?>

                <option
                    value="<?= $r['RennID'] ?>"
                    <?= $rennID == $r['RennID'] ? 'selected' : '' ?>>

                    <?= date('d.m.Y', strtotime($r['RennDatum'])) ?>
                    -
                    <?= htmlspecialchars($r['RoName']) ?>

                </option>

            <?php endforeach; ?>

        </select>
    </div>

</form>

<?php if ($rennenInfo): ?>

<div class="card mb-4">
    <div class="card-body">

        <h4><?= htmlspecialchars($rennenInfo['RoName']) ?></h4>

        <p class="mb-1">
            <strong>Datum:</strong>
            <?= date('d.m.Y', strtotime($rennenInfo['RennDatum'])) ?>
        </p>

        <p class="mb-0">
            <strong>Starter:</strong>
            <?= $rennenInfo['Starter'] ?>
        </p>

    </div>
</div>

<?php endif; ?>

<table class="table table-striped table-bordered">

<thead>
<tr>
    <th>Pos</th>
    <th>Fahrer</th>
    <th>Team</th>
    <th>Punkte</th>
    <th>Zeit</th>
</tr>
</thead>

<tbody>

<?php foreach ($ergebnisse as $row): ?>

<?php

$class = '';

if ($row['Pos'] == 1) {
    $class = 'pos1';
} elseif ($row['Pos'] == 2) {
    $class = 'pos2';
} elseif ($row['Pos'] == 3) {
    $class = 'pos3';
}

?>

<tr class="<?= $class ?>">

    <td><?= $row['Pos'] ?></td>

    <td>
        <?= htmlspecialchars(
            $row['Vorname'] . ' ' . $row['Nachname']
        ) ?>
    </td>

    <td>
        <?= htmlspecialchars($row['Name'] ?? '-') ?>
    </td>

    <td><?= $row['Punkte'] ?></td>

    <td>
        <?php
        if ($row['Ausfall']) {
            echo 'DNF';
        } else {
            echo htmlspecialchars($row['Zeit']);
        }
        ?>
    </td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

<p>
    <a href="index.php" class="btn btn-secondary">
        Zurück
    </a>
</p>

</body>
</html>