<?php
require_once __DIR__ . '/database.php';
$navCurrent = 'rennorte_edit.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

function esc($v) {
    return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}

$error = null;
$id = intval($_GET['id'] ?? ($_POST['id'] ?? 0));

/**
 * SPEICHERN
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id = intval($_POST['id'] ?? 0);
    $name = $mysqli->real_escape_string($_POST['RoName'] ?? '');

    if ($name === '') {
        $error = "Name darf nicht leer sein";
    } else {

        if ($id > 0) {

            $sql = "
                UPDATE rennorte
                SET RoName = '$name'
                WHERE RoID = $id
            ";

        } else {

            $sql = "
                INSERT INTO rennorte (RoName)
                VALUES ('$name')
            ";
        }

        if (!$error && $mysqli->query($sql)) {
            header("Location: rennorte_list.php");
            exit;
        } elseif (!$error) {
            $error = $mysqli->error;
        }
    }
}

/**
 * LADEN
 */
$v = [
    'RoID' => 0,
    'RoName' => ''
];

if ($id > 0) {

    $res = $mysqli->query("SELECT * FROM rennorte WHERE RoID = $id");

    if (!$res) {
        die("SQL Fehler: " . $mysqli->error);
    }

    $row = $res->fetch_assoc();

    if (!$row) {
        die("Rennort nicht gefunden");
    }

    $v = $row;
}
?>

<!doctype html>
<html lang="de">
<head>
  <meta charset="utf-8">
  <title>Rennort <?= $id > 0 ? 'bearbeiten' : 'anlegen' ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container mt-4">
<?php require __DIR__ . '/includes/nav.php'; ?>

<h2>Rennort <?= $id > 0 ? 'bearbeiten' : 'anlegen' ?></h2>

<?php if ($error): ?>
<div class="alert alert-danger">
    <?= esc($error) ?>
</div>
<?php endif; ?>

<form method="post">

<input type="hidden" name="id" value="<?= $v['RoID'] ?>">

<div class="mb-3">
    <label class="form-label">Name</label>
    <input type="text"
           class="form-control"
           name="RoName"
           value="<?= esc($v['RoName']) ?>"
           required>
</div>

<button class="btn btn-success">Speichern</button>
<a href="rennorte_list.php" class="btn btn-secondary">Abbrechen</a>

</form>

</body>
</html>