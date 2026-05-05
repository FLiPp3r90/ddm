<?php
// Verbindung zur DB
$mysqli = new mysqli('localhost', 'benutzer', 'passwort', 'usr_web30_1');
$res = $mysqli->query("SELECT * FROM rennzeiten ORDER BY DatenID DESC LIMIT 50");
?>
<!doctype html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <title>Rennzeiten verwalten</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="container">
  <h1>Rennzeiten verwalten</h1>
  <table class="table table-striped">
    <thead>
      <tr>
        <th>DatenID</th>
        <th>VereinID</th>
        <th>RennID</th>
        <th>FahrerID</th>
        <!-- ... weitere Spalten ... -->
        <th>Aktion</th>
      </tr>
    </thead>
    <tbody>
    <?php while($row = $res->fetch_assoc()): ?>
    <tr>
        <td><?= $row['DatenID'] ?></td>
        <td><?= $row['VereinID'] ?></td>
        <td><?= $row['RennID'] ?></td>
        <td><?= $row['FahrerID'] ?></td>
        <!-- ... -->
        <td>
          <a href="rennzeiten_edit.php?id=<?= $row['DatenID'] ?>" class="btn btn-sm btn-primary">Bearbeiten</a>
        </td>
    </tr>
    <?php endwhile; ?>
    </tbody>
  </table>
  <a href="rennzeiten_edit.php" class="btn btn-success">Neuen Eintrag anlegen</a>
</body>
</html>
