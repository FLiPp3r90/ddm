<?php
$navCurrent = $navCurrent ?? basename($_SERVER['PHP_SELF'] ?? '');
$isHome = $navCurrent === 'index.php';
?>
<header class="ddm-site-header mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <a href="index.php" class="ddm-brand">
            <h1 class="ddm-brand-title mb-0">🏁 DDM Rennverwaltung</h1>
            <?php if ($isHome): ?>
                <div class="ddm-brand-sub">Dashboard für Rennen, Fahrer, Vereine und Auswertung</div>
            <?php endif; ?>
        </a>
        <?php if (!$isHome): ?>
            <a href="index.php" class="btn btn-sm btn-outline-light ddm-nav-home" title="Startseite" aria-label="Startseite">
                🏠 Startseite
            </a>
        <?php endif; ?>
    </div>
    <div class="ddm-racing-stripe" aria-hidden="true"></div>
</header>
