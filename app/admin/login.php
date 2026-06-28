<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../includes/auth.php';

if (isAdminLoggedIn()) {
    header('Location: ' . (mustChangePassword() ? 'change_password.php' : 'index.php'));
    exit;
}

$error = '';
$info = '';
$redirect = (string)($_GET['redirect'] ?? 'index.php');
if ($redirect === '' || str_contains($redirect, '://') || str_starts_with($redirect, '//')) {
    $redirect = 'index.php';
}

$token = trim((string)($_GET['token'] ?? ''));
if ($token !== '') {
    if (loginAdminWithToken($mysqli, $token)) {
        header('Location: change_password.php');
        exit;
    }
    $error = 'Der Login-Link ist ungültig oder abgelaufen.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = (string)($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if (loginAdmin($mysqli, $username, $password)) {
        if (mustChangePassword()) {
            header('Location: change_password.php');
            exit;
        }
        header('Location: ' . $redirect);
        exit;
    }

    $error = 'Benutzername oder Passwort ungültig.';
}

$pageTitle = 'Admin-Login';
$baseHref = '../';
require __DIR__ . '/../includes/head.php';
?>
</head>
<body class="container mt-4 mb-5">

<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm p-4">
            <h2 class="mb-3">🔐 Admin-Login</h2>
            <p class="text-muted">Zugang zur Rennverwaltung (Backend)</p>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($info !== ''): ?>
                <div class="alert alert-info"><?= htmlspecialchars($info) ?></div>
            <?php endif; ?>

            <form method="post">
                <div class="mb-3">
                    <label class="form-label" for="username">Benutzername</label>
                    <input type="text" class="form-control" id="username" name="username" autocomplete="username" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Passwort</label>
                    <input type="password" class="form-control" id="password" name="password" autocomplete="current-password" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Anmelden</button>
            </form>

            <div class="mt-3 text-center">
                <a href="../index.php">← Zur öffentlichen Website</a>
            </div>
        </div>
    </div>
</div>

</body>
</html>
