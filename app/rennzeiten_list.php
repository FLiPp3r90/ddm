<?php
require_once __DIR__ . '/database.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

function formatZeit($wert)
{
    $wert = str_pad($wert, 6, '0', STR_PAD_LEFT);

    $min = substr($wert, 0, 2);
    $sec = substr($wert, 2, 2);
    $cs  = substr($wert, 4, 2);

    return $min . ':' . $sec . ',' . $cs;
}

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
 * Rennen laden
 */
$rennen = [];
$res = $mysqli->query("
    SELECT
        r.RennID,
        r.RennDatum,
        o.RoName
    FROM rennen r
    JOIN rennorte o ON o.RoID = r.RennOrtID
    WHERE YEAR(r.RennDatum) = $jahr
    ORDER BY r.RennDatum
");

while ($row = $res->fetch_assoc()) {
    $rennen[] = $row;
}

/**
 * aktuelles Rennen
 */
$rennID = $_GET['rennen'] ?? 0;

if (!$rennID && count($rennen) > 0) {
    $rennID = $rennen[0]['RennID'];
}

/**
 * Renninfo
 */
$rennenInfo = null;

if ($rennID) {
    $res = $mysqli->query("
        SELECT
            r.RennDatum,
            o.RoName,
            COUNT(z.DatenID) AS Starter
        FROM rennen r
        JOIN rennorte o ON o.RoID = r.RennOrtID
        LEFT JOIN rennzeiten z ON z.RennID = r.RennID
        WHERE r.RennID = $rennID
        GROUP BY r.RennID
    ");

    $rennenInfo = $res->fetch_assoc();
}

/**
 * Ergebnisse
 */
$ergebnisse = [];

if ($rennID) {

    $res = $mysqli->query("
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
        LEFT JOIN vereine v ON v.VereinID = p.VID
        WHERE z.RennID = $rennID
        ORDER BY z.Pos
    ");

    while ($row = $res->fetch_assoc()) {
        $ergebnisse[] = $row;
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
.pos1 { background: gold; font-weight: bold; }
.pos2 { background: silver; font-weight: bold; }
.pos3 { background: #cd7f32; color: white; font-weight: bold; }
</style>
</head>

<body class="container mt-4">

<h1>Rennergebnisse</h1>

<form method="get" class="row mb-4">

<div class="col-md-3">
    <label>Jahr</label>
    <select name="jahr" class="form-select" onchange="this.form.submit()">
        <?php foreach ($jahre as $j): ?>
            <option value="<?= $j ?>" <?= $jahr == $j ? 'selected' : '' ?>>
                <?= $j ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>

<div class="col-md-6">
    <label>Rennen</label>
    <select name="rennen" class="form-select" onchange="this.form.submit()">
        <?php foreach ($rennen as $r): ?>
            <option value="<?= $r['RennID'] ?>" <?= $rennID == $r['RennID'] ? 'selected' : '' ?>>
                <?= date('d.m.Y', strtotime($r['RennDatum'])) ?>
                - <?= htmlspecialchars($r['RoName']) ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>

</form>

<?php if ($rennenInfo): ?>
<div class="card mb-3">
    <div class="card-body">
        <h4><?= htmlspecialchars($rennenInfo['RoName']) ?></h4>
        <div><?= date('d.m.Y', strtotime($rennenInfo['RennDatum'])) ?></div>
        <div>Starter: <?= $rennenInfo['Starter'] ?></div>
    </div>
</div>
<?php endif; ?>

<table class="table table-bordered table-striped">

<thead>
<tr>
    <th>Pos</th>
    <th>Fahrer</th>
    <th>Team</th>
    <th>Punkte</th>
    <th>Nettozeit</th>
    <th>Reifen (Strafe)</th>
    <th>Endzeit</th>
</tr>
</thead>

<tbody>

<?php foreach ($ergebnisse as $row): ?>

<?php
$class = '';
if ($row['Pos'] == 1) $class = 'pos1';
elseif ($row['Pos'] == 2) $class = 'pos2';
elseif ($row['Pos'] == 3) $class = 'pos3';

$strafe = $row['Reifen'] * 2;
?>

<tr class="<?= $class ?>">

<td><?= $row['Pos'] ?></td>

<td><?= htmlspecialchars($row['Vorname'] . ' ' . $row['Nachname']) ?></td>

<td><?= htmlspecialchars($row['Team'] ?? '-') ?></td>

<td><?= $row['Punkte'] ?></td>

<td><?= $row['Ausfall'] ? 'DNF' : formatZeit($row['Zeit']) ?></td>

<td><?= $row['Reifen'] ?> (<?= $strafe ?>s)</td>

<td><?= $row['Ausfall'] ? 'DNF' : formatZeit($row['GZeit']) ?></td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</body>
</html>