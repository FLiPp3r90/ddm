<?php
require_once __DIR__ . '/database.php';

session_start();

if (getenv('APP_ENV') === 'dev') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function csrfToken(): string
{
    return $_SESSION['csrf_token'];
}

function verifyCsrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        die('Ungültiges Sicherheitstoken. Bitte Seite neu laden.');
    }
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $jahr = (int)($_POST['jahr'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($jahr <= 0) {
        $error = 'Ungültiges Jahr.';
    } elseif ($action === 'close') {
        $stmt = $mysqli->prepare('
            INSERT INTO saisons (Jahr, Abgeschlossen, AbgeschlossenAm)
            VALUES (?, 1, NOW())
            ON DUPLICATE KEY UPDATE
                Abgeschlossen = 1,
                AbgeschlossenAm = NOW()
        ');
        $stmt->bind_param('i', $jahr);
        if ($stmt->execute()) {
            $message = "Saison {$jahr} wurde abgeschlossen. Meister-Titel zählen ab jetzt in der ewigen Wertung.";
        } else {
            $error = 'Speichern fehlgeschlagen: ' . $stmt->error;
        }
    } elseif ($action === 'open') {
        $stmt = $mysqli->prepare('
            INSERT INTO saisons (Jahr, Abgeschlossen, AbgeschlossenAm)
            VALUES (?, 0, NULL)
            ON DUPLICATE KEY UPDATE
                Abgeschlossen = 0,
                AbgeschlossenAm = NULL
        ');
        $stmt->bind_param('i', $jahr);
        if ($stmt->execute()) {
            $message = "Saison {$jahr} wurde wieder geöffnet. Meister-Titel zählen nicht mehr.";
        } else {
            $error = 'Speichern fehlgeschlagen: ' . $stmt->error;
        }
    } else {
        $error = 'Unbekannte Aktion.';
    }
}

$jahreRes = $mysqli->query('
    SELECT
        YEAR(r.RennDatum) AS Jahr,
        COUNT(DISTINCT r.RennID) AS Rennen,
        COUNT(DISTINCT rz.RennID) AS RennenMitErgebnissen,
        COALESCE(s.Abgeschlossen, 0) AS Abgeschlossen,
        s.AbgeschlossenAm
    FROM rennen r
    LEFT JOIN rennzeiten rz ON rz.RennID = r.RennID
    LEFT JOIN saisons s ON s.Jahr = YEAR(r.RennDatum)
    WHERE r.RennDatum IS NOT NULL
    GROUP BY YEAR(r.RennDatum), s.Abgeschlossen, s.AbgeschlossenAm
    ORDER BY Jahr DESC
');

if (!$jahreRes) {
    die('SQL Fehler: ' . $mysqli->error);
}

$jahre = $jahreRes->fetch_all(MYSQLI_ASSOC);
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="UTF-8">
<title>Saisons verwalten</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container py-4">

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="mb-0">Saisons verwalten</h1>
    <a href="ewige_wertung.php" class="btn btn-outline-secondary">← Ewige Wertung</a>
</div>

<p class="text-muted">
    Meister-, Vize- und Dritte-Titel in der ewigen Wertung werden nur für Saisons gezählt,
    die Sie hier als <strong>abgeschlossen</strong> markieren.
</p>

<?php if ($message !== ''): ?>
<div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<?php if ($error !== ''): ?>
<div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if ($jahre === []): ?>
<div class="alert alert-info">Noch keine Rennen angelegt.</div>
<?php else: ?>

<table class="table table-bordered table-striped">
<thead class="table-dark">
<tr>
    <th>Jahr</th>
    <th>Rennen</th>
    <th>Mit Ergebnissen</th>
    <th>Status</th>
    <th>Abgeschlossen am</th>
    <th>Aktion</th>
</tr>
</thead>
<tbody>
<?php foreach ($jahre as $j): ?>
<?php
$abgeschlossen = (int)$j['Abgeschlossen'] === 1;
$jahr = (int)$j['Jahr'];
?>
<tr>
    <td><strong><?= $jahr ?></strong></td>
    <td><?= (int)$j['Rennen'] ?></td>
    <td><?= (int)$j['RennenMitErgebnissen'] ?></td>
    <td>
        <?php if ($abgeschlossen): ?>
            <span class="badge bg-success">Abgeschlossen</span>
        <?php else: ?>
            <span class="badge bg-warning text-dark">Laufend</span>
        <?php endif; ?>
    </td>
    <td>
        <?= $j['AbgeschlossenAm']
            ? htmlspecialchars(date('d.m.Y H:i', strtotime($j['AbgeschlossenAm'])))
            : '—' ?>
    </td>
    <td>
        <form method="POST" class="d-inline"
              onsubmit="return confirm(<?= json_encode(
                  $abgeschlossen
                      ? "Saison {$jahr} wieder öffnen? Titel werden aus der ewigen Wertung entfernt."
                      : "Saison {$jahr} abschließen? Meister-Titel werden ab jetzt gezählt."
              ) ?>);">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
            <input type="hidden" name="jahr" value="<?= $jahr ?>">
            <?php if ($abgeschlossen): ?>
                <input type="hidden" name="action" value="open">
                <button type="submit" class="btn btn-sm btn-outline-warning">Wieder öffnen</button>
            <?php else: ?>
                <input type="hidden" name="action" value="close">
                <button type="submit" class="btn btn-sm btn-success">Saison abschließen</button>
            <?php endif; ?>
        </form>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<?php endif; ?>

</body>
</html>
