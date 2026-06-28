<?php
require_once __DIR__ . '/../includes/admin_init.php';
$navCurrent = 'personal_list.php';

$q = trim((string)($_GET['q'] ?? ''));

$sql = '
    SELECT
        p.ID,
        p.Vorname,
        p.Nachname,
        p.Aktiv,
        v.Name AS VereinName
    FROM personal p
    LEFT JOIN vereine v ON p.VID = v.VereinID
';

$params = [];
$types = '';

if ($q !== '') {
    $like = '%' . $q . '%';
    $sql .= '
    WHERE p.Vorname LIKE ?
       OR p.Nachname LIKE ?
       OR CONCAT(p.Vorname, \' \', p.Nachname) LIKE ?
       OR CONCAT(p.Nachname, \' \', p.Vorname) LIKE ?
       OR v.Name LIKE ?
    ';
    $params = [$like, $like, $like, $like, $like];
    $types = 'sssss';
}

$sql .= ' ORDER BY p.Nachname, p.Vorname';

$stmt = $mysqli->prepare($sql);
if (!$stmt) {
    die('SQL-Fehler: ' . $mysqli->error);
}

if ($params !== []) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$res = $stmt->get_result();

$rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
?>
<?php
$pageTitle = 'Fahrer verwalten';
require __DIR__ . '/../includes/head.php';
?>
</head>
<body class="container mt-4 mb-5">
<?php require __DIR__ . '/../includes/nav-admin.php'; ?>

    <h1 class="ddm-page-title">Fahrer verwalten</h1>

    <div class="d-flex flex-wrap align-items-end gap-2 mb-3">
        <a href="personal_edit.php" class="btn btn-success">
            Neuen Fahrer anlegen
        </a>
    </div>

    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-6">
            <label class="form-label" for="fahrerSuche">Suchen</label>
            <input type="search" id="fahrerSuche" name="q" class="form-control"
                   value="<?= htmlspecialchars($q) ?>"
                   placeholder="Vorname, Nachname oder Verein">
        </div>
        <div class="col-md-auto d-flex gap-2 align-items-end">
            <button type="submit" class="btn btn-primary">Suchen</button>
            <?php if ($q !== ''): ?>
                <a href="personal_list.php" class="btn btn-outline-secondary">Zurücksetzen</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($q !== ''): ?>
        <p class="text-muted mb-3">
            <?= count($rows) ?> Treffer für „<?= htmlspecialchars($q) ?>“
        </p>
    <?php endif; ?>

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

        <?php if ($rows === []): ?>
            <tr>
                <td colspan="5" class="empty-row">
                    <?= $q !== ''
                        ? 'Keine Fahrer gefunden.'
                        : 'Noch keine Fahrer angelegt.' ?>
                </td>
            </tr>
        <?php endif; ?>

        <?php foreach ($rows as $row): ?>

            <tr>
                <td><?= htmlspecialchars($row['Vorname']) ?></td>
                <td><?= htmlspecialchars($row['Nachname']) ?></td>
                <td><?= htmlspecialchars($row['VereinName'] ?? '-') ?></td>
                <td class="center"><?= $row['Aktiv'] ? 'Ja' : 'Nein' ?></td>

                <td class="actions">
                    <a href="personal_edit.php?id=<?= (int)$row['ID'] ?>"
                       class="btn btn-sm btn-primary">
                        Bearbeiten
                    </a>
                </td>
            </tr>

        <?php endforeach; ?>

        </tbody>
    </table>
    </div>
    </div>

</body>
</html>
