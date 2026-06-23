<?php
require_once __DIR__ . '/database.php';
$navCurrent = 'rennorte_list.php';

$res = $mysqli->query("
    SELECT *
    FROM rennorte r
    ORDER BY RoName
");

if (!$res) {
    die("SQL Fehler: " . $mysqli->error);
}
?>

<!doctype html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <title>Rennorte verwalten</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="container mt-4">
<?php require __DIR__ . '/includes/nav.php'; ?>

<h1>Rennorte verwalten</h1>

<a href="rennorte_edit.php" class="btn btn-success mb-3">
    Neuen Rennort anlegen
</a>

<table class="table table-striped table-bordered">
  <thead>
    <tr>
      <th>Name</th>
      <th>Aktion</th>
    </tr>
  </thead>

  <tbody>
  <?php while($row = $res->fetch_assoc()): ?>
    <tr>
      <td><?= htmlspecialchars($row['RoName']) ?></td>

      <td>
        <a href="rennorte_edit.php?id=<?= $row['RoID'] ?>"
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