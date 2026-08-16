<?php
$rennzeitenEmbedded = defined('RENZEITEN_EMBEDDED') && RENZEITEN_EMBEDDED;

if (!$rennzeitenEmbedded) {
    require_once __DIR__ . '/../includes/admin_init.php';
} elseif (!isset($mysqli)) {
    require_once __DIR__ . '/../database.php';
}

require_once __DIR__ . '/../includes/rennzeiten_scoring.php';
require_once __DIR__ . '/../includes/saison_helper.php';

if ($rennzeitenEmbedded) {
    $rennenID = (int)($_GET['id'] ?? $_POST['rennen'] ?? 0);
} else {
    $rennenID = (int)($_GET['rennen'] ?? $_POST['rennen'] ?? 0);
}

if ($rennenID <= 0) {
    die('Ungültiges Rennen');
}

/* =========================================================
   CSRF
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!function_exists('csrfToken')) {
    function csrfToken(): string
    {
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('verifyCsrf')) {
    function verifyCsrf(): void
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            die('Ungültiges Sicherheitstoken. Bitte Seite neu laden.');
        }
    }
}

function redirectSelf(int $rennenID, array $params = []): void
{
    $query = http_build_query($params);
    $suffix = $query !== '' ? '?' . $query : '';

    if (defined('RENZEITEN_EMBEDDED') && RENZEITEN_EMBEDDED) {
        header('Location: rennen_edit.php?id=' . $rennenID . $suffix . '#ergebnisse');
    } else {
        header('Location: rennzeiten_edit.php?rennen=' . $rennenID . $suffix);
    }
    exit;
}

function editEntryUrl(int $rennenID, int $fahrerID): string
{
    if (defined('RENZEITEN_EMBEDDED') && RENZEITEN_EMBEDDED) {
        return 'rennen_edit.php?id=' . $rennenID . '&edit=' . $fahrerID . '#ergebnisse';
    }

    return 'rennzeiten_edit.php?rennen=' . $rennenID . '&edit=' . $fahrerID;
}

function listUrl(int $rennenID): string
{
    if (defined('RENZEITEN_EMBEDDED') && RENZEITEN_EMBEDDED) {
        return 'rennen_edit.php?id=' . $rennenID . '#ergebnisse';
    }

    return 'rennzeiten_edit.php?rennen=' . $rennenID;
}

$formAction = $rennzeitenEmbedded
    ? 'rennen_edit.php?id=' . $rennenID . '#ergebnisse'
    : '';

/* =========================================================
   RENNEN
========================================================= */

