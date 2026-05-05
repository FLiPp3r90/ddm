<?php
$mysqli = new mysqli('127.0.0.1', 'mysql_user', 'mysql_password', 'usr_web30_1');
// Fahrer anzeigen
$res = $mysqli->query("SELECT p.ID, p.Vorname, p.Nachname, v.VereinName, p.Aktiv, t.TeamName 
                       FROM personal p
                       LEFT JOIN vereine v ON p.VID = v.VereinID
                       LEFT JOIN rennteams t ON p.Rennteam = t.TeamID
                       ORDER BY p.Nachname, p.Vorname");
?>
<!doctype html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <title>Fahrer verwalten</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="container">
  <h1>Fahrer verwalten</h1>
  <table class="table table-striped table-bordered">
    <thead>
      <tr>
        <th>Vorname</th>
        <th>Nachname</th>
        <th>Verein</th>
        <th>Rennteam</th>
        <th>Aktiv</th>
        <th>Aktion</th>
      </tr>
    </thead>
    <tbody>
    <?php while($row = $res->fetch_assoc()): ?>
    <tr>
      <td><?= htmlspecialchars($row['Vorname']) ?></td>
      <td><?= htmlspecialchars($row['Nachname']) ?></td>
      <td><?= htmlspecialchars($row['VereinName']) ?></td>
      <td><?= htmlspecialchars($row['TeamName']) ?></td>
      <td><?= $row['Aktiv'] ? 'Ja' : 'Nein' ?></td>
      <td>
        <a href="personal_edit.php?id=<?= $row['ID'] ?>" class="btn btn-sm btn-primary">Bearbeiten</a>
      </td>
    </tr>
    <?php endwhile; ?>
    </tbody>
  </table>
  <a href="personal_edit.php" class="btn btn-success mb-3">Neuen Fahrer anlegen</a>
</body>
</html>
