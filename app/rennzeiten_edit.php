<?php
require_once __DIR__ . '/database.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

/**
 * Rennen ID
 */
$rennID = intval($_GET['rennen'] ?? 0);

if ($rennID <= 0) {
    die("Kein Rennen gewählt.");
}

/**
 * Rennen Info
 */
$rennen = $mysqli->query("
    SELECT r.*, o.RoName
    FROM rennen r
    LEFT JOIN rennorte o ON o.RoID = r.RennOrtID
    WHERE r.RennID = $rennID
")->fetch_assoc();

/**
 * Fahrer laden
 */
$fahrer = $mysqli->query("
    SELECT ID, Vorname, Nachname
    FROM personal
    ORDER BY Nachname
");

/**
 * vorhandene Zeiten laden
 */
$zeitenRes = $mysqli->query("
    SELECT *
    FROM rennzeiten
    WHERE RennID = $rennID
");

$zeiten = [];
while ($z = $zeitenRes->fetch_assoc()) {
    $zeiten[$z['FahrerID']] = $z;
}

/**
 * Speichern
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach ($_POST['fahrer'] as $fahrerID => $data) {

        $fahrerID = intval($fahrerID);

        $zeit     = intval($data['Zeit'] ?? 0);
        $reifen   = intval($data['Reifen'] ?? 0);
        $pos      = intval($data['Pos'] ?? 0);
        $punkte   = intval($data['Punkte'] ?? 0);
        $ausfall  = isset($data['Ausfall']) ? 1 : 0;

        // Bruttozeit berechnen
        $gzeit = $zeit + ($reifen * 200);

        // prüfen ob existiert
        if (isset($zeiten[$fahrerID])) {

            $mysqli->query("
                UPDATE rennzeiten SET
                    Zeit = $zeit,
                    Reifen = $reifen,
                    Pos = $pos,
                    Punkte = $punkte,
                    Ausfall = $ausfall,
                    GZeit = $gzeit
                WHERE RennID = $rennID
                AND FahrerID = $fahrerID
            ");

        } else {

            $mysqli->query("
                INSERT INTO rennzeiten
                (RennID, FahrerID, Zeit, Reifen, Pos, Punkte, Ausfall, GZeit)
                VALUES
                ($rennID, $fahrerID, $zeit, $reifen, $pos, $punkte, $ausfall, $gzeit)
            ");
        }
    }

    header("Location: rennergebnis.php?rennen=$rennID");
    exit;
}

/**
 * Zeitformat helper
 */
function formatInput($wert) {
    return $wert ?? '';
}
?>

<!doctype html>
<html lang="de">
<head>
<meta charset="UTF-8">
<title>Rennzeiten bearbeiten</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

</head>

<body class="container mt-4">

<h1>🏁 Rennzeiten eingeben</h1>

<h4>
    <?= htmlspecialchars($rennen['RoName']) ?>
    (<?= date('d.m.Y', strtotime($rennen['RennDatum'])) ?>)
</h4>

<form method="post">

<table class="table table-bordered table-striped">

<thead>
<tr>
    <th>Fahrer</th>
    <th>Zeit (Netto)</th>
    <th>Reifen</th>
    <th>Pos</th>
    <th>Punkte</th>
    <th>Ausfall</th>
</tr>
</thead>

<tbody>

<?php while ($f = $fahrer->fetch_assoc()): ?>

<?php
$z = $zeiten[$f['ID']] ?? null;
?>

<tr>

<td>
    <?= htmlspecialchars($f['Vorname'] . ' ' . $f['Nachname']) ?>
</td>

<td>
    <input type="text"
           name="fahrer[<?= $f['ID'] ?>][Zeit]"
           value="<?= $z['Zeit'] ?? '' ?>"
           class="form-control">
</td>

<td>
    <input type="number"
           name="fahrer[<?= $f['ID'] ?>][Reifen]"
           value="<?= $z['Reifen'] ?? 0 ?>"
           class="form-control">
</td>

<td>
    <input type="number"
           name="fahrer[<?= $f['ID'] ?>][Pos]"
           value="<?= $z['Pos'] ?? 0 ?>"
           class="form-control">
</td>

<td>
    <input type="number"
           name="fahrer[<?= $f['ID'] ?>][Punkte]"
           value="<?= $z['Punkte'] ?? 0 ?>"
           class="form-control">
</td>

<td class="text-center">
    <input type="checkbox"
           name="fahrer[<?= $f['ID'] ?>][Ausfall]"
           <?= !empty($z['Ausfall']) ? 'checked' : '' ?>>
</td>

</tr>

<?php endwhile; ?>

</tbody>

</table>

<button class="btn btn-success">
    Speichern
</button>

<a href="rennen_list.php" class="btn btn-secondary">
    Zurück
</a>

</form>

</body>
</html>