<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/includes/ewige_wertung_data.php';

$navCurrent = 'ewige_wertung.php';

try {
    $rows = ewigeWertungLoad($mysqli);
} catch (RuntimeException $e) {
    if (isDevEnv()) {
        die($e->getMessage());
    }
    http_response_code(500);
    exit('Daten konnten nicht geladen werden.');
}
?>
<?php
$pageTitle = 'Ewige Wertung';
require __DIR__ . '/includes/head.php';
?>
</head>
<body class="container mt-4 mb-5">

<?php require __DIR__ . '/includes/nav-public.php'; ?>

<h1 class="ddm-page-title mb-2">Ewige Wertung</h1>
<p class="text-muted mb-4">
    Saison-Titel (🏆 🥈 🥉) zählen nur für Saisons, die im
    <a href="admin/saison_admin.php">Admin-Bereich</a> als abgeschlossen markiert sind.
</p>

<?php if ($rows === []): ?>
<div class="alert alert-info">Noch keine Ergebnisse vorhanden.</div>
<?php else: ?>

<div class="ddm-table-wrap">
<div class="table-responsive">
<table class="table table-striped table-hover ddm-table table-sm mb-0 ddm-table-ewig">
<thead>
<tr>
    <th class="center ddm-sticky-col">Pos</th>
    <th class="ddm-sticky-col-2">Fahrer</th>
    <th class="ddm-hide-mobile">Team</th>
    <th class="num ddm-hide-mobile">Saisons</th>
    <th class="center ddm-hide-mobile">Erste Saison</th>
    <th class="center ddm-hide-mobile">Letzte Saison</th>
    <th class="num">Rennen</th>
    <th class="num">1.</th>
    <th class="num">2.</th>
    <th class="num">3.</th>
    <th class="num">Punkte</th>
    <th class="num ddm-hide-mobile">Ø / Rennen</th>
    <th class="wrap">Titel</th>
</tr>
</thead>

<tbody>
<?php foreach ($rows as $r): ?>
<tr>
    <td class="center num ddm-sticky-col"><?= (int)$r['rang'] ?></td>
    <td class="ddm-sticky-col-2"><?= htmlspecialchars($r['name']) ?></td>
    <td class="wrap ddm-hide-mobile"><?= htmlspecialchars($r['team'] ?? '-') ?></td>
    <td class="num ddm-hide-mobile"><?= (int)$r['saisons'] ?></td>
    <td class="center ddm-hide-mobile"><?= (int)$r['erste_saison'] ?></td>
    <td class="center ddm-hide-mobile"><?= (int)$r['letzte_saison'] ?></td>
    <td class="num"><?= (int)$r['rennen'] ?></td>
    <td class="num"><?= (int)$r['siege'] ?></td>
    <td class="num"><?= (int)$r['zweite'] ?></td>
    <td class="num"><?= (int)$r['dritte'] ?></td>
    <td class="num"><strong><?= (int)$r['punkte'] ?></strong></td>
    <td class="num ddm-hide-mobile"><?= number_format($r['punkte_pro_rennen'], 2, ',', '.') ?></td>
    <td class="wrap text-nowrap">
        🏆 <?= (int)$r['meistertitel'] ?>
        | 🥈 <?= (int)$r['vizetitel'] ?>
        | 🥉 <?= (int)$r['dritte_titel'] ?>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>

<?php endif; ?>

</body>
</html>
