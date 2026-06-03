<?php
require_once __DIR__ . '/database.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

function esc($v) {
    return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}

$error = null;

/**
 * ID holen
 */
$id = intval($_GET['id'] ?? ($_POST['id'] ?? 0));

/**
 * SPEICHERN
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id = intval($_POST['id'] ?? 0);

    $RennOrtID = intval($_POST['RennOrtID'] ?? 0);
    $RennDatum = $mysqli->real_escape_string($_POST['RennDatum'] ?? '');
    $RennZeit  = $mysqli->real_escape_string($_POST['RennZeit'] ?? '');
    $Aktiv     = isset($_POST['Aktiv']) ? 1 : 0;

    if ($RennOrtID <= 0 || $RennDatum === '') {
        $error = "Bitte Rennort und Datum ausfüllen";
    } else {

        if ($id > 0) {

            $sql = "
                UPDATE rennen SET
                    RennOrtID = $RennOrtID,
                    RennDatum = '$RennDatum',
                    RennZeit = '$RennZeit',
                    Aktiv = $Aktiv
                WHERE RennID = $id
            ";

        } else {

            $sql = "
                INSERT INTO rennen
                (RennOrtID, RennDatum, RennZeit, Aktiv)
                VALUES
                ($RennOrtID, '$RennDatum', '$RennZeit', $Aktiv)
            ";
        }

        if ($mysqli->query($sql)) {
            header("Location: rennen_list.php");
            exit;
        } else {
            $error = $mysqli->error;
        }
    }
}

/**
 * LADEN
 */
$data = [
    'RennID' => 0,
    'RennOrtID' => 0,
    'RennDatum' => '',
    'RennZeit' => '',
    'Aktiv' => 1
];

if ($id > 0) {

    $res = $mysqli->query("SELECT * FROM rennen WHERE RennID = $id");

    if (!$res) {
        die("SQL Fehler: " . $mysqli->error);
    }

    $row = $res->fetch_assoc();

    if (!$row) {
        die("Rennen nicht gefunden");
    }

    $data = $row;
}

/**
 * Rennorte für Dropdown
 */
$orteRes = $mysqli->query("
    SELECT RoID, RoName
    FROM rennorte
    ORDER BY RoName
");

if (!$orteRes) {
    die("SQL Fehler (Rennorte): " . $mysqli->error);
}

$orte = [];
while ($o = $orteRes->fetch_assoc()) {
    $orte[] = $o;
}
?>

<!doctype html>
<html lang="de">
<head>
  <meta charset="utf-8">
  <title>Rennen <?= $id > 0 ? 'bearbeiten' : 'anlegen' ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container mt-4">

<h2>Rennen <?= $id > 0 ? 'bearbeiten' : 'anlegen' ?></h2>

<?php if ($error): ?>
<div class="alert alert-danger">
    <?= esc($error) ?>
</div>
<?php endif; ?>

<form method="post">

<input type="hidden" name="id" value="<?= $data['RennID'] ?>">

<!-- Rennort -->
<div class="mb-3">
    <label class="form-label">Rennort</label>
    <select name="RennOrtID" class="form-select" required>
        <option value="">Bitte wählen</option>
        <?php foreach ($orte as $o): ?>
            <option value="<?= $o['RoID'] ?>"
                <?= $data['RennOrtID'] == $o['RoID'] ? 'selected' : '' ?>>
                <?= esc($o['RoName']) ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>

<!-- Datum -->
<div class="mb-3">
    <label class="form-label">Datum</label>
    <input type="date"
           name="RennDatum"
           class="form-control"
           value="<?= esc($data['RennDatum']) ?>"
           required>
</div>

<!-- Zeit -->
<div class="mb-3">
    <label class="form-label">Zeit</label>
    <input type="time"
           name="RennZeit"
           class="form-control"
           value="<?= esc($data['RennZeit']) ?>">
</div>

<!-- Aktiv -->
<div class="form-check mb-3">
    <input type="checkbox"
           name="Aktiv"
           class="form-check-input"
           <?= $data['Aktiv'] ? 'checked' : '' ?>>
    <label class="form-check-label">Aktiv</label>
</div>

<button class="btn btn-success">Speichern</button>
<a href="rennen_list.php" class="btn btn-secondary">Abbrechen</a>

</form>

</body>
</html>