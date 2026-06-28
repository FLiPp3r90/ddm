<?php
require_once __DIR__ . '/../includes/admin_init.php';

$navCurrent = 'change_password.php';
$forced = mustChangePassword();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPassword = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');
    $oldPassword = (string)($_POST['old_password'] ?? '');

    if ($newPassword !== $confirm) {
        $error = 'Die Passwort-Wiederholung stimmt nicht überein.';
    } else {
        $userId = currentAdminUserId();
        if ($userId === null) {
            $error = 'Sitzung ungültig. Bitte erneut anmelden.';
        } else {
            $error = updateAdminPassword(
                $mysqli,
                $userId,
                $newPassword,
                !$forced,
                $forced ? null : $oldPassword
            );

            if ($error === null) {
                $success = 'Passwort wurde gespeichert.';
                if ($forced) {
                    header('Location: index.php');
                    exit;
                }
            }
        }
    }
}

$pageTitle = $forced ? 'Passwort setzen' : 'Passwort ändern';
require __DIR__ . '/../includes/head.php';
?>
</head>
<body class="container mt-4 mb-5">
<?php require __DIR__ . '/../includes/nav-admin.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm p-4">
            <h2 class="ddm-page-title mb-3"><?= $forced ? 'Passwort setzen' : 'Passwort ändern' ?></h2>

            <?php if ($forced): ?>
                <div class="alert alert-warning">
                    Bitte legen Sie ein neues Passwort fest, bevor Sie fortfahren.
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($success !== ''): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form method="post">
                <?php if (!$forced): ?>
                    <div class="mb-3">
                        <label class="form-label" for="old_password">Aktuelles Passwort</label>
                        <input type="password" class="form-control" id="old_password" name="old_password" autocomplete="current-password" required>
                    </div>
                <?php endif; ?>

                <div class="mb-3">
                    <label class="form-label" for="new_password">Neues Passwort</label>
                    <input type="password" class="form-control" id="new_password" name="new_password"
                           autocomplete="new-password" minlength="<?= adminPasswordMinLength() ?>" required>
                    <div class="form-text">Mindestens <?= adminPasswordMinLength() ?> Zeichen.</div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="confirm_password">Passwort wiederholen</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                           autocomplete="new-password" minlength="<?= adminPasswordMinLength() ?>" required>
                </div>

                <button type="submit" class="btn btn-primary">Speichern</button>
                <?php if (!$forced): ?>
                    <a href="index.php" class="btn btn-secondary">Abbrechen</a>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>

</body>
</html>
