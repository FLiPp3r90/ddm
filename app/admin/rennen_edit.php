<?php
require_once __DIR__ . '/../includes/admin_init.php';
require_once __DIR__ . '/../includes/saison_helper.php';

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

$rennenID = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$isNew = $rennenID <= 0;

$isErgebnissePost = $_SERVER['REQUEST_METHOD'] === 'POST'
    && (isset($_POST['save']) || isset($_POST['delete_id']) || isset($_POST['toggle_beendet']) || isset($_POST['edit_save']));

if (!$isNew && $isErgebnissePost) {
    if (!defined('RENZEITEN_EMBEDDED')) {
        define('RENZEITEN_EMBEDDED', true);
    }
    include __DIR__ . '/rennzeiten_edit.php';
    exit;
}

$orte = $mysqli->query('
    SELECT RoID, RoName FROM rennorte ORDER BY RoName
')->fetch_all(MYSQLI_ASSOC);

$saisonJahre = [];
$saisonRes = $mysqli->query('
    SELECT Jahr FROM saisons
    UNION
    SELECT DISTINCT YEAR(RennDatum) AS Jahr FROM rennen
    ORDER BY Jahr DESC
');
while ($saisonRow = $saisonRes->fetch_assoc()) {
    $saisonJahre[] = (int)$saisonRow['Jahr'];
}
$saisonJahre[] = (int)date('Y');
$saisonJahre[] = (int)date('Y') + 1;
$saisonJahre = array_values(array_unique($saisonJahre));
rsort($saisonJahre);

$error = '';
$message = '';
$rennen = null;
$editable = true;

if (!$isNew) {
    $rennen = loadRennen($mysqli, $rennenID);
    if (!$rennen) {
        die('Rennen nicht gefunden');
    }
    $editable = (int)$rennen['SaisonAbgeschlossen'] !== 1;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isErgebnissePost) {
    verifyCsrf();

    if (!$isNew && !isRennenEditable($mysqli, $rennenID)) {
        $error = saisonGesperrtMeldung((int)($rennen['SaisonJahr'] ?? 0));
        $editable = false;
    } else {
        $rennOrtID = (int)($_POST['RennOrtID'] ?? 0);
        $rennDatum = trim((string)($_POST['RennDatum'] ?? ''));
        $rennZeit = trim((string)($_POST['RennZeit'] ?? '00:00'));
        $aktiv = isset($_POST['Aktiv']) ? 1 : 0;
        $ausgewaehlteSaison = $isNew
            ? (int)($_POST['SaisonJahr'] ?? 0)
            : 0;

        if ($rennOrtID <= 0) {
            $error = 'Bitte einen Rennort wählen.';
        } elseif ($rennDatum === '') {
            $error = 'Bitte ein Renndatum eingeben.';
        } else {
            $datum = DateTime::createFromFormat('!Y-m-d', $rennDatum);
            $zielJahr = $datum ? (int)$datum->format('Y') : 0;

            if ($zielJahr <= 0 || !$datum || $datum->format('Y-m-d') !== $rennDatum) {
                $error = 'Ungültiges Renndatum.';
            } elseif ($isNew && $ausgewaehlteSaison !== $zielJahr) {
                $error = 'Das Renndatum muss innerhalb der ausgewählten Saison liegen.';
            } elseif (saisonAbgeschlossen($mysqli, $zielJahr)) {
                $error = saisonGesperrtMeldung($zielJahr)
                    . ' Ein Rennen kann nicht in einer abgeschlossenen Saison angelegt oder verschoben werden.';
            } else {
                if (strlen($rennZeit) === 5) {
                    $rennZeit .= ':00';
                }

                $mysqli->begin_transaction();
                $saisonStmt = $mysqli->prepare('INSERT IGNORE INTO saisons (Jahr) VALUES (?)');
                $saisonStmt->bind_param('i', $zielJahr);
                $saisonErstellt = $saisonStmt->execute();

                if ($isNew) {
                    $stmt = $mysqli->prepare('
                        INSERT INTO rennen (RennOrtID, RennDatum, RennZeit, Aktiv)
                        VALUES (?, ?, ?, ?)
                    ');
                    $stmt->bind_param('issi', $rennOrtID, $rennDatum, $rennZeit, $aktiv);
                } else {
                    $stmt = $mysqli->prepare('
                        UPDATE rennen
                        SET RennOrtID = ?, RennDatum = ?, RennZeit = ?, Aktiv = ?
                        WHERE RennID = ?
                    ');
                    $stmt->bind_param('issii', $rennOrtID, $rennDatum, $rennZeit, $aktiv, $rennenID);
                }

                if ($saisonErstellt && $stmt->execute()) {
                    $mysqli->commit();
                    if ($isNew) {
                        header('Location: rennen_list.php?jahr=' . $zielJahr . '&saved=1');
                    } else {
                        header('Location: rennen_edit.php?id=' . $rennenID . '&saved=1');
                    }
                    exit;
                }

                $mysqli->rollback();
                $error = 'Speichern fehlgeschlagen: ' . $stmt->error;
            }
        }
    }

    if (!$isNew && $rennen) {
        $rennen['RennOrtID'] = (int)($_POST['RennOrtID'] ?? $rennen['RennOrtID']);
        $rennen['RennDatum'] = $_POST['RennDatum'] ?? $rennen['RennDatum'];
        $rennen['RennZeit'] = $_POST['RennZeit'] ?? $rennen['RennZeit'];
        $rennen['Aktiv'] = isset($_POST['Aktiv']) ? 1 : 0;
    } elseif ($isNew && $error !== '') {
        $rennen = [
            'RennOrtID' => (int)($_POST['RennOrtID'] ?? 0),
            'RennDatum' => $_POST['RennDatum'] ?? '',
            'RennZeit' => $_POST['RennZeit'] ?? '00:00',
            'Aktiv' => isset($_POST['Aktiv']) ? 1 : 0,
            'RoName' => '',
            'SaisonJahr' => (int)($_POST['SaisonJahr'] ?? 0),
            'SaisonAbgeschlossen' => 0,
        ];
    }
}

if (!$isNew && $rennen === null) {
    $rennen = loadRennen($mysqli, $rennenID);
    $editable = $rennen && (int)$rennen['SaisonAbgeschlossen'] !== 1;
}

if (isset($_GET['saved'])) {
    $message = 'Rennen gespeichert.';
}

$form = $rennen ?? [
    'RennOrtID' => 0,
    'RennDatum' => date('Y-m-d'),
    'RennZeit' => '10:00:00',
    'Aktiv' => 1,
    'RoName' => '',
    'SaisonJahr' => (int)($_POST['SaisonJahr'] ?? date('Y')),
    'SaisonAbgeschlossen' => 0,
];

$gesperrt = !$isNew && (int)($form['SaisonAbgeschlossen'] ?? 0) === 1;
$readonly = $gesperrt || !$editable;
$navCurrent = 'rennen_list.php';

$pageTitle = $isNew ? 'Neues Rennen' : 'Rennen bearbeiten';
require __DIR__ . '/../includes/head.php';
?>
</head>
<body class="container py-4 mb-5">

<?php require __DIR__ . '/../includes/nav-admin.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="ddm-page-title mb-0"><?= $isNew ? 'Neues Rennen' : 'Rennen bearbeiten' ?></h1>
</div>

<?php if ($message !== ''): ?>
<div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<?php if ($error !== ''): ?>
<div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if ($gesperrt): ?>
<div class="alert alert-warning">
    <?= htmlspecialchars(saisonGesperrtMeldung((int)$form['SaisonJahr'])) ?>
    Stammdaten dieses Rennens können nur angesehen werden. Ergebnisse können weiter unten bearbeitet werden.
</div>
<?php endif; ?>

<form method="POST" id="rennen-stammdaten">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
    <input type="hidden" name="id" value="<?= $rennenID ?>">

    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label">Rennort</label>
            <select name="RennOrtID" class="form-select" required <?= $readonly ? 'disabled' : '' ?>>
                <option value="">Bitte wählen</option>
                <?php foreach ($orte as $o): ?>
                    <option value="<?= (int)$o['RoID'] ?>"
                        <?= (int)$form['RennOrtID'] === (int)$o['RoID'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($o['RoName']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($readonly): ?>
                <input type="hidden" name="RennOrtID" value="<?= (int)$form['RennOrtID'] ?>">
            <?php endif; ?>
        </div>

        <div class="col-md-3">
            <label class="form-label">Datum</label>
            <input type="date" name="RennDatum" class="form-control" required
                   value="<?= htmlspecialchars(substr((string)$form['RennDatum'], 0, 10)) ?>"
                   <?= $readonly ? 'readonly' : '' ?>>
        </div>

        <div class="col-md-3">
            <label class="form-label">Zeit</label>
            <input type="time" name="RennZeit" class="form-control" required
                   value="<?= htmlspecialchars(substr((string)$form['RennZeit'], 0, 5)) ?>"
                   <?= $readonly ? 'readonly' : '' ?>>
        </div>

        <div class="col-md-3">
            <label class="form-label">Saison</label>
            <?php if ($isNew): ?>
                <select name="SaisonJahr" id="saison-jahr" class="form-select" required>
                    <?php foreach ($saisonJahre as $jahr): ?>
                        <option value="<?= $jahr ?>" <?= (int)$form['SaisonJahr'] === $jahr ? 'selected' : '' ?>>
                            <?= $jahr ?><?= $jahr === (int)date('Y') + 1 ? ' (kommende Saison)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php else: ?>
                <input type="text" class="form-control" readonly
                       value="<?= (int)($form['SaisonJahr'] ?? 0) ?: '—' ?>">
            <?php endif; ?>
        </div>

        <div class="col-md-3 d-flex align-items-end">
            <div class="form-check">
                <input type="checkbox" name="Aktiv" class="form-check-input" id="aktiv"
                       <?= (int)($form['Aktiv'] ?? 1) === 1 ? 'checked' : '' ?>
                       <?= $readonly ? 'disabled' : '' ?>>
                <label class="form-check-label" for="aktiv">Aktiv</label>
            </div>
            <?php if ($readonly && (int)($form['Aktiv'] ?? 0) === 1): ?>
                <input type="hidden" name="Aktiv" value="1">
            <?php endif; ?>
        </div>
    </div>

    <div class="mt-4">
        <?php if (!$readonly): ?>
            <button type="submit" class="btn btn-success">Rennen speichern</button>
        <?php endif; ?>
    </div>
</form>

<?php if ($isNew): ?>
<script>
document.getElementById('saison-jahr').addEventListener('change', function () {
    const datum = document.querySelector('[name="RennDatum"]');
    const monatTag = datum.value.slice(5) || '01-01';
    datum.value = `${this.value}-${monatTag}`;
});
</script>
<?php endif; ?>

<?php if (!$isNew): ?>
<hr class="my-5">
<div id="ergebnisse">
<?php
if (!defined('RENZEITEN_EMBEDDED')) {
    define('RENZEITEN_EMBEDDED', true);
}
include __DIR__ . '/rennzeiten_edit.php';
?>
</div>
<?php endif; ?>

</body>
</html>
