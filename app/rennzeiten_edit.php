<?php
require_once __DIR__ . '/database.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

$rennenID = intval($_GET['rennen'] ?? 0);
if ($rennenID <= 0) {
    die("Ungültiges Rennen");
}

/** Rennen */
$stmt = $mysqli->prepare("
    SELECT r.*, o.RoName
    FROM rennen r
    LEFT JOIN rennorte o ON r.RennOrtID = o.RoID
    WHERE r.RennID = ?
");
$stmt->bind_param("i", $rennenID);
$stmt->execute();
$rennen = $stmt->get_result()->fetch_assoc();


/** Fahrer */
$fahrerRes = $mysqli->query("
    SELECT ID, Vorname, Nachname
    FROM personal
    ORDER BY Nachname
");

$fahrerListe = [];
while ($f = $fahrerRes->fetch_assoc()) {
    $fahrerListe[] = $f;
}


/** bereits genutzte Fahrer */
$existingRes = $mysqli->query("
    SELECT FahrerID
    FROM rennzeiten
    WHERE RennID = $rennenID
");

$usedFahrer = [];
while ($r = $existingRes->fetch_assoc()) {
    $usedFahrer[] = (int)$r['FahrerID'];
}


/** =========================
 *  ZEIT FUNKTIONEN
 *  ========================= */

function formatZeit($value) {

    $value = str_pad((string)$value, 6, "0", STR_PAD_LEFT);

    $min = substr($value, 0, 2);
    $sec = substr($value, 2, 2);
    $mi  = substr($value, 4, 2);

    return $min . ":" . $sec . ":" . $mi;
}

function parseZeit($input) {

    $parts = explode(':', $input);
    if (count($parts) !== 3) return 0;

    $min = str_pad((int)$parts[0], 2, "0", STR_PAD_LEFT);
    $sec = str_pad((int)$parts[1], 2, "0", STR_PAD_LEFT);
    $mi  = str_pad((int)$parts[2], 2, "0", STR_PAD_LEFT);

    return (int)($min . $sec . $mi);
}


/** =========================
 *  SAVE
 *  ========================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fahrerIDs = $_POST['FahrerID'] ?? [];
    $zeiten    = $_POST['Zeit'] ?? [];
    $reifen    = $_POST['Reifen'] ?? [];

    $fahrerDaten = [];

    foreach ($fahrerIDs as $i => $fahrerIDRaw) {

        $fahrerID = intval($fahrerIDRaw);
        $zeit     = parseZeit($zeiten[$i] ?? '00:00:00');
        $reifenW  = intval($reifen[$i] ?? 0);

        if ($fahrerID <= 0) continue;

        /** Verein holen */
        $vstmt = $mysqli->prepare("SELECT VID FROM personal WHERE ID = ?");
        $vstmt->bind_param("i", $fahrerID);
        $vstmt->execute();
        $vereinID = $vstmt->get_result()->fetch_assoc()['VID'] ?? 0;

        /** GZeit (numerisch korrekt) */
        $gzeit = (int)$zeit + ((int)$reifenW * 100);

        $fahrerDaten[] = [
            'fahrerID' => $fahrerID,
            'vereinID' => $vereinID,
            'zeit'     => $zeit,
            'gzeit'    => $gzeit,
            'reifen'   => $reifenW
        ];
    }

    /** Sortierung nach GZeit */
    usort($fahrerDaten, function($a, $b) {

        if ($a['gzeit'] == $b['gzeit']) {
            return $a['fahrerID'] <=> $b['fahrerID'];
        }

        return $a['gzeit'] <=> $b['gzeit'];
    });

    $punkteMap = [20,18,16,14,12,10,9,8,7,6,5,4,3,2,1];

    $stmt = $mysqli->prepare("
        INSERT INTO rennzeiten
        (RennID, FahrerID, VereinID, Zeit, GZeit, Reifen, Pos, Punkte)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            VereinID = VALUES(VereinID),
            Zeit      = VALUES(Zeit),
            GZeit     = VALUES(GZeit),
            Reifen    = VALUES(Reifen),
            Pos       = VALUES(Pos),
            Punkte    = VALUES(Punkte)
    ");

    /** 🔥 FIX: Pos sauber durchnummerieren */
    $pos = 1;

    foreach ($fahrerDaten as $i => $d) {

        $punkte = $punkteMap[$i] ?? 0;

        $stmt->bind_param(
            "iiiiiiii",
            $rennenID,
            $d['fahrerID'],
            $d['vereinID'],
            $d['zeit'],
            $d['gzeit'],
            $d['reifen'],
            $pos,
            $punkte
        );

        $stmt->execute();
        $pos++;
    }

    header("Location: rennzeiten_edit.php?rennen=" . $rennenID);
    exit;
}


/** =========================
 *  ANZEIGE
 *  ========================= */

$stmt = $mysqli->prepare("
    SELECT rz.*, p.Vorname, p.Nachname
    FROM rennzeiten rz
    LEFT JOIN personal p ON rz.FahrerID = p.ID
    WHERE rz.RennID = ?
    ORDER BY CAST(rz.GZeit AS UNSIGNED) ASC, rz.FahrerID ASC
");
$stmt->bind_param("i", $rennenID);
$stmt->execute();
$ergebnisseRes = $stmt->get_result();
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

    selects.forEach(sel => {
        if (sel.value) selected.push(Number(sel.value));
    });

    selects.forEach(sel => {

        let current = Number(sel.value);

        for (let opt of sel.options) {

            if (!opt.value) continue;

            let val = Number(opt.value);

            opt.disabled =
                selected.includes(val) &&
                val !== current;
        }
    });
}

function addFahrer() {

    const container = document.getElementById("fahrerContainer");

    const html = `
    <div class="row mb-2 align-items-end">

        <div class="col-md-4">
            <select name="FahrerID[]" class="form-select"
                    onchange="updateFahrerOptions()" required>
                <option value="">Fahrer wählen</option>
                <?php foreach ($fahrerListe as $f): ?>
                    <option value="<?= $f['ID'] ?>">
                        <?= htmlspecialchars($f['Nachname'] . ', ' . $f['Vorname']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-2">
            <input type="text" name="Zeit[]" class="form-control"
                   placeholder="MM:SS:MI" pattern="[0-9]{2}:[0-9]{2}:[0-9]{2}" required>
        </div>

        <div class="col-md-2">
            <input type="number" name="Reifen[]" class="form-control" placeholder="Reifen">
        </div>

        <div class="col-md-2">
            <button type="button" class="btn btn-danger"
                onclick="this.parentElement.parentElement.remove(); updateFahrerOptions();">
                Entfernen
            </button>
        </div>

    </div>`;

    container.insertAdjacentHTML('beforeend', html);
    updateFahrerOptions();
}

window.onload = function () {
    updateFahrerOptions();
};
</script>

</head>

<body class="container mt-4">

<h2>Ergebnisse</h2>

<hr>

<form method="POST">

    <div id="fahrerContainer"></div>

    <button type="button" class="btn btn-secondary mb-3" onclick="addFahrer()">
        + Fahrer hinzufügen
    </button>

    <button type="submit" class="btn btn-success">
        Speichern
    </button>

</form>

<hr>

<h4>Ergebnisse</h4>

<table class="table table-bordered">
    <thead>
        <tr>
            <th>Pos</th>
            <th>Fahrer</th>
            <th>Zeit</th>
            <th>Gesamtzeit</th>
            <th>Reifen</th>
            <th>Punkte</th>
        </tr>
    </thead>

    <tbody>
        <?php while ($row = $ergebnisseRes->fetch_assoc()): ?>
        <tr>
            <td><?= $row['Pos'] ?></td>
            <td><?= htmlspecialchars($row['Nachname'] . ', ' . $row['Vorname']) ?></td>
            <td><?= formatZeit($row['Zeit']) ?></td>
            <td><?= formatZeit($row['GZeit']) ?></td>
            <td><?= $row['Reifen'] ?></td>
            <td><?= $row['Punkte'] ?></td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>

</body>
</html>