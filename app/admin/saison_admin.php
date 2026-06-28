<?php
require_once __DIR__ . '/../includes/admin_init.php';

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

$navCurrent = 'saison_admin.php';

$pageTitle = 'Saisons verwalten';
require __DIR__ . '/../includes/head.php';
?>
</head>
<body class="container py-4 mb-5">

<?php require __DIR__ . '/../includes/nav-admin.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="ddm-page-title mb-0">Saisons verwalten</h1>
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

<div class="ddm-table-wrap">
<div class="table-responsive">
<table class="table table-striped table-hover ddm-table mb-0">
<thead>
<tr>
    <th class="center">Jahr</th>
    <th class="num">Rennen</th>
    <th class="num">Mit Ergebnissen</th>
    <th class="center">Status</th>
    <th>Abgeschlossen am</th>
    <th class="actions">Aktion</th>
</tr>
</thead>
<tbody>
<?php foreach ($jahre as $j): ?>
<?php
$abgeschlossen = (int)$j['Abgeschlossen'] === 1;
$jahr = (int)$j['Jahr'];
?>
<tr>
    <td class="center"><strong><?= $jahr ?></strong></td>
    <td class="num"><?= (int)$j['Rennen'] ?></td>
    <td class="num"><?= (int)$j['RennenMitErgebnissen'] ?></td>
    <td class="center">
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
    <td class="actions">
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
</div>
</div>

<?php endif; ?>

</body>
</html>
