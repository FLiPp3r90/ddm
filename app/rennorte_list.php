<?php
$mysqli = new mysqli('127.0.0.1', 'mysql_user', 'mysql_password', 'usr_web30_1');
// Fahrer anzeigen
$res = $mysqli->query("SELECT * FROM rennorte r WHERE 1 ORDER BY RoName");
?>
<!doctype html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <title>Rennorte verwalten</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="container">
  <h1>Rennorte verwalten</h1>
  <table class="table table-striped table-bordered">
    <thead>
      <tr>
        <th>Name</th>
        <th>Ort</th>
        <th>Strasse</th>
        <th>PLZ</th>
        <th>Mail</th>
        <th>Ansprechpartner</th>
      </tr>
    </thead>
    <tbody>
    <?php while($row = $res->fetch_assoc()): ?>
    <tr>
      <td><?= htmlspecialchars($row['RoName']) ?></td>
      <td><?= htmlspecialchars($row['RoOrt']) ?></td>
      <td><?= htmlspecialchars($row['RoStrasse']) ?></td>
      <td><?= htmlspecialchars($row['RoPLZ']) ?></td>
      <td><?= htmlspecialchars($row['RoMail']) ?></td>
      <td><?= htmlspecialchars($row['RoAP']) ?></td>
      <td>
        <a href="rennorte_edit.php?id=<?= $row['ID'] ?>" class="btn btn-sm btn-primary">Bearbeiten</a>
      </td>
    </tr>
    <?php endwhile; ?>
    </tbody>
  </table>
  <a href="rennorte_edit.php" class="btn btn-success mb-3">Neuen Rennort anlegen</a>
</body>
</html>
