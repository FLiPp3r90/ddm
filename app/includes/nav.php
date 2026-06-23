<?php
$navCurrent = $navCurrent ?? basename($_SERVER['PHP_SELF'] ?? '');

if ($navCurrent === 'index.php') {
    return;
}
?>
<div class="d-flex justify-content-end mb-3">
    <a href="index.php" class="btn btn-outline-secondary btn-sm" title="Startseite" aria-label="Startseite">
        🏠 Startseite
    </a>
</div>
