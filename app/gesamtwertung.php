<?php
require_once __DIR__ . '/database.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

/**
 * Jahre aus Rennzeiten holen
 */
$jahreRes = $mysqli->query("
    SELECT DISTINCT YY AS Jahr
    FROM rennzeiten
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
 * Default Jahr = letztes vorhandenes
 */
$jahr = isset($_GET['jahr'])
    ? intval($_GET['jahr'])
    : ($jahre[0] ?? 0);

/**
 * Gesamtwertung
 */
$sql = "
    SELECT
        z.FahrerID,
        p.Vorname,
        p.Nachname,
        SUM(z.Punkte) AS Gesamtpunkte,
        SUM(z.Punkte2) AS Gesamtpunkte2,
        COUNT(*) AS Rennen
    FROM rennzeiten z
    LEFT JOIN personal p ON z.FahrerID = p.ID
";

if ($jahr > 0) {
    $sql .= " WHERE z.YY = $jahr";
}

$sql .= "
    GROUP BY z.FahrerID, p.Vorname, p.Nachname
    ORDER BY Gesamtpunkte DESC
";

$res = $mysqli->query($sql);

if (!$res) {
    die("SQL Fehler (Wertung): " . $mysqli->error);
}
?>

<!doctype html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <title>Gesamtwertung</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container mt-4">

<h1>Gesamtwertung</h1>

<!-- JAHR FILTER -->
<form method="GET" class="mb-3">

    <label class="form-label">Jahr auswählen</label>

    <select name="jahr" class="form-select" onchange="this.form.submit()">

        <?php foreach ($jahre as $j): ?>
            <option value="<?= $j ?>" <?= $jahr == $j ? 'selected' : '' ?>>
                <?= $j ?>
            </option>
        <?php endforeach; ?>

    </select>

</form>

<table class="table table-striped table-bordered">
  <thead>
    <tr>
      <th>Platz</th>
      <th>Fahrer</th>
      <th>Rennen</th>
      <th>Punkte</th>
    </tr>
  </thead>

  <tbody>
  <?php
  $platz = 1;
  while($row = $res->fetch_assoc()):
  ?>
    <tr>
      <td><?= $platz++ ?></td>
      <td><?= htmlspecialchars($row['Vorname'] . ' ' . $row['Nachname']) ?></td>
      <td><?= htmlspecialchars($row['Rennen']) ?></td>
      <td><?= htmlspecialchars($row['Gesamtpunkte']) ?></td>
    </tr>
  <?php endwhile; ?>
  </tbody>
</table>

</body>
</html>