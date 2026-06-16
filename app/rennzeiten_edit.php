<?php
require_once __DIR__ . '/database.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

/**
 * Fahrer
 */
$fahrer = [];
$res = $mysqli->query("
    SELECT ID, Vorname, Nachname
    FROM personal
    ORDER BY Nachname
");

while ($row = $res->fetch_assoc()) {
    $fahrer[] = $row;
}

$rennID = intval($_GET['rennen'] ?? 0);

/**
 * bestehende Ergebnisse
 */
$existing = [];

if ($rennID) {
    $res = $mysqli->query("
        SELECT *
        FROM rennzeiten
        WHERE RennID = $rennID
    ");

    while ($row = $res->fetch_assoc()) {
        $existing[] = $row;
    }
}
?>

<!doctype html>
<html lang="de">
<head>
<meta charset="UTF-8">
<title>Live Rennergebnisse Editor</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet"/>

<style>
.select2-container { width: 100% !important; }
td { vertical-align: middle; }
.badge { font-size: 13px; }
</style>
</head>

<body class="container mt-4">

<h2 class="mb-4">Live Rennergebnisse</h2>

<form method="post" action="rennzeiten_save.php">

<input type="hidden" name="rennen" value="<?= $rennID ?>">

<table class="table table-bordered table-striped" id="raceTable">

<thead class="table-dark">
<tr>
    <th>Fahrer</th>
    <th>Rennzeit (cs)</th>
    <th>Reifen</th>
    <th>DNF</th>
    <th>Gesamtzeit</th>
    <th>Pos</th>
    <th>Punkte</th>
    <th></th>
</tr>
</thead>

<tbody>

<?php foreach ($existing as $i => $e): ?>

<tr class="race-row">

    <td>
        <select class="form-select driver-select">
            <option value="">-- Fahrer --</option>
            <?php foreach ($fahrer as $f): ?>
                <option value="<?= $f['ID'] ?>"
                    <?= $f['ID'] == $e['FahrerID'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($f['Nachname'] . ' ' . $f['Vorname']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </td>

    <td><input class="form-control time-input" value="<?= $e['Zeit'] ?>"></td>

    <td><input class="form-control tire-input" value="<?= $e['Reifen'] ?>"></td>

    <td class="text-center">
        <input type="checkbox" class="dnf-input" <?= $e['Ausfall'] ? 'checked' : '' ?>>
    </td>

    <td class="gesamtzeit"><span class="badge bg-dark">-</span></td>
    <td class="pos"><span class="badge bg-primary">-</span></td>
    <td class="punkte"><span class="badge bg-success">-</span></td>

    <td>
        <button type="button" class="btn btn-danger btn-sm removeRow">X</button>
    </td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

<button type="button" class="btn btn-secondary mb-3" id="addRow">
    + Fahrer hinzufügen
</button>

<button type="submit" class="btn btn-success mb-3">
    Speichern
</button>

</form>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
const punkteSchema = [20,18,16,14,12,10,9,8,7,6,5,4,3,2,1];

function calcGesamtzeit(time, tires, dnf) {
    if (dnf) return Infinity;
    time = parseInt(time) || 0;
    tires = parseInt(tires) || 0;
    return time + (tires * 100);
}

function formatZeit(cs) {
    if (!isFinite(cs)) return 'DNF';

    let min = Math.floor(cs / 6000);
    let sec = Math.floor((cs % 6000) / 100);
    let centi = cs % 100;

    return `${String(min).padStart(2,'0')}:${String(sec).padStart(2,'0')},${String(centi).padStart(2,'0')}`;
}

function updateRanking() {

    let rows = [];

    $('.race-row').each(function () {

        let row = $(this);

        let time = row.find('.time-input').val();
        let tires = row.find('.tire-input').val();
        let dnf = row.find('.dnf-input').is(':checked');

        let total = calcGesamtzeit(time, tires, dnf);

        rows.push({
            el: row,
            total: total
        });
    });

    rows.sort((a,b) => a.total - b.total);

    rows.forEach((r, i) => {

        let pos = i + 1;
        let pts = punkteSchema[i] ?? 0;

        r.el.find('.gesamtzeit span').text(formatZeit(r.total));
        r.el.find('.pos span').text(pos);
        r.el.find('.punkte span').text(pts);
    });
}

function initSelect2() {
    $('.driver-select').select2({
        placeholder: "Fahrer wählen",
        allowClear: true
    });
}

function newRow() {
    return `
<tr class="race-row">

    <td>
        <select class="form-select driver-select">
            <option value="">-- Fahrer --</option>
            <?php foreach ($fahrer as $f): ?>
                <option value="<?= $f['ID'] ?>">
                    <?= htmlspecialchars($f['Nachname'] . ' ' . $f['Vorname']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </td>

    <td><input class="form-control time-input" value="0"></td>
    <td><input class="form-control tire-input" value="0"></td>

    <td class="text-center">
        <input type="checkbox" class="dnf-input">
    </td>

    <td class="gesamtzeit"><span class="badge bg-secondary">-</span></td>
    <td class="pos"><span class="badge bg-secondary">-</span></td>
    <td class="punkte"><span class="badge bg-secondary">-</span></td>

    <td>
        <button type="button" class="btn btn-danger btn-sm removeRow">X</button>
    </td>

</tr>`;
}

$(document).ready(function () {

    initSelect2();
    updateRanking();

    $(document).on('input change', '.time-input, .tire-input, .dnf-input', function () {
        updateRanking();
    });

    $('#addRow').click(function () {
        $('#raceTable tbody').append(newRow());
        initSelect2();
        updateRanking();
    });

    $(document).on('click', '.removeRow', function () {
        $(this).closest('tr').remove();
        updateRanking();
    });
});
</script>

</body>
</html>