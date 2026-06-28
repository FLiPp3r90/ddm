<?php
require_once __DIR__ . '/../includes/admin_init.php';
require_once __DIR__ . '/../includes/vereine_helper.php';
$navCurrent = 'personal_edit.php';

function esc($val) { return htmlspecialchars($val ?? '', ENT_QUOTES, 'UTF-8'); }

function personalExistsForTeam(mysqli $mysqli, string $vorname, string $nachname, int $vid, int $excludeId): bool
{
    $stmt = $mysqli->prepare('
        SELECT ID FROM personal
        WHERE Vorname = ? AND Nachname = ? AND VID = ?
          AND ID <> ?
        LIMIT 1
    ');
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('ssii', $vorname, $nachname, $vid, $excludeId);
    $stmt->execute();
    $exists = (bool)$stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $exists;
}

$id = intval($_GET['id'] ?? 0);
$fehlermeldung = null;
$originalVid = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['ID'] ?? 0);
    $originalVid = intval($_POST['OriginalVID'] ?? 0);
    $Aktiv = isset($_POST['Aktiv']) ? 1 : 0;
    $Vorname = trim((string)($_POST['Vorname'] ?? ''));
    $Nachname = trim((string)($_POST['Nachname'] ?? ''));
    $VID = intval($_POST['VID'] ?? 0);

    if ($Vorname === '' || $Nachname === '' || $VID <= 0) {
        $fehlermeldung = 'Bitte Vorname, Nachname und Verein ausfüllen.';
    } elseif (!vereinIsAssignable($mysqli, $VID, $originalVid)) {
        $fehlermeldung = 'Das gewählte Rennteam ist nicht aktiv.';
    } elseif (personalExistsForTeam($mysqli, $Vorname, $Nachname, $VID, $id)) {
        $fehlermeldung = 'Ein Fahrer mit diesem Namen existiert bereits bei diesem Verein.';
    } elseif ($id > 0) {
        $stmt = $mysqli->prepare('UPDATE personal SET Aktiv = ?, Vorname = ?, Nachname = ?, VID = ? WHERE ID = ?');
        if ($stmt) {
            $stmt->bind_param('issii', $Aktiv, $Vorname, $Nachname, $VID, $id);
            if ($stmt->execute()) {
                header('Location: personal_list.php');
                exit;
            }
            if ($mysqli->errno === 1062) {
                $fehlermeldung = 'Ein Fahrer mit diesem Namen existiert bereits bei diesem Verein.';
            } else {
                $fehlermeldung = 'Fehler beim Speichern: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $fehlermeldung = 'Fehler beim Speichern: ' . $mysqli->error;
        }
    } else {
        $stmt = $mysqli->prepare('INSERT INTO personal (Aktiv, Vorname, Nachname, VID) VALUES (?, ?, ?, ?)');
        if ($stmt) {
            $stmt->bind_param('issi', $Aktiv, $Vorname, $Nachname, $VID);
            if ($stmt->execute()) {
                header('Location: personal_list.php');
                exit;
            }
            if ($mysqli->errno === 1062) {
                $fehlermeldung = 'Ein Fahrer mit diesem Namen existiert bereits bei diesem Verein.';
            } else {
                $fehlermeldung = 'Fehler beim Speichern: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $fehlermeldung = 'Fehler beim Speichern: ' . $mysqli->error;
        }
    }

    $p = [
        'ID' => $id,
        'Aktiv' => $Aktiv,
        'Vorname' => $Vorname,
        'Nachname' => $Nachname,
        'VID' => $VID,
    ];
} elseif ($id > 0) {
    $res = $mysqli->query("SELECT * FROM personal WHERE ID=$id");
    $p = $res ? $res->fetch_assoc() : null;
    if ($p === null) {
        http_response_code(404);
        exit('Fahrer nicht gefunden.');
    }
} else {
    $p = ['ID' => 0, 'Aktiv' => 1, 'Vorname' => '', 'Nachname' => '', 'VID' => ''];
}

$currentVid = (int)($p['VID'] ?? 0);
$vereine = vereineSelectableForPersonal($mysqli, $currentVid);

$pageTitle = 'Fahrer ' . ($id > 0 ? 'bearbeiten' : 'anlegen');
require __DIR__ . '/../includes/head.php';
?>
</head>
<body class="container mt-4 mb-5">
<?php require __DIR__ . '/../includes/nav-admin.php'; ?>

  <h2 class="ddm-page-title">Fahrer <?= $id > 0 ? 'bearbeiten' : 'anlegen' ?></h2>
  <?php if ($fehlermeldung !== null): ?>
    <div class="alert alert-danger"><?= esc($fehlermeldung) ?></div>
  <?php endif; ?>

  <form method="post">
    <input type="hidden" name="ID" value="<?= esc($p['ID']) ?>">
    <input type="hidden" name="OriginalVID" value="<?= (int)$currentVid ?>">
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
        <?php foreach ($vereine as $v): ?>
        <?php $inactive = (int)($v['Aktiv'] ?? 1) !== 1; ?>
        <option value="<?= (int)$v['VereinID'] ?>" <?= (int)$p['VID'] === (int)$v['VereinID'] ? 'selected' : '' ?>>
            <?= esc($v['Name']) ?><?= $inactive ? ' (inaktiv)' : '' ?>
        </option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn btn-success">Speichern</button>
    <a href="personal_list.php" class="btn btn-secondary">Abbrechen</a>
  </form>
</body>
</html>
