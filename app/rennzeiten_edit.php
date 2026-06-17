<?php
require_once __DIR__ . '/database.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

$rennenID = (int)($_GET['rennen'] ?? 0);
if ($rennenID <= 0) die("Ungültiges Rennen");

if (isset($_POST['delete_id'])) {

    $deleteId = (int)$_POST['delete_id'];

    $stmtDel = $mysqli->prepare("
        DELETE FROM rennzeiten
        WHERE RennID = ? AND FahrerID = ?
    ");

    $stmtDel->bind_param("ii", $rennenID, $deleteId);
    $stmtDel->execute();

    header("Location: rennzeiten_edit.php?rennen=" . $rennenID);
    exit;
}


/* =========================================================
   HELPERS
========================================================= */

function formatZeit($v): string {
    $v = str_pad((string)$v, 6, "0", STR_PAD_LEFT);
    return substr($v,0,2).":" . substr($v,2,2).":" . substr($v,4,2);
}

function parseZeit($input): int {
    $p = explode(":", $input);
    if (count($p) !== 3) return 0;

    return (int)(
        str_pad($p[0],2,"0",STR_PAD_LEFT) .
        str_pad($p[1],2,"0",STR_PAD_LEFT) .
        str_pad($p[2],2,"0",STR_PAD_LEFT)
    );
}


/* =========================================================
   RENNEN
========================================================= */

$stmt = $mysqli->prepare("
    SELECT r.*, o.RoName
    FROM rennen r
    LEFT JOIN rennorte o ON r.RennOrtID = o.RoID
    WHERE r.RennID = ?
");
$stmt->bind_param("i", $rennenID);
$stmt->execute();
$rennen = $stmt->get_result()->fetch_assoc();


/* =========================================================
   FAHRERLISTE
========================================================= */

$fahrerListe = $mysqli->query("
    SELECT ID, Vorname, Nachname
    FROM personal
    ORDER BY Nachname
")->fetch_all(MYSQLI_ASSOC);


/* =========================================================
   SAVE LOGIK (HIER PASSIERT ALLES RICHTIG)
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fahrerIDs = $_POST['FahrerID'] ?? [];
    $zeiten    = $_POST['Zeit'] ?? [];
    $reifenArr = $_POST['Reifen'] ?? [];

    $data = [];

    foreach ($fahrerIDs as $i => $fidRaw) {

        $fid = (int)$fidRaw;
        if ($fid <= 0) continue;

        $zeit = parseZeit($zeiten[$i] ?? '00:00:00');
        $reifen = (int)($reifenArr[$i] ?? 0);

        // Verein holen
        $v = $mysqli->prepare("SELECT VID FROM personal WHERE ID=?");
        $v->bind_param("i", $fid);
        $v->execute();
        $vid = $v->get_result()->fetch_assoc()['VID'] ?? 0;

        // Gesamtzeit
        $gzeit = $zeit + ($reifen * 100);

        $data[] = [
            'fid' => $fid,
            'vid' => $vid,
            'zeit' => $zeit,
            'gzeit' => $gzeit,
            'reifen' => $reifen
        ];
    }

    /* SORTIERUNG */
    usort($data, function($a, $b) {
        if ($a['gzeit'] === $b['gzeit']) {
            return $a['fid'] <=> $b['fid']; // stabile Tie-Breaker
        }
        return $a['gzeit'] <=> $b['gzeit'];
    });

    $points = [20,18,16,14,12,10,9,8,7,6,5,4,3,2,1];

    $pos = 0;

    foreach ($data as &$r) {
        $pos++;

        $r['pos'] = $pos;
        $r['punkte'] = $points[$pos - 1] ?? 0;
    }
    unset($r);

    /* PUNKTE */
    $points = [20,18,16,14,12,10,9,8,7,6,5,4,3,2,1];

    $pos = 0;
    $realPos = 0;
    $last = null;

    foreach ($data as &$r) {

        $pos++;

        if ($last === null || $r['gzeit'] !== $last) {
            $realPos = $pos;
        }

        $r['pos'] = $realPos;
        $r['punkte'] = $points[$realPos - 1] ?? 0;

        $last = $r['gzeit'];
    }
    unset($r);

    /* DB SAVE */
    $stmtIns = $mysqli->prepare("
        INSERT INTO rennzeiten
        (RennID, FahrerID, VereinID, Zeit, GZeit, Reifen, Pos, Punkte)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            Zeit     = VALUES(Zeit),
            GZeit    = VALUES(GZeit),
            Reifen   = VALUES(Reifen),
            Pos      = VALUES(Pos),
            Punkte   = VALUES(Punkte),
            VereinID = VALUES(VereinID)
    ");

    foreach ($data as $r) {

        $stmtIns->bind_param(
            "iiiiiiii",
            $rennenID,
            $r['fid'],
            $r['vid'],
            $r['zeit'],
            $r['gzeit'],
            $r['reifen'],
            $r['pos'],
            $r['punkte']
        );

        $stmtIns->execute();
    }

    header("Location: rennzeiten_edit.php?rennen=" . $rennenID);
    exit;
}


/* =========================================================
   DATEN LADEN (OHNE RECHNUNG!)
========================================================= */

$res = $mysqli->prepare("
    SELECT rz.*, p.Vorname, p.Nachname
    FROM rennzeiten rz
    LEFT JOIN personal p ON p.ID = rz.FahrerID
    WHERE rz.RennID = ?
    ORDER BY rz.Pos ASC
");
$res->bind_param("i", $rennenID);
$res->execute();

$data = $res->get_result()->fetch_all(MYSQLI_ASSOC);


/* =========================================================
   USED FAHRER
========================================================= */

$usedFahrer = [];
$tmp = $mysqli->query("
    SELECT FahrerID FROM rennzeiten WHERE RennID = $rennenID
");

while ($t = $tmp->fetch_assoc()) {
    $usedFahrer[] = (int)$t['FahrerID'];
}

?>

<!doctype html>
<html lang="de">
<head>
<meta charset="UTF-8">
<title>Rennzeiten</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<script>
let usedFahrer = <?= json_encode($usedFahrer) ?>;

function updateFahrerOptions() {

    const selects = document.querySelectorAll('select[name="FahrerID[]"]');

    let selected = [...usedFahrer.map(Number)];

    selects.forEach(s => {
        if (s.value) selected.push(Number(s.value));
    });

    selects.forEach(sel => {

        let current = Number(sel.value);

        for (let opt of sel.options) {
            if (!opt.value) continue;

            let v = Number(opt.value);

            opt.disabled = selected.includes(v) && v !== current;
        }
    });
}

function addFahrer() {

    document.getElementById("fahrerContainer").insertAdjacentHTML("beforeend", `
    <div class="row g-2 mb-2 align-items-end">

        <div class="col-md-4">
            <select name="FahrerID[]" class="form-select" onchange="updateFahrerOptions()">
                <option value="">Fahrer wählen</option>
                <?php foreach($fahrerListe as $f): ?>
                    <option value="<?= $f['ID'] ?>">
                        <?= htmlspecialchars($f['Nachname']." ".$f['Vorname']) ?>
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
            <button type="button" class="btn btn-danger w-100"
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

<h2 class="mb-3">
    Ergebnisse: <?= htmlspecialchars($rennen['RoName']) ?>
</h2>

<form method="POST" class="mb-4">

    <div id="fahrerContainer"></div>

    <button type="button" class="btn btn-secondary mt-2" onclick="addFahrer()">
        + Fahrer hinzufügen
    </button>

    <button class="btn btn-success mt-2">
        Speichern
    </button>

</form>

<table class="table table-striped">
<thead>
<tr>
    <th>Pos</th>
    <th>Fahrer</th>
    <th>Zeit</th>
    <th>Gesamt</th>
    <th>Reifen</th>
    <th>Punkte</th>
    <th>Aktion</th>
</tr>
</thead>

<tbody>
<?php foreach($data as $r): ?>
<tr>
    <td><?= $r['Pos'] ?></td>
    <td><?= htmlspecialchars($r['Nachname']." ".$r['Vorname']) ?></td>
    <td><?= formatZeit($r['Zeit']) ?></td>
    <td><?= formatZeit($r['GZeit']) ?></td>
    <td><?= $r['Reifen'] ?></td>
    <td><?= $r['Punkte'] ?></td>
<td>
    <form method="POST" onsubmit="return confirm('Eintrag wirklich löschen?');">
        <input type="hidden" name="delete_id" value="<?= $r['FahrerID'] ?>">
        <button class="btn btn-danger btn-sm">
            Löschen
        </button>
    </form>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

</body>
</html>