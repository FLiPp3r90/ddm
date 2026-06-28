<?php
require_once __DIR__ . '/../includes/admin_init.php';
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

<?php
$pageTitle = 'Rennorte verwalten';
require __DIR__ . '/../includes/head.php';
?>
</head>
<body class="container mt-4 mb-5">
<?php require __DIR__ . '/../includes/nav-admin.php'; ?>

<h1 class="ddm-page-title">Rennorte verwalten</h1>

<a href="rennorte_edit.php" class="btn btn-success mb-3">
    Neuen Rennort anlegen
</a>

<div class="ddm-table-wrap">
<div class="table-responsive">
<table class="table table-striped table-hover ddm-table mb-0">
  <thead>
    <tr>
      <th>Name</th>
      <th class="actions">Aktion</th>
    </tr>
  </thead>

  <tbody>
  <?php while($row = $res->fetch_assoc()): ?>
    <tr>
      <td><?= htmlspecialchars($row['RoName']) ?></td>

      <td class="actions">
        <a href="rennorte_edit.php?id=<?= $row['RoID'] ?>"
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