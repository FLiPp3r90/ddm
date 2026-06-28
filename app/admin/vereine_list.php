<?php
require_once __DIR__ . '/../includes/admin_init.php';
$navCurrent = 'vereine_list.php';

$res = $mysqli->query("
    SELECT *
    FROM vereine v
    ORDER BY Name
");

if (!$res) {
    die("SQL Fehler: " . $mysqli->error);
}

$pageTitle = 'Vereine verwalten';
require __DIR__ . '/../includes/head.php';
?>
</head>
<body class="container mt-4 mb-5">
<?php require __DIR__ . '/../includes/nav-admin.php'; ?>

<h1 class="ddm-page-title">Vereine verwalten</h1>

<a href="vereine_edit.php" class="btn btn-success mb-3">
    Neuen Verein anlegen
</a>

<div class="ddm-table-wrap">
<div class="table-responsive">
<table class="table table-striped table-hover ddm-table mb-0">
  <thead>
    <tr>
      <th>Name</th>
      <th class="center">Aktiv</th>
      <th class="actions">Aktion</th>
    </tr>
  </thead>

  <tbody>
  <?php while($row = $res->fetch_assoc()): ?>
    <tr>
      <td><?= htmlspecialchars($row['Name']) ?></td>
      <td class="center"><?= !empty($row['Aktiv']) ? 'Ja' : 'Nein' ?></td>
      <td class="actions">
        <a href="vereine_edit.php?id=<?= $row['VereinID'] ?>"
           class="btn btn-sm btn-primary">
           Bearbeiten
        </a>
      </td>
    </tr>
  <?php endwhile; ?>
  </tbody>
</table>
</div>
</div>

</body>
</html>