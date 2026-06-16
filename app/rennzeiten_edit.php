<?php
require_once __DIR__ . '/database.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

/**
 * Fahrer laden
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
<title>Rennergebnisse Editor</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet"/>

<style>
.select2-container { width: 100% !important; }
td { vertical-align: middle; }
.badge { font-size: 13px; }
</style>
</head>

<body class="container mt-4">

<h2 class="mb-4">Rennergebnisse</h2>

<form method="post" action="rennzeiten_save.php">

<input type="hidden" name="rennen" value="<?= $rennID ?>">

<!-- 🔥 SORTIER BUTTON -->
<button type="button" class="btn btn-primary mb-3" id="sortBtn">
    Ergebnisse sortieren
</button>

<table class="table table-bordered table-striped" id="raceTable">

<thead class="table-dark">
<tr>
    <th>Fahrer</th>
    <th>Rennzeit (MM:SS:MI)</th>
    <th>Reifen</th>
    <th>DNF</th>
    <th>Gesamtzeit</th>
    <th>Pos</th>
    <th>Punkte</th>
    <th></th>
</tr>
</thead>

<tbody>

<?php foreach ($existing as $e): ?>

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

    <td>
        <input class="form-control time-input"
               placeholder="01:23:45"
               value="<?= htmlspecialchars($e['Zeit']) ?>">
    </td>

    <td>
        <input class="form-control tire-input"
               value="<?= htmlspecialchars($e['Reifen']) ?>">
    </td>

    <td class="text-center">
        <input type="checkbox" class="dnf-input"
               <?= !empty($e['Ausfall']) ? 'checked' : '' ?>>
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
const fahrerData = <?= json_encode($fahrer) ?>;
const punkteSchema = [20,18,16,14,12,10,9,8,7,6,5,4,3,2,1];

function parseTimeToCs(input) {
    if (!input) return 0;

    input = input.toString().trim();

    let m = input.match(/^(\d{1,2}):(\d{2}):(\d{2})$/);
    if (m) {
        return (parseInt(m[1]) * 6000) +
               (parseInt(m[2]) * 100) +
               parseInt(m[3]);
    }

    if (/^\d+$/.test(input)) return parseInt(input);

    return 0;
}

function calcGesamtzeit(timeCs, tires, dnf) {
    if (dnf) return Infinity;

    timeCs = parseInt(timeCs) || 0;
    tires  = parseInt(tires) || 0;

    return timeCs + (tires * 100);
}

function formatZeit(cs) {
    if (!isFinite(cs)) return 'DNF';

    let min = Math.floor(cs / 6000);
    let sec = Math.floor((cs % 6000) / 100);
    let mi  = cs % 100;

    return `${String(min).padStart(2,'0')}:${String(sec).padStart(2,'0')}:${String(mi).padStart(2,'0')}`;
}

/**
 * Nur Anzeige berechnen (OHNE SORT)
 */
function updateRanking() {

    $('.race-row').each(function () {

        let row = $(this);

        let time = row.find('.time-input').val();
        let tires = row.find('.tire-input').val();
        let dnf = row.find('.dnf-input').is(':checked');

        let timeCs = parseTimeToCs(time);
        let total = calcGesamtzeit(timeCs, tires, dnf);

        row.data('total', total);
        row.find('.gesamtzeit span').text(formatZeit(total));
    });
}

/**
 * 🔥 SORTIERUNG nur manuell (Button / Enter)
 */
function sortTable() {

    let rows = $('.race-row').get();

    rows.sort((a, b) => {
        return ($(a).data('total') || 0) - ($(b).data('total') || 0);
    });

    let pos = 1;

    $('#raceTable tbody').append(rows);

    $('.race-row').each(function () {

        let row = $(this);

        let total = row.data('total');
        let pts = (pos <= punkteSchema.length) ? punkteSchema[pos - 1] : 0;

        row.find('.pos span').text(pos++);
        row.find('.punkte span').text(isFinite(total) ? pts : 0);
    });
}

function initSelect2() {
    $('.driver-select').select2({
        placeholder: "Fahrer wählen",
        allowClear: true
    });
}

function newRow() {

    let options = fahrerData.map(f =>
        `<option value="${f.ID}">
            ${f.Nachname} ${f.Vorname}
        </option>`
    ).join('');

    return `
<tr class="race-row">

    <td>
        <select class="form-select driver-select">
            <option value="">-- Fahrer --</option>
            ${options}
        </select>
    </td>

    <td>
        <input class="form-control time-input" placeholder="01:23:45">
    </td>

    <td>
        <input class="form-control tire-input" value="0">
    </td>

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

$(function () {

    initSelect2();
    updateRanking();

    /**
     * nur rechnen
     */
    $(document).on('input change', '.time-input, .tire-input, .dnf-input', function () {
        updateRanking();
    });

    /**
     * SORT BUTTON
     */
    $('#sortBtn').on('click', function () {
        updateRanking();
        sortTable();
    });

    /**
     * ENTER = SORT
     */
    $(document).on('keydown', '.time-input, .tire-input', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            updateRanking();
            sortTable();
        }
    });

    $('#addRow').on('click', function () {
        $('#raceTable tbody').append(newRow());
        initSelect2();
    });

    $(document).on('click', '.removeRow', function () {
        $(this).closest('tr').remove();
    });
});
</script>

</body>
</html>