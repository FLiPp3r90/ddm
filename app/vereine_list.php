<?php
require_once __DIR__ . '/database.php';
$navCurrent = 'vereine_list.php';

$res = $mysqli->query("
    SELECT *
    FROM vereine v
    ORDER BY Name
");

if (!$res) {
    die("SQL Fehler: " . $mysqli->error);
}
?>
<!doctype html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <title>Vereine verwalten</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="container mt-4">
<?php require __DIR__ . '/includes/nav.php'; ?>

<h1>Vereine verwalten</h1>

<a href="vereine_edit.php" class="btn btn-success mb-3">
    Neuen Verein anlegen
</a>

<table class="table table-striped table-bordered">
  <thead>
    <tr>
      <th>Name</th>
    </tr>
  </thead>

  <tbody>
  <?php while($row = $res->fetch_assoc()): ?>
    <tr>
      <td><?= htmlspecialchars($row['Name']) ?></td>
      <td>
        <a href="vereine_edit.php?id=<?= $row['VereinID'] ?>"
           class="btn btn-sm btn-primary">
           Bearbeiten
        </a>
      </td>
    </tr>
  <?php endwhile; ?>
  </tbody>
</table>

</body>
</html>