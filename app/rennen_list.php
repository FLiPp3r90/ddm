<?php
require_once __DIR__ . '/database.php';
$res = $mysqli->query(SELECT r.RennID, ro.RoName, r.RennDatum, r.RennZeit, r.Aktiv 
	FROM rennen r
	LEFT JOIN rennorte ro on r.RennOrtID = ro.RoID);
?>
<!doctype html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <title>Vereine verwalten</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="container">
  <h1>Vereine verwalten</h1>
  <table class="table table-striped table-bordered">
    <thead>
      <tr>
        <th>Name</th>
        <th>Ort</th>
        <th>Strasse</th>
        <th>PLZ</th>
        <th>Telefonnummer</th>
        <th>URL</th>
        <th>Mail</th>
        <th>Ansprechpartner</th>
      </tr>
    </thead>
    <tbody>
    <?php while($row = $res->fetch_assoc()): ?>
    <tr>
      <td><?= htmlspecialchars($row['VereinName']) ?></td>
      <td><?= htmlspecialchars($row['VereinOrt']) ?></td>
      <td><?= htmlspecialchars($row['VereinStrasse']) ?></td>
      <td><?= htmlspecialchars($row['VereinPLZ']) ?></td>
      <td><?= htmlspecialchars($row['VereinTel']) ?></td>
      <td><?= htmlspecialchars($row['VereinURL']) ?></td>
      <td><?= htmlspecialchars($row['VereinMail']) ?></td>
      <td><?= htmlspecialchars($row['VereinAP']) ?></td>
      <td>
        <a href="vereine_edit.php?id=<?= $row['ID'] ?>" class="btn btn-sm btn-primary">Bearbeiten</a>
      </td>
    </tr>
    <?php endwhile; ?>
    </tbody>
  </table>
  <a href="vereine_edit.php" class="btn btn-success mb-3">Neuen Verein anlegen</a>
</body>
</html>
