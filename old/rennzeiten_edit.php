<?php
require_once __DIR__ . '/database.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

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

<h2>Rennergebnisse</h2>

<form method="post" action="rennzeiten_save.php" id="raceForm">

<input type="hidden" name="rennen" value="<?= $rennID ?>">

<button type="button" class="btn btn-secondary mb-3" id="addRow">
    + Fahrer
</button>

<table class="table table-bordered table-striped" id="raceTable">

<thead class="table-dark">
<tr>
    <th>Fahrer</th>
    <th>Rennzeit</th>
    <th>Reifen</th>
    <th>DNF</th>
    <th>Gesamt</th>
    <th>Pos</th>
    <th>Punkte</th>
    <th>Verein Snapshot</th>
    <th></th>
</tr>
</thead>

<tbody>

<?php foreach ($existing as $e): ?>

<?php
if (!$e) continue;

$raw = str_pad((string)($e['Zeit'] ?? 0), 6, '0', STR_PAD_LEFT);

$zeitAnzeige =
    substr($raw,0,2) . ':' .
    substr($raw,2,2) . ':' .
    substr($raw,4,2);
?>

<tr class="race-row">

<td>
    <select class="form-select driver-select">
        <option value="">-- Fahrer --</option>
        <?php foreach ($fahrer as $f): ?>
            <option value="<?= $f['ID'] ?>"
                <?= $f['ID'] == $e['FahrerID'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($f['Nachname'].' '.$f['Vorname']) ?>
            </option>
        <?php endforeach; ?>
    </select>
</td>

<td>
    <input class="form-control time-input"
           value="<?= htmlspecialchars($zeitAnzeige) ?>">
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

<td><?= htmlspecialchars($e['VereinIDSnapshot'] ?? '-') ?></td>

<td>
    <button type="button" class="btn btn-danger btn-sm removeRow">X</button>
</td>

<input type="hidden" class="pos-input">
<input type="hidden" class="punkte-input">

</tr>

<?php endforeach; ?>

</tbody>
</table>

<button type="submit" class="btn btn-success">
    Speichern
</button>

</form>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script>
const punkteSchema = [20,18,16,14,12,10,9,8,7,6,5,4,3,2,1];

function parseTimeToCs(v){
    if(!v) return 0;

    let m = v.match(/^(\d{1,2}):(\d{2}):(\d{2})$/);
    if(m) return (+m[1]*6000)+(+m[2]*100)+(+m[3]);

    let d = v.replace(/\D/g,'');
    if(!d) return 0;

    d = d.padStart(6,'0');

    return (+d.substr(0,2)*6000)
         + (+d.substr(2,2)*100)
         + (+d.substr(4,2));
}

function format(cs){
    if(!isFinite(cs)) return 'DNF';

    let m=Math.floor(cs/6000);
    let s=Math.floor((cs%6000)/100);
    let c=cs%100;

    return `${String(m).padStart(2,'0')}:${String(s).padStart(2,'0')}:${String(c).padStart(2,'0')}`;
}

function updateRanking(){
    let rows=[];

    $('.race-row').each(function(){
        let r=$(this);

        let time=parseTimeToCs(r.find('.time-input').val());
        let tire=parseInt(r.find('.tire-input').val())||0;
        let dnf=r.find('.dnf-input').is(':checked');

        let total = dnf ? Infinity : time + (tire*100);

        rows.push({el:r,total});
    });

    rows.sort((a,b)=>a.total-b.total);

    rows.forEach((r,i)=>{
        let pos=i+1;
        let pts=punkteSchema[i]??0;

        r.el.find('.gesamtzeit span').text(format(r.total));
        r.el.find('.pos span').text(pos);
        r.el.find('.punkte span').text(pts);

        r.el.find('.pos-input').val(pos);
        r.el.find('.punkte-input').val(pts);
    });
}

function rebuildIndexes(){
    $('.race-row').each(function(i){
        let r=$(this);

        r.find('.driver-select').attr('name',`rows[${i}][fahrer]`);
        r.find('.time-input').attr('name',`rows[${i}][zeit]`);
        r.find('.tire-input').attr('name',`rows[${i}][reifen]`);
        r.find('.dnf-input').attr('name',`rows[${i}][dnf]`);
        r.find('.pos-input').attr('name',`rows[${i}][pos]`);
        r.find('.punkte-input').attr('name',`rows[${i}][punkte]`);
    });
}

function newRow(){

    return `
<tr class="race-row">

<td>
<select class="form-select driver-select">
<option value="">-- Fahrer --</option>
<?php foreach ($fahrer as $f): ?>
<option value="<?= $f['ID'] ?>">
<?= htmlspecialchars($f['Nachname'].' '.$f['Vorname']) ?>
</option>
<?php endforeach; ?>
</select>
</td>

<td><input class="form-control time-input"></td>
<td><input class="form-control tire-input" value="0"></td>

<td class="text-center"><input type="checkbox" class="dnf-input"></td>

<td class="gesamtzeit"><span class="badge bg-secondary">-</span></td>
<td class="pos"><span class="badge bg-secondary">-</span></td>
<td class="punkte"><span class="badge bg-secondary">-</span></td>

<td>-</td>

<td>
<button type="button" class="btn btn-danger btn-sm removeRow">X</button>
</td>

<input type="hidden" class="pos-input">
<input type="hidden" class="punkte-input">

</tr>`;
}

$(function(){

    updateRanking();

    $(document).on('input change','.time-input,.tire-input,.dnf-input',updateRanking);

    $('#addRow').click(function(){
        $('#raceTable tbody').append(newRow());
        updateRanking();
    });

    $(document).on('click','.removeRow',function(){
        $(this).closest('tr').remove();
        updateRanking();
    });

    $('form').on('submit',function(){
        updateRanking();
        rebuildIndexes();
    });

});
</script>

</body>
</html>