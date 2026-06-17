<?php
require_once __DIR__ . '/database.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

$rennenID = (int)($_GET['rennen'] ?? 0);
if ($rennenID <= 0) die("Ungültiges Rennen");


/** =========================
 * RENNEN
 * ========================= */
$stmt = $mysqli->prepare("
    SELECT r.*, o.RoName
    FROM rennen r
    LEFT JOIN rennorte o ON r.RennOrtID = o.RoID
    WHERE r.RennID = ?
");
$stmt->bind_param("i", $rennenID);
$stmt->execute();
$rennen = $stmt->get_result()->fetch_assoc();


/** =========================
 * FAHRER
 * ========================= */
$fahrerListe = $mysqli->query("
    SELECT ID, Vorname, Nachname
    FROM personal
    ORDER BY Nachname
")->fetch_all(MYSQLI_ASSOC);


/** bereits genutzte Fahrer */
$usedFahrer = [];
$resUsed = $mysqli->query("
    SELECT FahrerID FROM rennzeiten WHERE RennID = $rennenID
");

while ($r = $resUsed->fetch_assoc()) {
    $usedFahrer[] = (int)$r['FahrerID'];
}


/** =========================
 * HELPER
 * ========================= */
function formatZeit($v) {
    $v = str_pad((string)$v, 6, "0", STR_PAD_LEFT);
    return substr($v,0,2) . ":" . substr($v,2,2) . ":" . substr($v,4,2);
}

function parseZeit($input) {
    $p = explode(":", $input);
    if (count($p) !== 3) return 0;

    return (int)(
        str_pad($p[0],2,"0",STR_PAD_LEFT) .
        str_pad($p[1],2,"0",STR_PAD_LEFT) .
        str_pad($p[2],2,"0",STR_PAD_LEFT)
    );
}


/** =========================
 * SAVE
 * ========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fahrerIDs = $_POST['FahrerID'] ?? [];
    $zeiten    = $_POST['Zeit'] ?? [];
    $reifen    = $_POST['Reifen'] ?? [];

    $data = [];

    foreach ($fahrerIDs as $i => $fidRaw) {

        $fid = (int)$fidRaw;
        if ($fid <= 0) continue;

        $zeit = parseZeit($zeiten[$i] ?? '00:00:00');
        $reifenW = (int)($reifen[$i] ?? 0);

        $v = $mysqli->prepare("SELECT VID FROM personal WHERE ID=?");
        $v->bind_param("i", $fid);
        $v->execute();
        $vid = $v->get_result()->fetch_assoc()['VID'] ?? 0;

        // 🔥 WICHTIG: Reifen beeinflusst NICHT Ranking
        $gzeit = $zeit;

        $data[] = [
            'fid' => $fid,
            'vid' => $vid,
            'zeit' => $zeit,
            'gzeit' => $gzeit,
            'reifen' => $reifenW
        ];
    }

    /** stabile Sortierung */
    usort($data, function($a,$b){
        $c = $a['gzeit'] <=> $b['gzeit'];
        if ($c !== 0) return $c;
        return $a['fid'] <=> $b['fid'];
    });

    /** Punkte */
    $points = [
        1=>20,2=>18,3=>16,4=>14,5=>12,
        6=>10,7=>9,8=>8,9=>7,10=>6,
        11=>5,12=>4,13=>3,14=>2,15=>1
    ];

    $stmt = $mysqli->prepare("
        INSERT INTO rennzeiten
        (RennID, FahrerID, VereinID, Zeit, GZeit, Reifen, Pos, Punkte)
        VALUES (?,?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE
            Zeit=VALUES(Zeit),
            GZeit=VALUES(GZeit),
            Reifen=VALUES(Reifen),
            Pos=VALUES(Pos),
            Punkte=VALUES(Punkte),
            VereinID=VALUES(VereinID)
    ");

    $pos = 1;

    foreach ($data as $row) {

        $punkte = $points[$pos] ?? 0;

        $stmt->bind_param(
            "iiiiiiii",
            $rennenID,
            $row['fid'],
            $row['vid'],
            $row['zeit'],
            $row['gzeit'],
            $row['reifen'],
            $pos,
            $punkte
        );

        $stmt->execute();
        $pos++;
    }

    header("Location: rennzeiten_edit.php?rennen=".$rennenID);
    exit;
}


/** =========================
 * OUTPUT
 * ========================= */
$res = $mysqli->prepare("
    SELECT rz.*, p.Vorname, p.Nachname
    FROM rennzeiten rz
    LEFT JOIN personal p ON p.ID = rz.FahrerID
    WHERE rz.RennID = ?
");
$res->bind_param("i", $rennenID);
$res->execute();

$data = $res->get_result()->fetch_all(MYSQLI_ASSOC);

/** Ranking stabil */
usort($data, function($a,$b){
    $c = $a['GZeit'] <=> $b['GZeit'];
    if ($c !== 0) return $c;
    return $a['FahrerID'] <=> $b['FahrerID'];
});
?>

<!doctype html>
<html lang="de">
<head>
<meta charset="UTF-8">
<title>Rennzeiten</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
.card-box {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
}
</style>

<script>
let usedFahrer = <?= json_encode($usedFahrer) ?>;

function updateFahrerOptions() {
    const selects = document.querySelectorAll('select[name="FahrerID[]"]');

    let selected = [...usedFahrer.map(Number)];

    selects.forEach(s=>{
        if(s.value) selected.push(Number(s.value));
    });

    selects.forEach(sel=>{
        let cur = Number(sel.value);

        for(let o of sel.options){
            if(!o.value) continue;
            let v = Number(o.value);

            o.disabled = selected.includes(v) && v !== cur;
        }
    });
}

function addFahrer(){

    document.getElementById("fahrerContainer").insertAdjacentHTML("beforeend", `
    <div class="row g-2 align-items-end mb-2">

        <div class="col-md-4">
            <select name="FahrerID[]" class="form-select" onchange="updateFahrerOptions()">
                <option value="">Fahrer wählen</option>
                <?php foreach($fahrerListe as $f): ?>
                    <option value="<?= $f['ID'] ?>">
                        <?= htmlspecialchars($f['Nachname'].", ".$f['Vorname']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-3">
            <input name="Zeit[]" class="form-control" placeholder="MM:SS:MI">
        </div>

        <div class="col-md-2">
            <input name="Reifen[]" type="number" class="form-control" placeholder="Reifen">
        </div>

        <div class="col-md-2">
            <button type="button" class="btn btn-outline-danger w-100"
                onclick="this.closest('.row').remove(); updateFahrerOptions();">
                Entfernen
            </button>
        </div>

    </div>`);

    updateFahrerOptions();
}
</script>
</head>

<body class="container py-4">

<div class="card-box mb-4">
    <h3>Ergebnisse</h3>

    <form method="POST">
        <div id="fahrerContainer"></div>

        <button type="button" class="btn btn-secondary mt-2" onclick="addFahrer()">
            + Fahrer hinzufügen
        </button>

        <button class="btn btn-success mt-2">
            Speichern
        </button>
    </form>
</div>

<div class="card-box">

<h4>Ranking</h4>

<table class="table table-striped">
<thead>
<tr>
    <th>Pos</th>
    <th>Fahrer</th>
    <th>Zeit</th>
    <th>Gesamt</th>
    <th>Reifen</th>
    <th>Punkte</th>
</tr>
</thead>

<tbody>
<?php $pos = 1; ?>
<?php foreach($data as $r): ?>
<tr>
    <td><?= $pos++ ?></td>
    <td><?= htmlspecialchars($r['Nachname']." ".$r['Vorname']) ?></td>
    <td><?= formatZeit($r['Zeit']) ?></td>
    <td><?= formatZeit($r['GZeit']) ?></td>
    <td><?= $r['Reifen'] ?></td>
    <td><?= $r['Punkte'] ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

</div>

</body>
</html>