<?php
require_once __DIR__ . '/database.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

$rennenID = intval($_GET['rennen'] ?? 0);
if ($rennenID <= 0) {
    die("Ungültiges Rennen");
}

/** Rennen laden */
$stmt = $mysqli->prepare("
    SELECT r.*, o.RoName
    FROM rennen r
    LEFT JOIN rennorte o ON r.RennOrtID = o.RoID
    WHERE r.RennID = ?
");
$stmt->bind_param("i", $rennenID);
$stmt->execute();
$rennen = $stmt->get_result()->fetch_assoc();

/** Fahrer laden */
$fahrerRes = $mysqli->query("
    SELECT ID, Vorname, Nachname
    FROM personal
    ORDER BY Nachname
");

$fahrerListe = [];
while ($f = $fahrerRes->fetch_assoc()) {
    $fahrerListe[] = $f;
}

/** SPEICHERN (REBUILD LOGIK) */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fahrerIDs = $_POST['FahrerID'] ?? [];
    $zeiten    = $_POST['Zeit'] ?? [];
    $reifen    = $_POST['Reifen'] ?? [];

    $fahrerDaten = [];

    /** 1. Daten sammeln */
    foreach ($fahrerIDs as $i => $fahrerIDRaw) {

        $fahrerID = intval($fahrerIDRaw);
        $zeit     = intval($zeiten[$i] ?? 0);
        $reifenW  = intval($reifen[$i] ?? 0);

        if ($fahrerID <= 0) continue;

        /** Verein holen */
        $vstmt = $mysqli->prepare("SELECT VID FROM personal WHERE ID = ?");
        $vstmt->bind_param("i", $fahrerID);
        $vstmt->execute();
        $vereinID = $vstmt->get_result()->fetch_assoc()['VID'] ?? 0;

        /** GZeit berechnen */
        $gzeit = (int)$zeit + ((int)$reifenW * 100);

        $fahrerDaten[] = [
            'fahrerID' => $fahrerID,
            'vereinID' => $vereinID,
            'zeit'     => $zeit,
            'gzeit'    => $gzeit,
            'reifen'   => $reifenW
        ];
    }

    /** 2. Sortierung (GZeit + Tie-Breaker) */
    usort($fahrerDaten, function($a, $b) {

        if ($a['gzeit'] == $b['gzeit']) {
            return $a['fahrerID'] <=> $b['fahrerID'];
        }

        return $a['gzeit'] <=> $b['gzeit'];
    });

    /** 3. Punkte */
    $punkteMap = [20,18,16,14,12,10,9,8,7,6,5,4,3,2,1];

    /** 4. REBUILD: alte Daten löschen */
    $del = $mysqli->prepare("DELETE FROM rennzeiten WHERE RennID = ?");
    $del->bind_param("i", $rennenID);
    $del->execute();

    /** 5. Neu speichern */
    $stmt = $mysqli->prepare("
        INSERT INTO rennzeiten
        (RennID, FahrerID, VereinID, Zeit, GZeit, Reifen, Pos, Punkte)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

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

/** Anzeige: IMMER nach GZeit */
$stmt = $mysqli->prepare("
    SELECT rz.*, p.Vorname, p.Nachname
    FROM rennzeiten rz
    LEFT JOIN personal p ON rz.FahrerID = p.ID
    WHERE rz.RennID = ?
    ORDER BY rz.GZeit ASC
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
function addFahrer() {

    const container = document.getElementById("fahrerContainer");

    const html = `
    <div class="row mb-2 align-items-end">

        <div class="col-md-4">
            <select name="FahrerID[]" class="form-select" required>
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
                   placeholder="MMSSMI" pattern="[0-9]{5,6}" required>
        </div>

        <div class="col-md-2">
            <input type="number" name="Reifen[]" class="form-control" placeholder="Reifen">
        </div>

        <div class="col-md-2">
            <button type="button" class="btn btn-danger"
                onclick="this.parentElement.parentElement.remove()">
                Entfernen
            </button>
        </div>

    </div>`;

    container.insertAdjacentHTML('beforeend', html);
}
</script>

</head>

<body class="container mt-4">

<h2>
    Ergebnisse: <?= htmlspecialchars($rennen['RoName']) ?>
    (<?= htmlspecialchars($rennen['RennDatum']) ?>)
</h2>

<hr>

<form method="POST">

    <div id="fahrerContainer"></div>

    <button type="button" class="btn btn-secondary mb-3" onclick="addFahrer()">
        + Fahrer hinzufügen
    </button>

    <button type="submit" class="btn btn-success">
        Speichern (Neuberechnung)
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
            <th>GZeit</th>
            <th>Reifen</th>
            <th>Punkte</th>
        </tr>
    </thead>

    <tbody>
        <?php while ($row = $ergebnisseRes->fetch_assoc()): ?>
        <tr>
            <td><?= $row['Pos'] ?></td>
            <td><?= htmlspecialchars($row['Nachname'] . ', ' . $row['Vorname']) ?></td>
            <td><?= $row['Zeit'] ?></td>
            <td><?= $row['GZeit'] ?></td>
            <td><?= $row['Reifen'] ?></td>
            <td><?= $row['Punkte'] ?></td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>

</body>
</html>