<?php
$navCurrent = $navCurrent ?? basename($_SERVER['PHP_SELF'] ?? '');
$isHome = $navCurrent === 'index.php';
$baseHref = $baseHref ?? '';
?>
<header class="ddm-site-header mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <a href="<?= htmlspecialchars($baseHref) ?>index.php" class="ddm-brand">
            <h1 class="ddm-brand-title mb-0">🏁 DDM Rennverwaltung</h1>
            <?php if ($isHome): ?>
                <div class="ddm-brand-sub">Ergebnisse und Wertungen</div>
            <?php endif; ?>
        </a>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <?php if (!$isHome): ?>
                <a href="<?= htmlspecialchars($baseHref) ?>index.php" class="btn btn-sm btn-outline-light ddm-nav-home" title="Startseite" aria-label="Startseite">
                    🏠 Startseite
                </a>
            <?php endif; ?>
            <a href="<?= htmlspecialchars($baseHref) ?>admin/login.php" class="btn btn-sm btn-outline-light">
                🔐 Admin
            </a>
        </div>
    </div>
    <div class="ddm-racing-stripe" aria-hidden="true"></div>
</header>
