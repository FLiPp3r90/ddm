<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/includes/rennzeiten_scoring.php';
require_once __DIR__ . '/includes/rennergebnisse_data.php';

$navCurrent = 'rennzeiten_list.php';

$jahr = isset($_GET['jahr']) ? (int)$_GET['jahr'] : null;
$rennID = isset($_GET['rennen']) ? (int)$_GET['rennen'] : null;
$data = rennergebnisseLoad($mysqli, $jahr, $rennID);

$jahre = $data['jahre'];
$jahr = $data['jahr'];
$rennen = $data['rennen'];
$rennID = $data['rennen_id'];
$rennenInfo = $data['rennen_info'];
$ergebnisse = array_map(static function (array $row): array {
    return [
        'Pos' => $row['pos'],
        'Vorname' => $row['vorname'],
        'Nachname' => $row['nachname'],
        'Team' => $row['team'],
        'Punkte' => $row['punkte'],
        'Zeit' => $row['zeit'],
        'Reifen' => $row['reifen'],
        'GZeit' => $row['gzeit'],
        'Ausfall' => $row['ausfall'] ? 1 : 0,
    ];
}, $data['ergebnisse']);
?>
<?php
$pageTitle = 'Rennergebnisse';
require __DIR__ . '/includes/head.php';
?>
</head>
<body class="container mt-4 mb-5">

<?php require __DIR__ . '/includes/nav-public.php'; ?>

<h1 class="ddm-page-title">Rennergebnisse</h1>

<p class="text-muted">Nur abgeschlossene Rennen werden angezeigt.</p>

<form method="get" class="row mb-4 g-3" id="rennzeitenFilterForm">

<div class="col-md-3">
    <label class="form-label">Jahr</label>
    <select name="jahr" class="form-select" id="jahrSelect">
        <?php if ($jahre === []): ?>
            <option value="<?= (int)$jahr ?>"><?= (int)$jahr ?></option>
        <?php else: ?>
            <?php foreach ($jahre as $j): ?>
                <option value="<?= $j ?>" <?= $jahr === $j ? 'selected' : '' ?>><?= $j ?></option>
            <?php endforeach; ?>
        <?php endif; ?>
    </select>
</div>

<div class="col-md-6">
    <label class="form-label">Rennen</label>
    <select name="rennen" class="form-select" id="rennenSelect" <?= $rennen === [] ? 'disabled' : '' ?>>
        <?php if ($rennen === []): ?>
            <option>Keine abgeschlossenen Rennen</option>
        <?php else: ?>
            <?php foreach ($rennen as $r): ?>
                <option value="<?= (int)$r['RennID'] ?>" <?= $rennID === (int)$r['RennID'] ? 'selected' : '' ?>>
                    <?= date('d.m.Y', strtotime($r['RennDatum'])) ?>
                    - <?= htmlspecialchars($r['RoName']) ?>
                </option>
            <?php endforeach; ?>
        <?php endif; ?>
    </select>
</div>

</form>

<script>
document.getElementById('jahrSelect')?.addEventListener('change', function () {
    window.location.href = 'rennzeiten_list.php?jahr=' + encodeURIComponent(this.value);
});

document.getElementById('rennenSelect')?.addEventListener('change', function () {
    const jahr = document.getElementById('jahrSelect')?.value ?? '';
    window.location.href = 'rennzeiten_list.php?jahr=' + encodeURIComponent(jahr)
        + '&rennen=' + encodeURIComponent(this.value);
});
</script>

<?php if ($rennenInfo): ?>
<div class="card mb-3">
    <div class="card-body">
        <h4><?= htmlspecialchars($rennenInfo['RoName']) ?></h4>
        <div><?= date('d.m.Y', strtotime($rennenInfo['RennDatum'])) ?></div>
        <div>Starter: <?= (int)$rennenInfo['Starter'] ?></div>
    </div>
</div>
<?php elseif ($rennen === []): ?>
<div class="alert alert-info">Für <?= (int)$jahr ?> sind noch keine abgeschlossenen Rennen vorhanden.</div>
<?php endif; ?>

<?php if ($ergebnisse !== []): ?>
<div class="ddm-table-wrap">
<div class="table-responsive">
<table class="table table-striped table-hover ddm-table table-sm mb-0 ddm-table-results">
<thead>
<tr>
    <th class="center ddm-sticky-col">Pos</th>
    <th class="ddm-sticky-col-2">Fahrer</th>
    <th class="ddm-hide-mobile">Team</th>
    <th class="num">Punkte</th>
    <th class="ddm-col-zeit">Nettozeit</th>
    <th class="num ddm-hide-mobile">Reifen (Strafe)</th>
    <th class="ddm-col-zeit">Endzeit</th>
</tr>
</thead>
<tbody>
<?php foreach ($ergebnisse as $row): ?>
<?php
$class = '';
if ((int)$row['Pos'] === 1) {
    $class = 'pos1';
} elseif ((int)$row['Pos'] === 2) {
    $class = 'pos2';
} elseif ((int)$row['Pos'] === 3) {
    $class = 'pos3';
}
$strafe = (int)$row['Reifen'] * 1;
$ausfall = (int)($row['Ausfall'] ?? 0) === 1;
?>
<tr class="<?= htmlspecialchars($class) ?>">
    <td class="center num ddm-sticky-col"><?= (int)$row['Pos'] ?></td>
    <td class="ddm-sticky-col-2"><?= htmlspecialchars($row['Vorname'] . ' ' . $row['Nachname']) ?></td>
    <td class="wrap ddm-hide-mobile"><?= htmlspecialchars($row['Team'] ?? '-') ?></td>
    <td class="num"><strong><?= (int)$row['Punkte'] ?></strong></td>
    <td class="ddm-col-zeit"><?= rennzeitenFormatResultZeit($row['Zeit'], $ausfall) ?></td>
    <td class="num ddm-hide-mobile"><?= $ausfall ? '-' : (int)$row['Reifen'] ?> (<?= $ausfall ? '-' : $strafe ?>s)</td>
    <td class="ddm-col-zeit"><?= rennzeitenFormatResultZeit($row['GZeit'], $ausfall) ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>
<?php endif; ?>

</body>
</html>
