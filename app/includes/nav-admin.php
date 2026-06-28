<?php
$navCurrent = $navCurrent ?? basename($_SERVER['PHP_SELF'] ?? '');
$isHome = $navCurrent === 'index.php';
$baseHref = $baseHref ?? '../';
$adminUser = currentAdminUsername();
?>
<header class="ddm-site-header mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <a href="index.php" class="ddm-brand">
            <h1 class="ddm-brand-title mb-0">⚙ DDM Admin</h1>
            <?php if ($isHome): ?>
                <div class="ddm-brand-sub">Verwaltung von Rennen, Fahrern und Saisons</div>
            <?php endif; ?>
        </a>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <?php if (!$isHome): ?>
                <a href="index.php" class="btn btn-sm btn-outline-light ddm-nav-home" title="Admin-Start" aria-label="Admin-Start">
                    🏠 Dashboard
                </a>
            <?php endif; ?>
            <a href="<?= htmlspecialchars($baseHref) ?>index.php" class="btn btn-sm btn-outline-light" title="Öffentliche Seite">
                🌐 Website
            </a>
            <?php if ($adminUser): ?>
                <span class="text-white-50 small d-none d-md-inline"><?= htmlspecialchars($adminUser) ?></span>
                <a href="change_password.php" class="btn btn-sm btn-outline-light">Passwort</a>
                <a href="users_list.php" class="btn btn-sm btn-outline-light">Benutzer</a>
                <a href="logout.php" class="btn btn-sm btn-outline-danger">Abmelden</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="ddm-racing-stripe" aria-hidden="true"></div>
</header>