$stmt = $mysqli->prepare('
    SELECT r.*, o.RoName, YEAR(r.RennDatum) AS RennJahr
    FROM rennen r
    LEFT JOIN rennorte o ON r.RennOrtID = o.RoID
    WHERE r.RennID = ?
');
$stmt->bind_param('i', $rennenID);
$stmt->execute();
$rennen = $stmt->get_result()->fetch_assoc();

if (!$rennen) {
    die('Rennen nicht gefunden');
}

$rennenJahr = (int)($rennen['RennJahr'] ?? 0);
if ($rennenJahr <= 0) {
    die('Ungültiges Renndatum — Jahr konnte nicht aus rennen.RennDatum ermittelt werden.');
}

$rennenBeendet = (int)($rennen['Beendet'] ?? 0) === 1;
$ergebnisseBearbeitbar = !$rennenBeendet;
$beendetMessage = isset($_GET['beendet_ok']) ? 'Rennen-Status wurde aktualisiert.' : '';
$gesperrtMessage = isset($_GET['gesperrt']) ? rennenErgebnisseGesperrtMeldung() : '';

/* =========================================================
   RENNEN ABGESCHLOSSEN
========================================================= */

if (isset($_POST['toggle_beendet'])) {
    verifyCsrf();

    $beendet = (int)($_POST['beendet'] ?? 0) === 1 ? 1 : 0;
    $stmtBeendet = $mysqli->prepare('
        UPDATE rennen
        SET Beendet = ?, BeendetAm = IF(? = 1, NOW(), NULL)
        WHERE RennID = ?
    ');
    $stmtBeendet->bind_param('iii', $beendet, $beendet, $rennenID);
    $stmtBeendet->execute();

    redirectSelf($rennenID, ['beendet_ok' => 1]);
}

/* =========================================================
   DELETE
========================================================= */

if (isset($_POST['delete_id'])) {
    verifyCsrf();

    if (!$ergebnisseBearbeitbar) {
        redirectSelf($rennenID, ['gesperrt' => 1]);
    }

    $deleteId = (int)$_POST['delete_id'];
    if ($deleteId > 0) {
        $stmtDel = $mysqli->prepare('
            DELETE FROM rennzeiten
            WHERE RennID = ? AND FahrerID = ?
        ');
        $stmtDel->bind_param('ii', $rennenID, $deleteId);
        $stmtDel->execute();
        rennzeitenRecalculateStoredRace($mysqli, $rennenID);
    }

    redirectSelf($rennenID);
}

/* =========================================================
   HELPERS
========================================================= */

function renderFahrerRow(array $fahrerListe, array $row = []): string
{
    $fid = (int)($row['FahrerID'] ?? 0);
    $ausfall = !empty($row['AusfallRaw']) || (int)($row['Ausfall'] ?? 0) === 1;

    if ($ausfall) {
        $zeit = '';
    } elseif (array_key_exists('ZeitRaw', $row)) {
        $zeit = (string)$row['ZeitRaw'];
    } else {
        $zeit = isset($row['Zeit']) ? rennzeitenFormatZeit($row['Zeit']) : '';
    }

    $reifen = $ausfall ? 0 : (int)($row['Reifen'] ?? 0);

    ob_start();
    ?>
    <div class="row g-2 mb-3 align-items-end fahrer-row">
        <div class="col-md-3">
            <label class="form-label d-md-none small text-muted mb-1">Fahrer</label>
            <select name="FahrerID[]" class="form-select" onchange="updateFahrerOptions()"
                    aria-label="Fahrer">
                <option value="">Fahrer wählen</option>
                <?php foreach ($fahrerListe as $f): ?>
                    <option value="<?= (int)$f['ID'] ?>" <?= (int)$f['ID'] === $fid ? 'selected' : '' ?>>
                        <?= htmlspecialchars($f['Nachname'] . ' ' . $f['Vorname']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-2">
            <label class="form-label d-md-none small text-muted mb-1">Zeit (MM:SS:MI)</label>
            <input name="Zeit[]" class="form-control zeit-input" placeholder="00:00:00"
                   inputmode="numeric" autocomplete="off" spellcheck="false"
                   maxlength="8" pattern="\d{2}:\d{2}:\d{2}"
                   aria-label="Zeit im Format MM:SS:MI"
                   value="<?= htmlspecialchars($zeit) ?>"<?= $ausfall ? ' readonly' : '' ?>>
        </div>

        <div class="col-md-2">
            <label class="form-label d-md-none small text-muted mb-1">Reifen</label>
            <input name="Reifen[]" type="number" min="0" step="1"
                   class="form-control reifen-input text-center" placeholder="0"
                   inputmode="numeric" aria-label="Anzahl Reifen"
                   value="<?= $reifen > 0 ? $reifen : '' ?>"<?= $ausfall ? ' readonly' : '' ?>>
        </div>

        <div class="col-md-1 text-center">
            <label class="form-label d-md-none small text-muted mb-1">DNF</label>
            <input type="hidden" name="Ausfall[]" class="ausfall-value" value="<?= $ausfall ? '1' : '0' ?>">
            <input type="checkbox" class="form-check-input dnf-checkbox mt-2"
                   aria-label="Did not finish"<?= $ausfall ? ' checked' : '' ?>>
        </div>

        <div class="col-md-2">
            <button type="button" class="btn btn-danger w-100"
                    onclick="this.closest('.row').remove(); updateFahrerOptions();">
                Entfernen
            </button>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

/* =========================================================
   FAHRERLISTE
========================================================= */

$stmtFahrer = $mysqli->prepare('
    SELECT ID, Vorname, Nachname, VID
    FROM personal
    WHERE Aktiv = 1
       OR ID IN (SELECT FahrerID FROM rennzeiten WHERE RennID = ?)
    ORDER BY Nachname, Vorname
');
$stmtFahrer->bind_param('i', $rennenID);
$stmtFahrer->execute();
$fahrerListe = $stmtFahrer->get_result()->fetch_all(MYSQLI_ASSOC);

$vidByFahrer = [];
foreach ($fahrerListe as $f) {
    $vidByFahrer[(int)$f['ID']] = (int)$f['VID'];
}

/* =========================================================
   EDIT
========================================================= */

$editErrors = [];
$editingFahrerID = (int)($_GET['edit'] ?? 0);
$editForm = null;

if (isset($_POST['edit_save'])) {
    verifyCsrf();

    if (!$ergebnisseBearbeitbar) {
        redirectSelf($rennenID, ['gesperrt' => 1]);
    }

    $editingFahrerID = (int)($_POST['edit_id'] ?? 0);
    $ausfall = (int)($_POST['ausfall'] ?? 0) === 1;
    $editForm = [
        'zeit' => trim((string)($_POST['zeit'] ?? '')),
        'reifen' => max(0, (int)($_POST['reifen'] ?? 0)),
        'ausfall' => $ausfall,
    ];

    if ($editingFahrerID <= 0) {
        $editErrors[] = 'Ungültiger Fahrer.';
    } else {
        $stmtExists = $mysqli->prepare('
            SELECT VereinID
            FROM rennzeiten
            WHERE RennID = ? AND FahrerID = ?
        ');
        $stmtExists->bind_param('ii', $rennenID, $editingFahrerID);
        $stmtExists->execute();
        $existingRow = $stmtExists->get_result()->fetch_assoc();

        if (!$existingRow) {
            $editErrors[] = 'Eintrag nicht gefunden.';
        } elseif ($ausfall) {
            $updatedEntry = [
                'fid' => $editingFahrerID,
                'vid' => (int)$existingRow['VereinID'],
                'zeit' => RENNZEITEN_DNF_ZEIT,
                'reifen' => 0,
                'ausfall' => true,
            ];
        } elseif ($editForm['zeit'] === '') {
            $editErrors[] = 'Bitte Zeit eingeben oder DNF aktivieren.';
        } else {
            $zeit = rennzeitenParseZeit($editForm['zeit']);
            if ($zeit === null) {
                $editErrors[] = 'Ungültige Zeit "' . $editForm['zeit'] . '".';
            } else {
                $updatedEntry = [
                    'fid' => $editingFahrerID,
                    'vid' => (int)$existingRow['VereinID'],
                    'zeit' => $zeit,
                    'reifen' => $editForm['reifen'],
                    'ausfall' => false,
                ];
            }
        }

        if ($editErrors === [] && isset($updatedEntry)) {
            $existingEntries = [];
            $stmtExisting = $mysqli->prepare('
                SELECT FahrerID, VereinID, Zeit, Reifen, Ausfall
                FROM rennzeiten
                WHERE RennID = ?
            ');
            $stmtExisting->bind_param('i', $rennenID);
            $stmtExisting->execute();
            foreach ($stmtExisting->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
                $fid = (int)$row['FahrerID'];
                $existingEntries[$fid] = [
                    'fid' => $fid,
                    'vid' => (int)$row['VereinID'],
                    'zeit' => (int)$row['Zeit'],
                    'reifen' => (int)$row['Reifen'],
                    'ausfall' => (int)($row['Ausfall'] ?? 0) === 1,
                ];
            }

            $existingEntries[$updatedEntry['fid']] = $updatedEntry;
            $ranked = rennzeitenRankResults(array_values($existingEntries));

            try {
                $jahrStmt = $mysqli->prepare('SELECT YEAR(RennDatum) AS Jahr FROM rennen WHERE RennID = ?');
                $jahrStmt->bind_param('i', $rennenID);
                $jahrStmt->execute();
                $saveJahr = (int)($jahrStmt->get_result()->fetch_assoc()['Jahr'] ?? 0);

                if ($saveJahr <= 0) {
                    throw new RuntimeException('Jahr konnte nicht aus rennen.RennDatum gelesen werden.');
                }

                rennzeitenSaveResults($mysqli, $rennenID, $saveJahr, $ranked);
                redirectSelf($rennenID);
            } catch (Throwable $e) {
                $editErrors[] = $e->getMessage();
            }
        }
    }
}

/* =========================================================
   SAVE
========================================================= */

$saveErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    verifyCsrf();

    if (!$ergebnisseBearbeitbar) {
        $saveErrors[] = rennenErgebnisseGesperrtMeldung();
    } else {

    $fahrerIDs = $_POST['FahrerID'] ?? [];
    $zeiten = $_POST['Zeit'] ?? [];
    $reifenArr = $_POST['Reifen'] ?? [];
    $ausfallArr = $_POST['Ausfall'] ?? [];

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

        $ausfall = (int)($ausfallArr[$i] ?? 0) === 1;

        if ($ausfall) {
            $data[] = [
                'fid' => $fid,
                'vid' => $vidByFahrer[$fid],
                'zeit' => RENNZEITEN_DNF_ZEIT,
                'reifen' => 0,
                'ausfall' => true,
            ];
            continue;
        }

        $zeitInput = trim((string)($zeiten[$i] ?? ''));
        if ($zeitInput === '') {
            $saveErrors[] = 'Bitte Zeit für Fahrer ID ' . $fid . ' eingeben oder DNF aktivieren.';
            continue;
        }

        $zeit = rennzeitenParseZeit($zeitInput);
        if ($zeit === null) {
            $saveErrors[] = 'Ungültige Zeit "' . $zeitInput . '" für Fahrer ID ' . $fid . '.';
            continue;
        }

        $data[] = [
            'fid' => $fid,
            'vid' => $vidByFahrer[$fid],
            'zeit' => $zeit,
            'reifen' => max(0, (int)($reifenArr[$i] ?? 0)),
            'ausfall' => false,
        ];
    }

    if ($saveErrors === [] && $data === []) {
        $saveErrors[] = 'Keine gültigen Fahrer zum Speichern.';
    }

    if ($saveErrors === []) {
        $existingEntries = [];
        $stmtExisting = $mysqli->prepare('
            SELECT FahrerID, VereinID, Zeit, Reifen, Ausfall
            FROM rennzeiten
            WHERE RennID = ?
        ');
        $stmtExisting->bind_param('i', $rennenID);
        $stmtExisting->execute();
        foreach ($stmtExisting->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
            $fid = (int)$row['FahrerID'];
            $existingEntries[$fid] = [
                'fid' => $fid,
                'vid' => (int)$row['VereinID'],
                'zeit' => (int)$row['Zeit'],
                'reifen' => (int)$row['Reifen'],
                'ausfall' => (int)($row['Ausfall'] ?? 0) === 1,
            ];
        }

        foreach ($data as $entry) {
            $existingEntries[$entry['fid']] = $entry;
        }

        $data = rennzeitenRankResults(array_values($existingEntries));

        try {
            $jahrStmt = $mysqli->prepare('SELECT YEAR(RennDatum) AS Jahr FROM rennen WHERE RennID = ?');
            $jahrStmt->bind_param('i', $rennenID);
            $jahrStmt->execute();
            $saveJahr = (int)($jahrStmt->get_result()->fetch_assoc()['Jahr'] ?? 0);

            if ($saveJahr <= 0) {
                throw new RuntimeException('Jahr konnte nicht aus rennen.RennDatum gelesen werden.');
            }

            rennzeitenSaveResults($mysqli, $rennenID, $saveJahr, $data);
            redirectSelf($rennenID);
        } catch (Throwable $e) {
            $saveErrors[] = $e->getMessage();
        }
    }
    }
}

/* =========================================================
   LOAD
========================================================= */

$res = $mysqli->prepare('
    SELECT rz.*, p.Vorname, p.Nachname, v.Name AS Team
    FROM rennzeiten rz
    LEFT JOIN personal p ON p.ID = rz.FahrerID
    LEFT JOIN vereine v ON v.VereinID = rz.VereinID
    WHERE rz.RennID = ?
    ORDER BY rz.GZeit ASC, rz.FahrerID ASC
');
$res->bind_param('i', $rennenID);
$res->execute();
$data = $res->get_result()->fetch_all(MYSQLI_ASSOC);

/* =========================================================
   FORM ROWS (POST bei Fehler, sonst leere Eingabezeile)
========================================================= */

$formRows = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save']) && $saveErrors !== []) {
    $formRows = [];
    $fahrerIDs = $_POST['FahrerID'] ?? [];
    $zeiten = $_POST['Zeit'] ?? [];
    $reifenArr = $_POST['Reifen'] ?? [];
    $ausfallArr = $_POST['Ausfall'] ?? [];

    foreach ($fahrerIDs as $i => $fidRaw) {
        $fid = (int)$fidRaw;
        if ($fid <= 0) {
            continue;
        }

        $formRows[] = [
            'FahrerID' => $fid,
            'ZeitRaw' => trim((string)($zeiten[$i] ?? '')),
            'Reifen' => max(0, (int)($reifenArr[$i] ?? 0)),
            'AusfallRaw' => (int)($ausfallArr[$i] ?? 0) === 1,
        ];
    }
}

if ($ergebnisseBearbeitbar && $formRows === []) {
    $formRows = [[]];
}

/* =========================================================
   USED FAHRER
========================================================= */

$usedFahrer = array_map(static fn(array $row): int => (int)$row['FahrerID'], $data);

if (!$rennzeitenEmbedded):
$pageTitle = 'Rennzeiten';
require __DIR__ . '/../includes/head.php';
?>
</head>

<body class="container py-4 mb-5">
<?php
    $navCurrent = 'rennzeiten_list.php';
    require __DIR__ . '/../includes/nav-admin.php';
?>
<?php endif; ?>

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

function resetRowInputs(row) {
    const zeitInput = row.querySelector('.zeit-input');
    const reifenInput = row.querySelector('.reifen-input');
    const checkbox = row.querySelector('.dnf-checkbox');
    const hidden = row.querySelector('.ausfall-value');

    if (zeitInput) {
        zeitInput.value = '';
        zeitInput.readOnly = false;
        zeitInput.classList.remove('is-invalid');
    }

    if (reifenInput) {
        reifenInput.value = '';
        reifenInput.readOnly = false;
    }

    if (checkbox) {
        checkbox.checked = false;
    }

    if (hidden) {
        hidden.value = '0';
    }
}

function updateDnfRow(row) {
    const checkbox = row.querySelector('.dnf-checkbox');
    const hidden = row.querySelector('.ausfall-value');
    const zeitInput = row.querySelector('.zeit-input');
    const reifenInput = row.querySelector('.reifen-input');
    const isDnf = checkbox && checkbox.checked;

    if (hidden) {
        hidden.value = isDnf ? '1' : '0';
    }

    if (zeitInput) {
        zeitInput.readOnly = isDnf;
        if (isDnf) {
            zeitInput.value = '';
            zeitInput.classList.remove('is-invalid');
        }
    }

    if (reifenInput) {
        reifenInput.readOnly = isDnf;
        if (isDnf) {
            reifenInput.value = '';
        }
    }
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

    const dnfCheckbox = row.querySelector('.dnf-checkbox');
    if (dnfCheckbox && !dnfCheckbox.dataset.bound) {
        dnfCheckbox.dataset.bound = '1';
        dnfCheckbox.addEventListener('change', () => updateDnfRow(row));
        updateDnfRow(row);
    }

    const fahrerSelect = row.querySelector('select[name="FahrerID[]"]');
    if (fahrerSelect && !fahrerSelect.dataset.bound) {
        fahrerSelect.dataset.bound = '1';
        fahrerSelect.addEventListener('change', () => {
            resetRowInputs(row);
            updateFahrerOptions();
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
    resetRowInputs(row);
    attachRowBehavior(row);
    updateFahrerOptions();

    const select = row.querySelector('select[name="FahrerID[]"]');
    if (select) select.focus();
}

function attachEditZeitInput(input) {
    if (!input || input.dataset.bound) {
        return;
    }

    input.dataset.bound = '1';
    input.addEventListener('input', () => formatZeitInput(input));
    input.addEventListener('blur', () => normalizeZeitInput(input));
    input.addEventListener('paste', (e) => {
        e.preventDefault();
        const text = (e.clipboardData || window.clipboardData).getData('text');
        input.value = text.replace(/\D/g, '').slice(0, 6);
        formatZeitInput(input);
        normalizeZeitInput(input);
    });
}

function updateEditDnfForm(form) {
    const checkbox = form.querySelector('.edit-dnf-checkbox');
    const hidden = form.querySelector('.edit-ausfall-value');
    const zeitInput = form.querySelector('.edit-zeit-input');
    const reifenInput = form.querySelector('.edit-reifen-input');
    const isDnf = checkbox && checkbox.checked;

    if (hidden) {
        hidden.value = isDnf ? '1' : '0';
    }

    if (zeitInput) {
        zeitInput.readOnly = isDnf;
        if (isDnf) {
            zeitInput.value = '';
            zeitInput.classList.remove('is-invalid');
        }
    }

    if (reifenInput) {
        reifenInput.readOnly = isDnf;
        if (isDnf) {
            reifenInput.value = '';
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    initAllRows();
    updateFahrerOptions();

    document.querySelectorAll('.edit-zeit-input').forEach(attachEditZeitInput);

    document.querySelectorAll('.edit-entry-form').forEach((form) => {
        const checkbox = form.querySelector('.edit-dnf-checkbox');
        if (checkbox && !checkbox.dataset.bound) {
            checkbox.dataset.bound = '1';
            checkbox.addEventListener('change', () => updateEditDnfForm(form));
            updateEditDnfForm(form);
        }

        form.addEventListener('submit', () => {
            const zeitInput = form.querySelector('.edit-zeit-input');
            if (zeitInput && !zeitInput.readOnly) {
                normalizeZeitInput(zeitInput);
            }
            updateEditDnfForm(form);
        });
    });

    const saveForm = document.querySelector('form input[name="save"]')?.closest('form');
    if (saveForm) {
        saveForm.addEventListener('submit', () => {
            document.querySelectorAll('.fahrer-row').forEach((row) => {
                const zeitInput = row.querySelector('.zeit-input');
                if (zeitInput && !zeitInput.readOnly) {
                    normalizeZeitInput(zeitInput);
                }
                updateDnfRow(row);
            });
        });
    }
});
</script>

<h2 class="ddm-page-title mb-2">
    Ergebnisse <?= (int)$rennenJahr ?>: <?= htmlspecialchars($rennen['RoName'] ?? '') ?>
</h2>

<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <?php if ($rennenBeendet): ?>
        <span class="badge bg-success fs-6">Rennen abgeschlossen</span>
        <?php if (!empty($rennen['BeendetAm'])): ?>
            <small class="text-muted">
                seit <?= htmlspecialchars(date('d.m.Y H:i', strtotime($rennen['BeendetAm']))) ?>
            </small>
        <?php endif; ?>
    <?php else: ?>
        <span class="badge bg-warning text-dark fs-6">Rennen noch offen</span>
        <small class="text-muted">Zählt noch nicht in der Gesamtwertung</small>
    <?php endif; ?>

    <form method="POST" class="ms-auto"
          onsubmit="return confirm(<?= json_encode(
              $rennenBeendet
                  ? 'Rennen wieder öffnen? Es zählt dann nicht mehr in der Gesamtwertung.'
                  : 'Rennen abschließen? Ergebnisse zählen ab dann in der Gesamtwertung.'
          ) ?>);">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
        <input type="hidden" name="rennen" value="<?= $rennenID ?>">
        <input type="hidden" name="toggle_beendet" value="1">
        <input type="hidden" name="beendet" value="<?= $rennenBeendet ? 0 : 1 ?>">
        <?php if ($rennenBeendet): ?>
            <button type="submit" class="btn btn-sm btn-outline-warning">Rennen wieder öffnen</button>
        <?php else: ?>
            <button type="submit" class="btn btn-sm btn-success">Rennen abschließen</button>
        <?php endif; ?>
    </form>
</div>

<?php if ($gesperrtMessage !== ''): ?>
<div class="alert alert-warning"><?= htmlspecialchars($gesperrtMessage) ?></div>
<?php endif; ?>

<?php if ($beendetMessage !== ''): ?>
<div class="alert alert-success"><?= htmlspecialchars($beendetMessage) ?></div>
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

<?php if ($editErrors !== []): ?>
<div class="alert alert-danger">
    <ul class="mb-0">
        <?php foreach ($editErrors as $err): ?>
            <li><?= htmlspecialchars($err) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<?php if ($ergebnisseBearbeitbar): ?>
<form method="POST" class="mb-4" novalidate<?= $formAction !== '' ? ' action="' . htmlspecialchars($formAction) . '"' : '' ?>>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
    <input type="hidden" name="rennen" value="<?= $rennenID ?>">
    <input type="hidden" name="save" value="1">

    <div class="row g-2 mb-1 d-none d-md-flex text-muted small fw-semibold">
        <div class="col-md-3">Fahrer</div>
        <div class="col-md-2">Zeit (MM:SS:MI)</div>
        <div class="col-md-2">Reifen</div>
        <div class="col-md-1">DNF</div>
        <div class="col-md-2"></div>
    </div>

    <div id="fahrerContainer">
        <?php foreach ($formRows as $row): ?>
            <?= renderFahrerRow($fahrerListe, $row) ?>
        <?php endforeach; ?>
    </div>

    <template id="fahrerRowTemplate">
        <?= renderFahrerRow($fahrerListe) ?>
    </template>

    <p class="form-text mt-2 mb-2">
        Zeit nur mit Ziffern eingeben — Doppelpunkte werden automatisch gesetzt (z.&nbsp;B. <kbd>123456</kbd> → <kbd>12:34:56</kbd>).
        Reifen-Strafe: +1 Sekunde pro Reifen.
        DNF-Fahrer erhalten eine Standardzeit und werden ans Ende der Wertung sortiert.
    </p>

    <button type="button" class="btn btn-secondary mt-2" onclick="addFahrer()">
        + Fahrer hinzufügen
    </button>

    <button type="submit" class="btn btn-success mt-2">
        Ergebnisse speichern
    </button>
</form>
<?php else: ?>
<div class="alert alert-info mb-4">
    <?= htmlspecialchars(rennenErgebnisseGesperrtMeldung()) ?>
</div>
<?php endif; ?>

<div class="ddm-table-wrap"><div class="table-responsive">
<table class="table table-striped table-hover ddm-table table-sm mb-0 ddm-table-results">
<thead>
<tr>
    <th class="center ddm-sticky-col">Pos</th>
    <th class="ddm-sticky-col-2">Fahrer</th>
    <th class="wrap">Team</th>
    <th class="ddm-col-zeit">Zeit</th>
    <th class="ddm-col-zeit">Gesamt</th>
    <th class="num">Reifen</th>
    <th class="num">Punkte</th>
    <?php if ($ergebnisseBearbeitbar): ?>
    <th class="actions">Aktion</th>
    <?php endif; ?>
</tr>
</thead>

<tbody>
<?php if ($data === []): ?>
<tr>
    <td colspan="<?= $ergebnisseBearbeitbar ? 8 : 7 ?>" class="empty-row">Noch keine Ergebnisse gespeichert.</td>
</tr>
<?php endif; ?>

<?php foreach ($data as $r): ?>
<?php
    $fahrerID = (int)$r['FahrerID'];
    $isEditing = $ergebnisseBearbeitbar && $editingFahrerID === $fahrerID;
    $ausfall = (int)($r['Ausfall'] ?? 0) === 1;
    $fahrerName = trim(($r['Nachname'] ?? '') . ' ' . ($r['Vorname'] ?? ''));

    if ($isEditing && $editForm !== null) {
        $editAusfall = $editForm['ausfall'];
        $editZeit = $editAusfall ? '' : $editForm['zeit'];
        $editReifen = $editAusfall ? 0 : $editForm['reifen'];
    } else {
        $editAusfall = $ausfall;
        $editZeit = $ausfall ? '' : rennzeitenFormatZeit($r['Zeit']);
        $editReifen = $ausfall ? 0 : (int)$r['Reifen'];
    }
?>
<?php if ($isEditing): ?>
<tr class="table-warning">
    <td colspan="8">
        <form method="POST" class="edit-entry-form" novalidate<?= $formAction !== '' ? ' action="' . htmlspecialchars($formAction) . '"' : '' ?>>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
            <input type="hidden" name="rennen" value="<?= $rennenID ?>">
            <input type="hidden" name="edit_id" value="<?= $fahrerID ?>">
            <input type="hidden" name="edit_save" value="1">

            <div class="row g-2 align-items-end">
                <div class="col-12 mb-1">
                    <strong><?= htmlspecialchars($fahrerName) ?></strong>
                    <span class="text-muted ms-2">Pos <?= (int)$r['Pos'] ?> · <?= htmlspecialchars($r['Team'] ?? '-') ?></span>
                </div>

                <div class="col-md-3">
                    <label class="form-label small text-muted mb-1">Zeit (MM:SS:MI)</label>
                    <input type="text" name="zeit" class="form-control edit-zeit-input"
                           placeholder="00:00:00" inputmode="numeric" autocomplete="off"
                           maxlength="8" pattern="\d{2}:\d{2}:\d{2}"
                           value="<?= htmlspecialchars($editZeit) ?>"<?= $editAusfall ? ' readonly' : '' ?>>
                </div>

                <div class="col-md-2">
                    <label class="form-label small text-muted mb-1">Reifen</label>
                    <input type="number" name="reifen" min="0" step="1"
                           class="form-control edit-reifen-input text-center"
                           value="<?= $editReifen > 0 ? $editReifen : '' ?>"<?= $editAusfall ? ' readonly' : '' ?>>
                </div>

                <div class="col-md-1 text-center">
                    <label class="form-label small text-muted mb-1 d-block">DNF</label>
                    <input type="hidden" name="ausfall" class="edit-ausfall-value" value="<?= $editAusfall ? '1' : '0' ?>">
                    <input type="checkbox" class="form-check-input edit-dnf-checkbox mt-1"
                           aria-label="Did not finish"<?= $editAusfall ? ' checked' : '' ?>>
                </div>

                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-success">Speichern</button>
                    <a href="<?= htmlspecialchars(listUrl($rennenID)) ?>" class="btn btn-outline-secondary">Abbrechen</a>
                </div>
            </div>
        </form>
    </td>
</tr>
<?php else: ?>
<tr>
    <td class="center num ddm-sticky-col"><?= (int)$r['Pos'] ?></td>
    <td class="ddm-sticky-col-2"><?= htmlspecialchars($fahrerName) ?></td>
    <td class="wrap"><?= htmlspecialchars($r['Team'] ?? '-') ?></td>
    <td class="ddm-col-zeit"><?= rennzeitenFormatResultZeit($r['Zeit'], $ausfall) ?></td>
    <td class="ddm-col-zeit"><?= rennzeitenFormatResultZeit($r['GZeit'], $ausfall) ?></td>
    <td class="num"><?= $ausfall ? '-' : (int)$r['Reifen'] ?></td>
    <td class="num"><strong><?= (int)$r['Punkte'] ?></strong></td>
    <?php if ($ergebnisseBearbeitbar): ?>
    <td class="actions">
        <div class="ddm-action-buttons">
            <a href="<?= htmlspecialchars(editEntryUrl($rennenID, $fahrerID)) ?>"
               class="btn btn-sm btn-primary ddm-btn-icon"
               title="Bearbeiten" aria-label="Bearbeiten">
                <i class="bi bi-pencil" aria-hidden="true"></i>
            </a>
            <form method="POST"<?= $formAction !== '' ? ' action="' . htmlspecialchars($formAction) . '"' : '' ?>
                  onsubmit="return confirm('Eintrag wirklich löschen?');">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                <input type="hidden" name="rennen" value="<?= $rennenID ?>">
                <input type="hidden" name="delete_id" value="<?= $fahrerID ?>">
                <button type="submit" class="btn btn-sm btn-danger ddm-btn-icon"
                        title="Löschen" aria-label="Löschen">
                    <i class="bi bi-trash" aria-hidden="true"></i>
                </button>
            </form>
        </div>
    </td>
    <?php endif; ?>
</tr>
<?php endif; ?>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>

<?php if (!$rennzeitenEmbedded): ?>
</body>
</html>
<?php endif; ?>
