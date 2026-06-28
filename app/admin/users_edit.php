<?php
require_once __DIR__ . '/../includes/admin_init.php';

$navCurrent = 'users_edit.php';

function esc($val): string
{
    return htmlspecialchars($val ?? '', ENT_QUOTES, 'UTF-8');
}

function usersFlash(string $type, string $message): void
{
    $_SESSION['users_flash'] = ['type' => $type, 'message' => $message];
}

$id = (int)($_GET['id'] ?? 0);
$isNew = $id <= 0;
$error = '';
$info = '';
$loginUrl = '';

$user = [
    'ID' => 0,
    'Username' => '',
    'Email' => '',
    'Aktiv' => 1,
    'MustChangePassword' => 1,
];

if (!$isNew) {
    $loaded = loadAdminUserById($mysqli, $id);
    if ($loaded === null) {
        usersFlash('danger', 'Benutzer nicht gefunden.');
        header('Location: users_list.php');
        exit;
    }
    $user = $loaded;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? 'save');

    if ($action === 'resend_link' && !$isNew) {
        $result = resendAdminLoginLink($mysqli, $id);
        if ($result['ok']) {
            if ($result['mail_sent']) {
                usersFlash('success', 'Login-Link wurde per E-Mail versendet.');
            } else {
                $_SESSION['users_flash'] = [
                    'type' => 'warning',
                    'message' => 'E-Mail-Versand fehlgeschlagen. Link: ' . ($result['login_url'] ?? ''),
                ];
            }
            header('Location: users_edit.php?id=' . $id);
            exit;
        }
        $error = $result['error'] ?? 'Login-Link konnte nicht gesendet werden.';
    } elseif ($action === 'delete' && !$isNew) {
        $selfId = currentAdminUserId();
        if ($selfId === null) {
            $error = 'Sitzung ungültig. Bitte erneut anmelden.';
        } else {
            $result = deleteAdminUser($mysqli, $id, $selfId);
            if ($result['ok']) {
                usersFlash('success', 'Benutzer „' . ($user['Username'] ?? '') . '“ wurde gelöscht.');
                header('Location: users_list.php');
                exit;
            }
            $error = $result['error'] ?? 'Benutzer konnte nicht gelöscht werden.';
        }
    } else {
        if ($isNew) {
            $username = trim((string)($_POST['Username'] ?? ''));
            $email = trim((string)($_POST['Email'] ?? ''));
            $result = createAdminUser($mysqli, $username, $email);

            if ($result['ok']) {
                if ($result['mail_sent']) {
                    usersFlash('success', 'Benutzer angelegt. Login-Link wurde per E-Mail versendet.');
                } else {
                    $_SESSION['users_flash'] = [
                        'type' => 'warning',
                        'message' => 'Benutzer angelegt, aber E-Mail-Versand fehlgeschlagen. Link: ' . ($result['login_url'] ?? ''),
                    ];
                }
                header('Location: users_list.php');
                exit;
            }
            $error = $result['error'] ?? 'Benutzer konnte nicht angelegt werden.';
            $user['Username'] = $username;
            $user['Email'] = $email;
        } else {
            $email = trim((string)($_POST['Email'] ?? ''));
            $aktiv = isset($_POST['Aktiv']) ? 1 : 0;
            $selfId = currentAdminUserId();

            if ($selfId === $id && $aktiv === 0) {
                $error = 'Sie können Ihren eigenen Account nicht deaktivieren.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Bitte eine gültige E-Mail-Adresse angeben.';
            } else {
                $stmt = $mysqli->prepare('UPDATE admin_users SET Email = ?, Aktiv = ? WHERE ID = ?');
                $stmt->bind_param('sii', $email, $aktiv, $id);
                if ($stmt->execute()) {
                    usersFlash('success', 'Benutzer gespeichert.');
                    header('Location: users_list.php');
                    exit;
                }
                $error = 'Speichern fehlgeschlagen.';
            }
            $user['Email'] = $email;
            $user['Aktiv'] = $aktiv;
        }
    }
}

$pageTitle = $isNew ? 'Benutzer anlegen' : 'Benutzer bearbeiten';
require __DIR__ . '/../includes/head.php';
?>
</head>
<body class="container mt-4 mb-5">
<?php require __DIR__ . '/../includes/nav-admin.php'; ?>

<h2 class="ddm-page-title"><?= $isNew ? 'Benutzer anlegen' : 'Benutzer bearbeiten' ?></h2>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?= esc($error) ?></div>
<?php endif; ?>

<?php if ($info !== ''): ?>
    <div class="alert alert-info"><?= esc($info) ?></div>
<?php endif; ?>

<form method="post" class="mb-4">
    <input type="hidden" name="action" value="save">

    <div class="mb-3">
        <label class="form-label">Benutzername</label>
        <?php if ($isNew): ?>
            <input type="text" class="form-control" name="Username" value="<?= esc($user['Username']) ?>" required>
        <?php else: ?>
            <input type="text" class="form-control" value="<?= esc($user['Username']) ?>" disabled>
        <?php endif; ?>
    </div>

    <div class="mb-3">
        <label class="form-label">E-Mail</label>
        <input type="email" class="form-control" name="Email" value="<?= esc($user['Email'] ?? '') ?>" required>
        <?php if ($isNew): ?>
            <div class="form-text">Nach dem Anlegen wird ein Login-Link an diese Adresse gesendet.</div>
        <?php endif; ?>
    </div>

    <?php if (!$isNew): ?>
        <div class="form-check mb-3">
            <input type="checkbox" class="form-check-input" id="Aktiv" name="Aktiv"
                <?= (int)($user['Aktiv'] ?? 1) === 1 ? 'checked' : '' ?>>
            <label class="form-check-label" for="Aktiv">Aktiv</label>
        </div>
    <?php endif; ?>

    <button type="submit" class="btn btn-success">Speichern</button>
    <a href="users_list.php" class="btn btn-secondary">Abbrechen</a>
</form>

<?php if (!$isNew && (int)($user['Aktiv'] ?? 0) === 1): ?>
<form method="post" class="card p-3 shadow-sm mb-3">
    <input type="hidden" name="action" value="resend_link">
    <h5 class="mb-2">Login-Link erneut senden</h5>
    <p class="text-muted small mb-3">
        Erzeugt einen neuen Einmal-Link (<?= loginTokenTtlDays() ?> Tage gültig) und sendet ihn an <?= esc($user['Email'] ?? '') ?>.
        Der Benutzer muss danach ein neues Passwort setzen.
    </p>
    <button type="submit" class="btn btn-outline-primary">Login-Link per E-Mail senden</button>
</form>
<?php endif; ?>

<?php if (!$isNew && currentAdminUserId() !== $id): ?>
<form method="post" class="card p-3 shadow-sm border-danger"
      onsubmit="return confirm(<?= json_encode('Benutzer „' . ($user['Username'] ?? '') . '“ wirklich unwiderruflich löschen?', JSON_THROW_ON_ERROR) ?>);">
    <input type="hidden" name="action" value="delete">
    <h5 class="mb-2 text-danger">Benutzer löschen</h5>
    <p class="text-muted small mb-3">
        Der Account wird dauerhaft entfernt. Login-Links und Passwörter sind danach ungültig.
    </p>
    <button type="submit" class="btn btn-outline-danger">Benutzer löschen</button>
</form>
<?php endif; ?>

</body>
</html>
