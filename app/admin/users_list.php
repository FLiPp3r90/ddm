<?php
require_once __DIR__ . '/../includes/admin_init.php';

$navCurrent = 'users_list.php';

function esc($val): string
{
    return htmlspecialchars($val ?? '', ENT_QUOTES, 'UTF-8');
}

$users = listAdminUsers($mysqli);
$flash = $_SESSION['users_flash'] ?? null;
unset($_SESSION['users_flash']);

$pageTitle = 'Admin-Benutzer';
require __DIR__ . '/../includes/head.php';
?>
</head>
<body class="container mt-4 mb-5">
<?php require __DIR__ . '/../includes/nav-admin.php'; ?>

<h2 class="ddm-page-title mb-3">Admin-Benutzer</h2>

<?php if ($flash): ?>
    <div class="alert alert-<?= esc($flash['type'] ?? 'info') ?>"><?= esc($flash['message'] ?? '') ?></div>
<?php endif; ?>

<a href="users_edit.php" class="btn btn-success mb-3">+ Benutzer anlegen</a>

<div class="ddm-table-wrap">
<table class="table table-striped ddm-table">
<thead>
<tr>
    <th>Benutzername</th>
    <th>E-Mail</th>
    <th>Status</th>
    <th>Erstellt</th>
    <th></th>
</tr>
</thead>
<tbody>
<?php if ($users === []): ?>
<tr><td colspan="5" class="text-muted">Keine Benutzer vorhanden.</td></tr>
<?php else: ?>
<?php foreach ($users as $u): ?>
<tr>
    <td><?= esc($u['Username']) ?></td>
    <td><?= esc($u['Email'] ?? '—') ?></td>
    <td>
        <?php if ((int)$u['Aktiv'] !== 1): ?>
            <span class="badge bg-secondary">Inaktiv</span>
        <?php elseif ((int)$u['MustChangePassword'] === 1): ?>
            <span class="badge bg-warning text-dark">Passwort offen</span>
        <?php else: ?>
            <span class="badge bg-success">Aktiv</span>
        <?php endif; ?>
        <?php if ((int)($u['HasValidToken'] ?? 0) === 1): ?>
            <span class="badge bg-info text-dark">Login-Link aktiv</span>
        <?php endif; ?>
    </td>
    <td><?= esc($u['ErstelltAm'] ?? '') ?></td>
    <td class="text-end">
        <a href="users_edit.php?id=<?= (int)$u['ID'] ?>" class="btn btn-sm btn-outline-primary">Bearbeiten</a>
    </td>
</tr>
<?php endforeach; ?>
<?php endif; ?>
</tbody>
</table>
</div>

</body>
</html>
