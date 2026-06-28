<?php
require_once __DIR__ . '/../includes/admin_init.php';
$navCurrent = 'vereine_edit.php';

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

    $name = $mysqli->real_escape_string($_POST['Name'] ?? '');

    if ($id > 0) {

        $sql = "
            UPDATE vereine
            SET Name = '$name'
            WHERE VereinID = $id
        ";

    } else {

        $sql = "
            INSERT INTO vereine (Name)
            VALUES ('$name')
        ";
    }

    if ($mysqli->query($sql)) {
        header("Location: vereine_list.php");
        exit;
    } else {
        $error = $mysqli->error;
    }
}

/**
 * LADEN
 */
$v = [
    'VereinID' => 0,
    'Name' => ''
];

if ($id > 0) {

    $res = $mysqli->query("SELECT * FROM vereine WHERE VereinID = $id");

    if (!$res) {
        die("SQL Fehler: " . $mysqli->error);
    }

    $row = $res->fetch_assoc();

    if (!$row) {
        die("Verein nicht gefunden");
    }

    $v = $row;
}

$pageTitle = $id > 0 ? 'Verein bearbeiten' : 'Verein anlegen';
require __DIR__ . '/../includes/head.php';
?>
</head>
<body class="container mt-4 mb-5">
<?php require __DIR__ . '/../includes/nav-admin.php'; ?>

<h2 class="ddm-page-title"><?= $id > 0 ? 'Verein bearbeiten' : 'Verein anlegen' ?></h2>

<?php if ($error): ?>
<div class="alert alert-danger">
    <?= esc($error) ?>
</div>
<?php endif; ?>

<form method="post">

<input type="hidden" name="id" value="<?= $v['VereinID'] ?>">

<div class="mb-3">
    <label class="form-label">Name</label>
    <input type="text"
           class="form-control"
           name="Name"
           value="<?= esc($v['Name']) ?>"
           required>
</div>

<button class="btn btn-success">Speichern</button>
<a href="vereine_list.php" class="btn btn-secondary">Abbrechen</a>

</form>

</body>
</html>