<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/saison_helper.php';

session_start();

if (getenv('APP_ENV') === 'dev') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

$rennenID = (int)($_GET['rennen'] ?? $_POST['rennen'] ?? 0);
if ($rennenID <= 0) {
    die('Ungültiges Rennen');
}

/* =========================================================
   CSRF
========================================================= */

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

function redirectSelf(int $rennenID): void
{
    header('Location: rennzeiten_edit.php?rennen=' . $rennenID);
    exit;
}

/* =========================================================
   RENNEN (früh laden — Saison-Status für Sperre)
========================================================= */

$rennen = loadRennen($mysqli, $rennenID);

if (!$rennen) {
    die('Rennen nicht gefunden');
}

$rennenJahr = (int)($rennen['SaisonJahr'] ?? 0);
if ($rennenJahr <= 0) {
    die('Ungültiges Renndatum — Jahr konnte nicht aus rennen.RennDatum ermittelt werden.');
}

$saisonGesperrt = (int)($rennen['SaisonAbgeschlossen'] ?? 0) === 1;

/* =========================================================
   DELETE
========================================================= */

if (isset($_POST['delete_id'])) {
    verifyCsrf();

    if ($saisonGesperrt) {
        http_response_code(403);
        die(saisonGesperrtMeldung($rennenJahr));
    }

    $deleteId = (int)$_POST['delete_id'];
    if ($deleteId > 0) {
        $stmtDel = $mysqli->prepare('
            DELETE FROM rennzeiten
            WHERE RennID = ? AND FahrerID = ?
        ');
        $stmtDel->bind_param('ii', $rennenID, $deleteId);
        $stmtDel->execute();
    }

    redirectSelf($rennenID);
}

/* =========================================================
   HELPERS
========================================================= */

function formatZeit($v): string
{
    $v = str_pad((string)$v, 6, '0', STR_PAD_LEFT);
    return substr($v, 0, 2) . ':' . substr($v, 2, 2) . ':' . substr($v, 4, 2);
}

function parseZeit(string $input): ?int
{
    $input = trim($input);
    if ($input === '') {
        return null;
    }

    $p = explode(':', $input);
    if (count($p) !== 3) {
        return null;
    }

    if (!ctype_digit($p[0]) || !ctype_digit($p[1]) || !ctype_digit($p[2])) {
        return null;
    }

    return (int)(
        str_pad($p[0], 2, '0', STR_PAD_LEFT) .
        str_pad($p[1], 2, '0', STR_PAD_LEFT) .
        str_pad($p[2], 2, '0', STR_PAD_LEFT)
    );
}

function renderFahrerRow(array $fahrerListe, array $row = [], bool $readonly = false): string
{
    $fid = (int)($row['FahrerID'] ?? 0);
    if (array_key_exists('ZeitRaw', $row)) {
        $zeit = (string)$row['ZeitRaw'];
    } else {
        $zeit = isset($row['Zeit']) ? formatZeit($row['Zeit']) : '';
    }
    $reifen = (int)($row['Reifen'] ?? 0);
    $disabled = $readonly ? ' disabled' : '';
    $readonlyAttr = $readonly ? ' readonly' : '';

    ob_start();
    ?>
    <div class="row g-2 mb-3 align-items-end fahrer-row">
        <div class="col-md-4">
            <label class="form-label d-md-none small text-muted mb-1">Fahrer</label>
            <select name="FahrerID[]" class="form-select" onchange="updateFahrerOptions()"
                    aria-label="Fahrer"<?= $disabled ?>>
                <option value="">Fahrer wählen</option>
                <?php foreach ($fahrerListe as $f): ?>
                    <option value="<?= (int)$f['ID'] ?>" <?= (int)$f['ID'] === $fid ? 'selected' : '' ?>>
                        <?= htmlspecialchars($f['Nachname'] . ' ' . $f['Vorname']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label d-md-none small text-muted mb-1">Zeit (MM:SS:MI)</label>
            <input name="Zeit[]" class="form-control zeit-input" placeholder="00:00:00"
                   inputmode="numeric" autocomplete="off" spellcheck="false"
                   maxlength="8" pattern="\d{2}:\d{2}:\d{2}"
                   aria-label="Zeit im Format MM:SS:MI"
                   value="<?= htmlspecialchars($zeit) ?>"<?= $readonlyAttr ?>>
        </div>

        <div class="col-md-2">
            <label class="form-label d-md-none small text-muted mb-1">Reifen</label>
            <input name="Reifen[]" type="number" min="0" step="1"
                   class="form-control reifen-input text-center" placeholder="0"
                   inputmode="numeric" aria-label="Anzahl Reifen"
                   value="<?= $reifen > 0 ? $reifen : '' ?>"<?= $readonlyAttr ?>>
        </div>

        <?php if (!$readonly): ?>
        <div class="col-md-2">
            <button type="button" class="btn btn-danger w-100"
                    onclick="this.closest('.row').remove(); updateFahrerOptions();">
                Entfernen
            </button>
        </div>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

/* =========================================================
   FAHRERLISTE
========================================================= */

$fahrerListe = $mysqli->query('
    SELECT ID, Vorname, Nachname, VID
    FROM personal
    ORDER BY Nachname, Vorname
')->fetch_all(MYSQLI_ASSOC);

$vidByFahrer = [];
foreach ($fahrerListe as $f) {
    $vidByFahrer[(int)$f['ID']] = (int)$f['VID'];
}

/* =========================================================
   SAVE
========================================================= */

$saveErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    verifyCsrf();

    if ($saisonGesperrt) {
        $saveErrors[] = saisonGesperrtMeldung($rennenJahr);
    } else {
    $fahrerIDs = $_POST['FahrerID'] ?? [];
    $zeiten = $_POST['Zeit'] ?? [];
    $reifenArr = $_POST['Reifen'] ?? [];

    $data = [];
    $seenFahrer = [];

    foreach ($fahrerIDs as $i => $fidRaw) {
        $fid = (int)$fidRaw;
        if ($fid <= 0) {
            continue;
        }

        if (isset($seenFahrer[$fid])) {
            $saveErrors[] = 'Fahrer doppelt ausgewählt (ID ' . $fid . ').';
            continue;
        }
        $seenFahrer[$fid] = true;

        if (!isset($vidByFahrer[$fid])) {
            $saveErrors[] = 'Unbekannter Fahrer (ID ' . $fid . ').';
            continue;
        }

        $zeitInput = trim((string)($zeiten[$i] ?? ''));
        if ($zeitInput === '') {
            $saveErrors[] = 'Bitte Zeit für Fahrer ID ' . $fid . ' eingeben.';
            continue;
        }

        $zeit = parseZeit($zeitInput);
        if ($zeit === null) {
            $saveErrors[] = 'Ungültige Zeit "' . $zeitInput . '" für Fahrer ID ' . $fid . '.';
            continue;
        }

        $reifen = max(0, (int)($reifenArr[$i] ?? 0));
        $gzeit = $zeit + ($reifen * 100);

        $data[] = [
            'fid' => $fid,
            'vid' => $vidByFahrer[$fid],
            'zeit' => $zeit,
            'gzeit' => $gzeit,
            'reifen' => $reifen,
        ];
    }

    if ($saveErrors === [] && $data === []) {
        $saveErrors[] = 'Keine gültigen Fahrer zum Speichern.';
    }

    if ($saveErrors === []) {
        usort($data, static function (array $a, array $b): int {
            if ($a['gzeit'] === $b['gzeit']) {
                return $a['fid'] <=> $b['fid'];
            }
            return $a['gzeit'] <=> $b['gzeit'];
        });

        $points = [20, 18, 16, 14, 12, 10, 9, 8, 7, 6, 5, 4, 3, 2, 1];
        $pos = 0;

        foreach ($data as &$r) {
            $pos++;
            $r['pos'] = $pos;
            $r['punkte'] = $points[$pos - 1] ?? 0;
        }
        unset($r);

        $mysqli->begin_transaction();

        try {
            $jahrStmt = $mysqli->prepare('SELECT YEAR(RennDatum) AS Jahr FROM rennen WHERE RennID = ?');
            $jahrStmt->bind_param('i', $rennenID);
            $jahrStmt->execute();
            $saveJahr = (int)($jahrStmt->get_result()->fetch_assoc()['Jahr'] ?? 0);

            if ($saveJahr <= 0) {
                throw new RuntimeException('Jahr konnte nicht aus rennen.RennDatum gelesen werden.');
            }

            $stmtIns = $mysqli->prepare('
                INSERT INTO rennzeiten
                (RennID, FahrerID, VereinID, Zeit, GZeit, Reifen, Pos, Punkte, YY)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    Zeit     = VALUES(Zeit),
                    GZeit    = VALUES(GZeit),
                    Reifen   = VALUES(Reifen),
                    Pos      = VALUES(Pos),
                    Punkte   = VALUES(Punkte),
                    VereinID = VALUES(VereinID),
                    YY       = VALUES(YY)
            ');

            foreach ($data as $r) {
                $stmtIns->bind_param(
                    'iiiiiiiii',
                    $rennenID,
                    $r['fid'],
                    $r['vid'],
                    $r['zeit'],
                    $r['gzeit'],
                    $r['reifen'],
                    $r['pos'],
                    $r['punkte'],
                    $saveJahr
                );

                if (!$stmtIns->execute()) {
                    throw new RuntimeException('Speichern fehlgeschlagen: ' . $stmtIns->error);
                }
            }

            $mysqli->commit();
            redirectSelf($rennenID);
        } catch (Throwable $e) {
            $mysqli->rollback();
            $saveErrors[] = $e->getMessage();
        }
    }
    }
}

/* =========================================================
   LOAD
========================================================= */

$res = $mysqli->prepare('
    SELECT rz.*, p.Vorname, p.Nachname
    FROM rennzeiten rz
    LEFT JOIN personal p ON p.ID = rz.FahrerID
    WHERE rz.RennID = ?
    ORDER BY rz.GZeit ASC, rz.FahrerID ASC
');
$res->bind_param('i', $rennenID);
$res->execute();
$data = $res->get_result()->fetch_all(MYSQLI_ASSOC);

/* =========================================================
   FORM ROWS (POST bei Fehler, sonst gespeicherte Daten)
========================================================= */

$formRows = $data;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save']) && $saveErrors !== []) {
    $formRows = [];
    $fahrerIDs = $_POST['FahrerID'] ?? [];
    $zeiten = $_POST['Zeit'] ?? [];
    $reifenArr = $_POST['Reifen'] ?? [];

    foreach ($fahrerIDs as $i => $fidRaw) {
        $fid = (int)$fidRaw;
        if ($fid <= 0) {
            continue;
        }

        $formRows[] = [
            'FahrerID' => $fid,
            'ZeitRaw' => trim((string)($zeiten[$i] ?? '')),
            'Reifen' => max(0, (int)($reifenArr[$i] ?? 0)),
        ];
    }
}

/* =========================================================
   USED FAHRER
========================================================= */

$usedFahrer = array_map(static fn(array $row): int => (int)$row['FahrerID'], $data);

?>
<!doctype html>
<html lang="de">
<head>
<meta charset="UTF-8">
<title>Rennzeiten</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
.zeit-input {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 1.1rem;
    letter-spacing: 0.06em;
    max-width: 9rem;
}

.reifen-input {
    max-width: 5.5rem;
}

.zeit-input:focus,
.reifen-input:focus {
    border-color: #0d6efd;
    box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.2);
}

.zeit-input.is-invalid {
    border-color: #dc3545;
}
</style>

<script>
let usedFahrer = <?= json_encode($usedFahrer, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

function formatZeitInput(input) {
    const digits = input.value.replace(/\D/g, '').slice(0, 6);
    let formatted = '';

    if (digits.length <= 2) {
        formatted = digits;
    } else if (digits.length <= 4) {
        formatted = digits.slice(0, 2) + ':' + digits.slice(2);
    } else {
        formatted = digits.slice(0, 2) + ':' + digits.slice(2, 4) + ':' + digits.slice(4);
    }

    input.value = formatted;
    input.classList.toggle('is-invalid', formatted.length > 0 && formatted.length < 8);
}

function normalizeZeitInput(input) {
    const digits = input.value.replace(/\D/g, '');
    if (digits.length === 0) {
        input.classList.remove('is-invalid');
        return;
    }

    const padded = digits.padStart(6, '0').slice(0, 6);
    input.value = padded.slice(0, 2) + ':' + padded.slice(2, 4) + ':' + padded.slice(4);
    input.classList.remove('is-invalid');
}

function attachRowBehavior(row) {
    const zeitInput = row.querySelector('.zeit-input');
    if (zeitInput && !zeitInput.dataset.bound) {
        zeitInput.dataset.bound = '1';
        zeitInput.addEventListener('input', () => formatZeitInput(zeitInput));
        zeitInput.addEventListener('blur', () => normalizeZeitInput(zeitInput));
        zeitInput.addEventListener('paste', (e) => {
            e.preventDefault();
            const text = (e.clipboardData || window.clipboardData).getData('text');
            zeitInput.value = text.replace(/\D/g, '').slice(0, 6);
            formatZeitInput(zeitInput);
            normalizeZeitInput(zeitInput);
        });
    }
}

function initAllRows() {
    document.querySelectorAll('.fahrer-row').forEach(attachRowBehavior);
}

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
    const template = document.getElementById('fahrerRowTemplate');
    const row = template.content.querySelector('.fahrer-row').cloneNode(true);
    document.getElementById('fahrerContainer').appendChild(row);
    attachRowBehavior(row);
    updateFahrerOptions();

    const select = row.querySelector('select[name="FahrerID[]"]');
    if (select) select.focus();
}

document.addEventListener('DOMContentLoaded', () => {
    initAllRows();
    updateFahrerOptions();
});
</script>

</head>

<body class="container py-4">

<h2 class="mb-3">
    Ergebnisse <?= (int)$rennenJahr ?>: <?= htmlspecialchars($rennen['RoName'] ?? '') ?>
</h2>

<?php if ($saisonGesperrt): ?>
<div class="alert alert-warning">
    <?= htmlspecialchars(saisonGesperrtMeldung($rennenJahr)) ?>
    Ergebnisse können nur angesehen werden.
</div>
<?php endif; ?>

<?php if ($saveErrors !== []): ?>
<div class="alert alert-danger">
    <ul class="mb-0">
        <?php foreach ($saveErrors as $err): ?>
            <li><?= htmlspecialchars($err) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<form method="POST" class="mb-4">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
    <input type="hidden" name="rennen" value="<?= $rennenID ?>">
    <?php if (!$saisonGesperrt): ?>
    <input type="hidden" name="save" value="1">
    <?php endif; ?>

    <div class="row g-2 mb-1 d-none d-md-flex text-muted small fw-semibold">
        <div class="col-md-4">Fahrer</div>
        <div class="col-md-3">Zeit (MM:SS:MI)</div>
        <div class="col-md-2">Reifen</div>
        <?php if (!$saisonGesperrt): ?><div class="col-md-2"></div><?php endif; ?>
    </div>

    <div id="fahrerContainer">
        <?php foreach ($formRows as $row): ?>
            <?= renderFahrerRow($fahrerListe, $row, $saisonGesperrt) ?>
        <?php endforeach; ?>
    </div>

    <?php if (!$saisonGesperrt): ?>
    <template id="fahrerRowTemplate">
        <?= renderFahrerRow($fahrerListe) ?>
    </template>

    <p class="form-text mt-2 mb-2">
        Zeit nur mit Ziffern eingeben — Doppelpunkte werden automatisch gesetzt (z.&nbsp;B. <kbd>123456</kbd> → <kbd>12:34:56</kbd>).
        Reifen-Strafe: +1 Sekunde pro Reifen.
    </p>

    <button type="button" class="btn btn-secondary mt-2" onclick="addFahrer()">
        + Fahrer hinzufügen
    </button>

    <button type="submit" class="btn btn-success mt-2">
        Speichern
    </button>
    <?php endif; ?>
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
<?php if ($data === []): ?>
<tr>
    <td colspan="7" class="text-muted">Noch keine Ergebnisse gespeichert.</td>
</tr>
<?php endif; ?>

<?php foreach ($data as $r): ?>
<tr>
    <td><?= (int)$r['Pos'] ?></td>
    <td><?= htmlspecialchars(($r['Nachname'] ?? '') . ' ' . ($r['Vorname'] ?? '')) ?></td>
    <td><?= formatZeit($r['Zeit']) ?></td>
    <td><?= formatZeit($r['GZeit']) ?></td>
    <td><?= (int)$r['Reifen'] ?></td>
    <td><?= (int)$r['Punkte'] ?></td>
    <td>
        <?php if (!$saisonGesperrt): ?>
        <form method="POST" onsubmit="return confirm('Eintrag wirklich löschen?');">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
            <input type="hidden" name="rennen" value="<?= $rennenID ?>">
            <input type="hidden" name="delete_id" value="<?= (int)$r['FahrerID'] ?>">
            <button type="submit" class="btn btn-danger btn-sm">Löschen</button>
        </form>
        <?php else: ?>
        <span class="text-muted">—</span>
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

</body>
</html>
