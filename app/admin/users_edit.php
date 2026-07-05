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

    if ($action === 'reset_password' && !$isNew) {
        $newPassword = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        if ($newPassword !== $confirmPassword) {
            $error = 'Die Passwort-Wiederholung stimmt nicht überein.';
        } else {
            $result = resetAdminUserPassword($mysqli, $id, $newPassword);
            if ($result['ok']) {
                usersFlash('success', 'Initialpasswort wurde gesetzt. Der Benutzer muss sich damit anmelden und ein neues Passwort wählen.');
                header('Location: users_edit.php?id=' . $id);
                exit;
            }
            $error = $result['error'] ?? 'Passwort konnte nicht zurückgesetzt werden.';
        }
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
            $initialPassword = (string)($_POST['initial_password'] ?? '');
            $confirmPassword = (string)($_POST['confirm_password'] ?? '');

            if ($initialPassword !== $confirmPassword) {
                $error = 'Die Passwort-Wiederholung stimmt nicht überein.';
            } else {
                $result = createAdminUser($mysqli, $username, $email, $initialPassword);

                if ($result['ok']) {
                    usersFlash('success', 'Benutzer angelegt. Bitte geben Sie Benutzername und Initialpasswort persönlich weiter. Beim ersten Login muss ein neues Passwort gesetzt werden.');
                    header('Location: users_list.php');
                    exit;
                }
                $error = $result['error'] ?? 'Benutzer konnte nicht angelegt werden.';
            }
            $user['Username'] = $username;
            $user['Email'] = $email;
        } else {
            $email = trim((string)($_POST['Email'] ?? ''));
            $aktiv = isset($_POST['Aktiv']) ? 1 : 0;
            $selfId = currentAdminUserId();

            if ($selfId === $id && $aktiv === 0) {
                $error = 'Sie können Ihren eigenen Account nicht deaktivieren.';
            } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Bitte eine gültige E-Mail-Adresse angeben.';
            } else {
                $emailDb = $email !== '' ? $email : null;
                $stmt = $mysqli->prepare('UPDATE admin_users SET Email = ?, Aktiv = ? WHERE ID = ?');
                $stmt->bind_param('sii', $emailDb, $aktiv, $id);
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
        <label class="form-label">E-Mail <span class="text-muted">(optional)</span></label>
        <input type="email" class="form-control" name="Email" value="<?= esc($user['Email'] ?? '') ?>">
    </div>

    <?php if ($isNew): ?>
        <div class="mb-3">
            <label class="form-label" for="initial_password">Initialpasswort</label>
            <input type="password" class="form-control" id="initial_password" name="initial_password"
                   autocomplete="new-password" minlength="<?= adminPasswordMinLength() ?>" required>
            <div class="form-text">
                Mindestens <?= adminPasswordMinLength() ?> Zeichen. Beim ersten Login muss ein neues Passwort gesetzt werden.
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label" for="confirm_password">Initialpasswort wiederholen</label>
            <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                   autocomplete="new-password" minlength="<?= adminPasswordMinLength() ?>" required>
        </div>
    <?php else: ?>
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
    <input type="hidden" name="action" value="reset_password">
    <h5 class="mb-2">Initialpasswort zurücksetzen</h5>
    <p class="text-muted small mb-3">
        Setzt ein neues Initialpasswort. Der Benutzer muss sich damit anmelden und anschließend ein eigenes Passwort wählen.
    </p>
    <div class="mb-3">
        <label class="form-label" for="new_password">Neues Initialpasswort</label>
        <input type="password" class="form-control" id="new_password" name="new_password"
               autocomplete="new-password" minlength="<?= adminPasswordMinLength() ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label" for="confirm_password_reset">Initialpasswort wiederholen</label>
        <input type="password" class="form-control" id="confirm_password_reset" name="confirm_password"
               autocomplete="new-password" minlength="<?= adminPasswordMinLength() ?>" required>
    </div>
    <button type="submit" class="btn btn-outline-primary">Initialpasswort setzen</button>
</form>
<?php endif; ?>

<?php if (!$isNew && currentAdminUserId() !== $id): ?>
<form method="post" class="card p-3 shadow-sm border-danger"
      onsubmit="return confirm(<?= json_encode('Benutzer „' . ($user['Username'] ?? '') . '“ wirklich unwiderruflich löschen?', JSON_THROW_ON_ERROR) ?>);">
    <input type="hidden" name="action" value="delete">
    <h5 class="mb-2 text-danger">Benutzer löschen</h5>
    <p class="text-muted small mb-3">
        Der Account wird dauerhaft entfernt.
    </p>
    <button type="submit" class="btn btn-outline-danger">Benutzer löschen</button>
</form>
<?php endif; ?>

</body>
</html>
