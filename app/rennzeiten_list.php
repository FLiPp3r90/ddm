<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/includes/rennzeiten_scoring.php';

if (getenv('APP_ENV') === 'dev') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

$navCurrent = 'rennzeiten_list.php';

$jahre = [];
$res = $mysqli->query('
    SELECT DISTINCT YEAR(RennDatum) AS Jahr
    FROM rennen
    WHERE COALESCE(Beendet, 0) = 1
    ORDER BY Jahr DESC
');

if ($res) {
    while ($row = $res->fetch_assoc()) {
        $j = (int)$row['Jahr'];
        if ($j > 0) {
            $jahre[] = $j;
        }
    }
}

$jahr = isset($_GET['jahr'])
    ? (int)$_GET['jahr']
    : ($jahre[0] ?? (int)date('Y'));

$rennen = [];
$stmtRennen = $mysqli->prepare('
    SELECT r.RennID, r.RennDatum, o.RoName
    FROM rennen r
    JOIN rennorte o ON o.RoID = r.RennOrtID
    WHERE YEAR(r.RennDatum) = ?
      AND COALESCE(r.Beendet, 0) = 1
    ORDER BY r.RennDatum
');
$stmtRennen->bind_param('i', $jahr);
$stmtRennen->execute();
$resRennen = $stmtRennen->get_result();

while ($row = $resRennen->fetch_assoc()) {
    $rennen[] = $row;
}

$rennIDsInYear = array_map(static fn(array $r): int => (int)$r['RennID'], $rennen);
$rennID = (int)($_GET['rennen'] ?? 0);

if ($rennID <= 0 || !in_array($rennID, $rennIDsInYear, true)) {
    if ($rennen !== []) {
        $rennID = (int)$rennen[array_key_last($rennen)]['RennID'];
    } else {
        $rennID = 0;
    }
}

$rennenInfo = null;

if ($rennID > 0) {
    $stmtInfo = $mysqli->prepare('
        SELECT r.RennDatum, o.RoName, COUNT(z.DatenID) AS Starter
        FROM rennen r
        JOIN rennorte o ON o.RoID = r.RennOrtID
        LEFT JOIN rennzeiten z ON z.RennID = r.RennID
        WHERE r.RennID = ?
        GROUP BY r.RennID, r.RennDatum, o.RoName
    ');
    $stmtInfo->bind_param('i', $rennID);
    $stmtInfo->execute();
    $rennenInfo = $stmtInfo->get_result()->fetch_assoc();
}

$ergebnisse = [];

if ($rennID > 0) {
    $stmtErgebnisse = $mysqli->prepare('
        SELECT
            z.Pos,
            p.Vorname,
            p.Nachname,
            v.Name AS Team,
            z.Punkte,
            z.Zeit,
            z.Reifen,
            z.GZeit,
            z.Ausfall
        FROM rennzeiten z
        JOIN personal p ON p.ID = z.FahrerID
        LEFT JOIN vereine v ON v.VereinID = p.VID
        WHERE z.RennID = ?
        ORDER BY z.Pos
    ');
    $stmtErgebnisse->bind_param('i', $rennID);
    $stmtErgebnisse->execute();
    $resErgebnisse = $stmtErgebnisse->get_result();

    while ($row = $resErgebnisse->fetch_assoc()) {
        $ergebnisse[] = $row;
    }
}
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="UTF-8">
<title>Rennergebnisse</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
.pos1 { background: gold; font-weight: bold; }
.pos2 { background: silver; font-weight: bold; }
.pos3 { background: #cd7f32; color: white; font-weight: bold; }
</style>
</head>
<body class="container mt-4">

<?php require __DIR__ . '/includes/nav.php'; ?>

<h1>Rennergebnisse</h1>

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
<table class="table table-bordered table-striped">
<thead>
<tr>
    <th>Pos</th>
    <th>Fahrer</th>
    <th>Team</th>
    <th>Punkte</th>
    <th>Nettozeit</th>
    <th>Reifen (Strafe)</th>
    <th>Endzeit</th>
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
    <td><?= (int)$row['Pos'] ?></td>
    <td><?= htmlspecialchars($row['Vorname'] . ' ' . $row['Nachname']) ?></td>
    <td><?= htmlspecialchars($row['Team'] ?? '-') ?></td>
    <td><?= (int)$row['Punkte'] ?></td>
    <td><?= rennzeitenFormatResultZeit($row['Zeit'], $ausfall) ?></td>
    <td><?= $ausfall ? '-' : (int)$row['Reifen'] ?> (<?= $ausfall ? '-' : $strafe ?>s)</td>
    <td><?= rennzeitenFormatResultZeit($row['GZeit'], $ausfall) ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>

</body>
</html>
