<?php
require_once __DIR__ . '/database.php';
$navCurrent = 'personal_edit.php';

function esc($val) { return htmlspecialchars($val ?? '', ENT_QUOTES, 'UTF-8'); }

// Prüfen, ob gespeichert werden soll
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['ID'] ?? 0);
    $Aktiv = isset($_POST['Aktiv']) ? 1 : 0;
    $Vorname = $mysqli->real_escape_string($_POST['Vorname']);
    $Nachname = $mysqli->real_escape_string($_POST['Nachname']);
    $VID = intval($_POST['VID']);

    if ($id > 0) {
        // UPDATE
        $sql = "UPDATE personal SET Aktiv=$Aktiv, Vorname='$Vorname', Nachname='$Nachname', VID=$VID WHERE ID=$id";
    } else {
        // INSERT
        $sql = "INSERT INTO personal (Aktiv, Vorname, Nachname, VID, AnzMeister, AnzVizeMeister, AnzDritter) VALUES ($Aktiv, '$Vorname', '$Nachname', $VID, 0, 0, 0)";
    }
    if ($mysqli->query($sql)) {
        header("Location: personal_list.php");
        exit;
    } else {
        $fehlermeldung = "Fehler beim Speichern: " . $mysqli->error;
    }
}

// Falls Bearbeiten: Daten laden
$id = intval($_GET['id'] ?? 0);
if ($id > 0) {
    $res = $mysqli->query("SELECT * FROM personal WHERE ID=$id");
    $p = $res->fetch_assoc();
} else {
    // Leere Werte fürs Formular
    $p = ['ID'=>0,'Aktiv'=>1, 'Vorname'=>'', 'Nachname'=>'', 'VID'=>''];
}

// Vereine & Teams laden für Auswahlfelder
$vereine = $mysqli->query("SELECT VereinID, Name FROM vereine ORDER BY Name")->fetch_all(MYSQLI_ASSOC);
?>

<!doctype html>
<html lang="de">
<head>
  <meta charset="utf-8">
  <title>Fahrer <?= $id>0 ? 'bearbeiten' : 'anlegen' ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container mt-4">
<?php require __DIR__ . '/includes/nav.php'; ?>

  <h2>Fahrer <?= $id>0 ? 'bearbeiten' : 'anlegen' ?></h2>
  <?php if(isset($fehlermeldung)): ?>
    <div class="alert alert-danger"><?= esc($fehlermeldung) ?></div>
  <?php endif; ?>

  <form method="post">
    <input type="hidden" name="ID" value="<?= esc($p['ID']) ?>">
    <div class="form-check">
      <input type="checkbox" class="form-check-input" id="Aktiv" name="Aktiv" <?= $p['Aktiv'] ? 'checked' : '' ?>>
      <label class="form-check-label" for="Aktiv">Aktiv</label>
    </div>
    <div class="mb-3">
      <label class="form-label">Vorname</label>
      <input type="text" class="form-control" name="Vorname" value="<?= esc($p['Vorname']) ?>" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Nachname</label>
      <input type="text" class="form-control" name="Nachname" value="<?= esc($p['Nachname']) ?>" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Verein</label>
      <select class="form-select" name="VID" required>
        <option value="">Bitte wählen...</option>
        <?php foreach($vereine as $v): ?>
        <option value="<?= $v['VereinID'] ?>" <?= ($p['VID'] == $v['VereinID']) ? 'selected' : '' ?>>
            <?= esc($v['Name']) ?>
        </option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn btn-success">Speichern</button>
    <a href="personal_list.php" class="btn btn-secondary">Abbrechen</a>
  </form>
</body>
</html>
