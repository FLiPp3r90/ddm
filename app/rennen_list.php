<?php
require_once __DIR__ . '/database.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

/**
 * Jahre aus DB holen
 */
$jahreRes = $mysqli->query("
    SELECT DISTINCT YEAR(RennDatum) AS Jahr
    FROM rennen
    ORDER BY Jahr DESC
");

if (!$jahreRes) {
    die("SQL Fehler (Jahre): " . $mysqli->error);
}

$jahre = [];
while ($j = $jahreRes->fetch_assoc()) {
    $jahre[] = (int)$j['Jahr'];
}

/**
 * Default Jahr = neuestes vorhandenes Jahr in DB
 */
$jahr = isset($_GET['jahr'])
    ? intval($_GET['jahr'])
    : ($jahre[0] ?? 0);

/**
 * Hauptabfrage
 */
$sql = "
    SELECT r.*, o.RoName
    FROM rennen r
    LEFT JOIN rennorte o ON r.RennOrtID = o.RoID
";

if ($jahr > 0) {
    $sql .= " WHERE YEAR(r.RennDatum) = $jahr";
}

$sql .= " ORDER BY r.RennDatum ASC";

$res = $mysqli->query($sql);

if (!$res) {
    die("SQL Fehler (Rennen): " . $mysqli->error);
}
?>

<!doctype html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <title>Rennen verwalten</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="container mt-4">

<h1>Rennen verwalten</h1>

<!-- JAHR FILTER -->
<form method="GET" class="mb-3">

    <label class="form-label">Jahr filtern</label>

    <select name="jahr" class="form-select" onchange="this.form.submit()">

        <?php foreach ($jahre as $j): ?>
            <option value="<?= $j ?>" <?= $jahr == $j ? 'selected' : '' ?>>
                <?= $j ?>
            </option>
        <?php endforeach; ?>

    </select>

</form>

<a href="rennen_edit.php" class="btn btn-success mb-3">
    Neues Rennen anlegen
</a>

<table class="table table-striped table-bordered">
  <thead>
    <tr>
      <th>Ort</th>
      <th>Datum</th>
      <th>Zeit</th>
      <th>Aktion</th>
    </tr>
  </thead>

  <tbody>
  <?php while($row = $res->fetch_assoc()): ?>
    <tr>
      <td><?= htmlspecialchars($row['RoName']) ?></td>
      <td><?= htmlspecialchars($row['RennDatum']) ?></td>
      <td><?= htmlspecialchars($row['RennZeit']) ?></td>
      <td>
        <a href="rennen_edit.php?id=<?= $row['RennID'] ?>"
        class="btn btn-sm btn-primary">
            Bearbeiten
        </a>

        <a href="rennzeiten_edit.php?rennen=<?= $row['RennID'] ?>"
        class="btn btn-sm btn-warning">
            Ergebnisse
        </a>
      </td>
    </tr>
  <?php endwhile; ?>
  </tbody>
</table>

</body>
</html>