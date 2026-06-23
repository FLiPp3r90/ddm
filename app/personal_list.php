<?php
require_once __DIR__ . '/database.php';
$navCurrent = 'personal_list.php';

$sql = "
    SELECT
        p.ID,
        p.Vorname,
        p.Nachname,
        p.Aktiv,
        v.Name
    FROM personal p
    LEFT JOIN vereine v ON p.VID = v.VereinID
    ORDER BY p.Vorname, p.Nachname
";

$res = $mysqli->query($sql);

if (!$res) {
    die("SQL-Fehler: " . $mysqli->error);
}
?>
<?php
$pageTitle = 'Fahrer verwalten';
require __DIR__ . '/includes/head.php';
?>
</head>
<body class="container mt-4 mb-5">
<?php require __DIR__ . '/includes/nav.php'; ?>

    <h1 class="ddm-page-title">Fahrer verwalten</h1>

    <div class="mb-3">
        <a href="personal_edit.php" class="btn btn-success">
            Neuen Fahrer anlegen
        </a>
    </div>

    <div class="ddm-table-wrap">
    <div class="table-responsive">
    <table class="table table-striped table-hover ddm-table mb-0">
        <thead>
            <tr>
                <th>Vorname</th>
                <th>Nachname</th>
                <th>Verein</th>
                <th class="center">Aktiv</th>
                <th class="actions">Aktion</th>
            </tr>
        </thead>
        <tbody>

        <?php while ($row = $res->fetch_assoc()): ?>

            <tr>
                <td><?= htmlspecialchars($row['Vorname']) ?></td>
                <td><?= htmlspecialchars($row['Nachname']) ?></td>
                <td><?= htmlspecialchars($row['VereinName'] ?? '-') ?></td>
                <td class="center"><?= $row['Aktiv'] ? 'Ja' : 'Nein' ?></td>

                <td class="actions">
                    <a href="personal_edit.php?id=<?= $row['ID'] ?>"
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