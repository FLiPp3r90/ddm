<?php
require_once __DIR__ . '/branding.php';

$navCurrent = $navCurrent ?? basename($_SERVER['PHP_SELF'] ?? '');
$isHome = $navCurrent === 'index.php';
$baseHref = $baseHref ?? '../';
$adminUser = currentAdminUsername();
?>
<header class="ddm-site-header mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <a href="index.php" class="ddm-brand ddm-brand-with-logo">
            <?= ddmLogoHtml($baseHref, 'ddm-logo ddm-logo-header') ?>
            <span class="ddm-brand-label">Admin</span>
            <?php if ($isHome): ?>
                <span class="ddm-brand-sub">Verwaltung von Rennen, Fahrern und Saisons</span>
            <?php endif; ?>
        </a>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <?php if (!$isHome): ?>
                <a href="index.php" class="btn btn-sm btn-outline-light ddm-nav-home" title="Admin-Start" aria-label="Admin-Start">
                    Dashboard
                </a>
            <?php endif; ?>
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
