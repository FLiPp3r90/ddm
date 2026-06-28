<?php
require_once __DIR__ . '/../includes/admin_init.php';
require_once __DIR__ . '/../includes/vereine_helper.php';
$navCurrent = 'vereine_edit.php';

function esc($v): string
{
    return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}

function vereinNameExists(mysqli $mysqli, string $name, int $excludeId): bool
{
    $stmt = $mysqli->prepare('
        SELECT VereinID FROM vereine
        WHERE Name = ?
          AND VereinID <> ?
        LIMIT 1
    ');
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('si', $name, $excludeId);
    $stmt->execute();
    $exists = (bool)$stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $exists;
}

$id = intval($_GET['id'] ?? 0);
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id'] ?? 0);
    $name = trim((string)($_POST['Name'] ?? ''));
    $aktiv = isset($_POST['Aktiv']) ? 1 : 0;

    if ($name === '') {
        $error = 'Bitte einen Vereinsnamen eingeben.';
    } elseif (vereinNameExists($mysqli, $name, $id)) {
        $error = 'Ein Verein mit diesem Namen existiert bereits.';
    } elseif ($id > 0) {
        $stmt = $mysqli->prepare('UPDATE vereine SET Name = ?, Aktiv = ? WHERE VereinID = ?');
        if ($stmt) {
            $stmt->bind_param('sii', $name, $aktiv, $id);
            if ($stmt->execute()) {
                header('Location: vereine_list.php');
                exit;
            }
            if ($mysqli->errno === 1062) {
                $error = 'Ein Verein mit diesem Namen existiert bereits.';
            } else {
                $error = 'Fehler beim Speichern: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $error = 'Fehler beim Speichern: ' . $mysqli->error;
        }
    } else {
        $stmt = $mysqli->prepare('INSERT INTO vereine (Name, Aktiv) VALUES (?, ?)');
        if ($stmt) {
            $stmt->bind_param('si', $name, $aktiv);
            if ($stmt->execute()) {
                header('Location: vereine_list.php');
                exit;
            }
            if ($mysqli->errno === 1062) {
                $error = 'Ein Verein mit diesem Namen existiert bereits.';
            } else {
                $error = 'Fehler beim Speichern: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $error = 'Fehler beim Speichern: ' . $mysqli->error;
        }
    }

    $v = ['VereinID' => $id, 'Name' => $name, 'Aktiv' => $aktiv];
} else {
    $v = ['VereinID' => 0, 'Name' => '', 'Aktiv' => 1];

    if ($id > 0) {
        $stmt = $mysqli->prepare('SELECT VereinID, Name, Aktiv FROM vereine WHERE VereinID = ?');
        if (!$stmt) {
            die('SQL Fehler: ' . $mysqli->error);
        }
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) {
            die('Verein nicht gefunden');
        }

        $v = $row;
    }
}

$pageTitle = (int)$v['VereinID'] > 0 ? 'Verein bearbeiten' : 'Verein anlegen';
require __DIR__ . '/../includes/head.php';
?>
</head>
<body class="container mt-4 mb-5">
<?php require __DIR__ . '/../includes/nav-admin.php'; ?>

<h2 class="ddm-page-title"><?= (int)$v['VereinID'] > 0 ? 'Verein bearbeiten' : 'Verein anlegen' ?></h2>

<?php if ($error !== null): ?>
<div class="alert alert-danger"><?= esc($error) ?></div>
<?php endif; ?>

<form method="post">
    <input type="hidden" name="id" value="<?= (int)$v['VereinID'] ?>">

    <div class="form-check mb-3">
        <input type="checkbox" class="form-check-input" id="Aktiv" name="Aktiv" <?= !empty($v['Aktiv']) ? 'checked' : '' ?>>
        <label class="form-check-label" for="Aktiv">Aktiv</label>
    </div>

    <div class="mb-3">
        <label class="form-label">Name</label>
        <input type="text" class="form-control" name="Name" value="<?= esc($v['Name']) ?>" required>
    </div>

    <button type="submit" class="btn btn-success">Speichern</button>
    <a href="vereine_list.php" class="btn btn-secondary">Abbrechen</a>
</form>

</body>
</html>
