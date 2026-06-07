<?php
require_once __DIR__ . '/database.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

$rennID = intval($_GET['rennen'] ?? 0);

if ($rennID <= 0) {
    die("Kein Rennen gewählt");
}

/**
 * Rennen laden
 */
$rennen = $mysqli->query("
    SELECT r.*, o.RoName
    FROM rennen r
    LEFT JOIN rennorte o ON o.RoID = r.RennOrtID
    WHERE r.RennID = $rennID
")->fetch_assoc();

if (!$rennen) {
    die("Rennen nicht gefunden");
}

$published = (int)($rennen['Published'] ?? 0);

/**
 * Fahrer
 */
$fahrer = $mysqli->query("
    SELECT ID, Vorname, Nachname
    FROM personal
    ORDER BY Nachname
")->fetch_all(MYSQLI_ASSOC);

/**
 * SPEICHERN
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if ($published == 1) {
        die("Ergebnisse sind veröffentlicht und gesperrt.");
    }

    $rennID = intval($_POST['rennID']);

    foreach ($_POST['fahrer'] as $i => $fahrerID) {

        $fahrerID = intval($fahrerID);
        if ($fahrerID <= 0) continue;

        $zeit   = intval($_POST['zeit'][$i] ?? 0);
        $reifen = intval($_POST['reifen'][$i] ?? 0);
        $pos    = intval($_POST['pos'][$i] ?? 0);
        $punkte = intval($_POST['punkte'][$i] ?? 0);
        $ausfall = isset($_POST['ausfall'][$i]) ? 1 : 0;

        $gzeit = $zeit + ($reifen * 200);

        $mysqli->query("
            INSERT INTO rennzeiten
            (RennID, FahrerID, Zeit, Reifen, Pos, Punkte, Ausfall, GZeit)
            VALUES
            ($rennID, $fahrerID, $zeit, $reifen, $pos, $punkte, $ausfall, $gzeit)
        ");
    }

    header("Location: rennergebnis.php?rennen=$rennID");
    exit;
}
?>

<!doctype html>
<html lang="de">
<head>
<meta charset="UTF-8">
<title>Rennzeiten Eingabe</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<script>
function addRow() {

    const container = document.getElementById('rows');
    const template = document.querySelector('.row-template');

    const clone = template.cloneNode(true);
    clone.style.display = 'flex';
    clone.classList.remove('row-template');

    clone.querySelectorAll('input, select').forEach(el => {
        if (el.type === 'checkbox') {
            el.checked = false;
        } else {
            el.value = '';
        }
    });

    container.appendChild(clone);
    clone.querySelector('select').focus();
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && e.target.classList.contains('auto-next')) {
        e.preventDefault();
        addRow();
    }
});
</script>

</head>

<body class="container mt-4">

<h1>🏁 Rennzeiten erfassen</h1>

<h4>
    <?= htmlspecialchars($rennen['RoName']) ?>
    (<?= date('d.m.Y', strtotime($rennen['RennDatum'])) ?>)
</h4>

<?php if ($published): ?>
<div class="alert alert-danger">
    Dieses Rennen ist veröffentlicht und gesperrt.
</div>
<?php endif; ?>

<form method="post">

<input type="hidden" name="rennID" value="<?= $rennID ?>">

<div id="rows">

    <div class="row row-template mb-2" style="display:none">

        <div class="col-md-3">
            <select name="fahrer[]" class="form-select auto-next">
                <option value="">Fahrer wählen</option>
                <?php foreach ($fahrer as $f): ?>
                    <option value="<?= $f['ID'] ?>">
                        <?= htmlspecialchars($f['Nachname'] . ' ' . $f['Vorname']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-2">
            <input type="text" name="zeit[]" class="form-control auto-next" placeholder="022221">
        </div>

        <div class="col-md-2">
            <input type="number" name="reifen[]" class="form-control" placeholder="Reifen">
        </div>

        <div class="col-md-1">
            <input type="number" name="pos[]" class="form-control" placeholder="Pos">
        </div>

        <div class="col-md-2">
            <input type="number" name="punkte[]" class="form-control" placeholder="Punkte">
        </div>

        <div class="col-md-1 text-center">
            <input type="checkbox" name="ausfall[]">
        </div>

    </div>

</div>

<?php if (!$published): ?>

<button type="button" class="btn btn-primary mt-3" onclick="addRow()">
    + Fahrer hinzufügen
</button>

<button type="submit" class="btn btn-success mt-3">
    Speichern
</button>

<?php endif; ?>

<a href="rennen_list.php" class="btn btn-secondary mt-3">
    Zurück
</a>

</form>

<script>
addRow();
</script>

</body>
</html>