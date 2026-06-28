<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/includes/gesamtwertung_data.php';

$navCurrent = 'gesamtwertung.php';

$jahre = gesamtwertungAvailableYears($mysqli);
$aktuellesJahr = (int)date('Y');

$jahr = isset($_GET['jahr'])
    ? (int)$_GET['jahr']
    : (in_array($aktuellesJahr, $jahre, true) ? $aktuellesJahr : ($jahre[0] ?? $aktuellesJahr));

$wertung = gesamtwertungLoad($mysqli, $jahr);
$orte = $wertung['orte'];
$matrix = [];

foreach ($wertung['standings'] as $entry) {
    $daten = [];
    foreach ($entry['rennen'] as $rennen) {
        if ($rennen['pos'] !== null) {
            $daten[$rennen['ort_id']] = [
                'pos' => $rennen['pos'],
                'punkte' => $rennen['punkte'],
            ];
        }
    }
    $matrix[$entry['fahrer_id']] = [
        'name' => $entry['name'],
        'gesamt' => $entry['punkte_gesamt'],
        'platz_sum' => $entry['platz_sum'],
        'daten' => $daten,
    ];
}
?>
<?php
$pageTitle = 'Gesamtwertung ' . (int)$jahr;
require __DIR__ . '/includes/head.php';
?>
</head>
<body class="container mt-4 mb-5">

<?php require __DIR__ . '/includes/nav-public.php'; ?>

<h1 class="ddm-page-title">Gesamtwertung <?= (int)$jahr ?></h1>

<p class="text-muted mb-3">
    Es zählen nur Ergebnisse von Rennen, die unter
    <em>Ergebnisse → Rennen abschließen</em> als abgeschlossen markiert sind.
    Bei Punktgleichstand entscheidet die Summe der Platzierungen (niedriger ist besser).
    Fehlende Rennen werden als <strong>−</strong> angezeigt und zählen intern als Platzierung <?= GESAMTWERTUNG_VIRTUAL_POS ?>.
</p>

<form method="GET" class="mb-3">
    <label class="form-label">Jahr auswählen</label>

    <select name="jahr" class="form-select" onchange="this.form.submit()">
        <?php foreach ($jahre as $j): ?>
            <option value="<?= $j ?>" <?= $jahr === $j ? 'selected' : '' ?>>
                <?= $j ?>
            </option>
        <?php endforeach; ?>
    </select>
</form>

<?php if ($orte === []): ?>
<div class="alert alert-info">Für <?= (int)$jahr ?> sind noch keine Rennen angelegt.</div>
<?php endif; ?>

<div class="ddm-table-wrap">
<div class="table-responsive">
<table class="table table-striped table-hover ddm-table mb-0 ddm-table-gesamt">
<thead>
<tr>
    <th class="center ddm-sticky-col">Platz</th>
    <th class="ddm-sticky-col-2">Fahrer</th>

    <?php foreach ($orte as $o): ?>
        <th class="center"><?= htmlspecialchars($o['RoName']) ?></th>
    <?php endforeach; ?>

    <th class="num">Gesamt</th>
</tr>
</thead>

<tbody>
<?php if ($matrix === []): ?>
<tr>
    <td colspan="<?= 3 + count($orte) ?>" class="empty-row">
        Noch keine abgeschlossenen Rennen mit Ergebnissen für dieses Jahr.
    </td>
</tr>
<?php else: ?>
<?php
$platz = 1;
$letztePunkte = null;
$letztePlatzSum = null;
$offset = 0;
?>
<?php foreach ($matrix as $fahrer): ?>
<tr>
    <td class="center num ddm-sticky-col">
        <?php
        if ($letztePunkte !== null && (
            $fahrer['gesamt'] < $letztePunkte
            || ($fahrer['gesamt'] === $letztePunkte && $fahrer['platz_sum'] > $letztePlatzSum)
        )) {
            $platz += 1 + $offset;
            $offset = 0;
        } elseif ($letztePunkte !== null
            && $fahrer['gesamt'] === $letztePunkte
            && $fahrer['platz_sum'] === $letztePlatzSum
        ) {
            $offset++;
        }

        echo $platz;
        $letztePunkte = $fahrer['gesamt'];
        $letztePlatzSum = $fahrer['platz_sum'];
        ?>
    </td>

    <td class="ddm-sticky-col-2"><?= htmlspecialchars($fahrer['name']) ?></td>

    <?php foreach ($orte as $o): ?>
        <td class="center">
            <?php
            $d = $fahrer['daten'][$o['RoID']] ?? null;

            if ($d) {
                $class = '';
                if ((int)$d['pos'] === 1) {
                    $class = 'pos-1';
                } elseif ((int)$d['pos'] === 2) {
                    $class = 'pos-2';
                } elseif ((int)$d['pos'] === 3) {
                    $class = 'pos-3';
                }

                echo '<div class="' . htmlspecialchars($class) . '">[' . (int)$d['pos'] . '] ' . (int)$d['punkte'] . '</div>';
            } else {
                echo '<span class="text-muted">−</span>';
            }
            ?>
        </td>
    <?php endforeach; ?>

    <td class="num"><strong><?= (int)$fahrer['gesamt'] ?></strong></td>
</tr>
<?php endforeach; ?>
<?php endif; ?>
</tbody>
</table>
</div>
</div>

</body>
</html>
