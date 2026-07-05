<?php

require_once __DIR__ . '/ewige_wertung_data.php';
require_once __DIR__ . '/branding.php';

/**
 * @param list<array<string, mixed>> $standings
 */
function ewigeWertungPdfHtml(array $standings, string $search, int $total): string
{
    $generated = date('d.m.Y H:i');
    $subtitle = 'Stand: ' . htmlspecialchars($generated, ENT_QUOTES, 'UTF-8');

    if ($search !== '') {
        $subtitle .= ' · Filter: „' . htmlspecialchars($search, ENT_QUOTES, 'UTF-8') . '“'
            . ' (' . count($standings) . ' von ' . $total . ' Fahrern)';
    } else {
        $subtitle .= ' · ' . count($standings) . ' Fahrer';
    }

    $logoHtml = '';
    $logoUri = ddmLogoDataUri();
    if ($logoUri !== '') {
        $logoHtml = '<div class="pdf-logo"><img src="' . $logoUri . '" alt="DDM"></div>';
    }

    $rowsHtml = '';
    foreach ($standings as $row) {
        $team = trim((string)($row['team'] ?? ''));
        if ($team === '') {
            $team = '–';
        }

        $rowsHtml .= '<tr>'
            . '<td class="center">' . (int)($row['rang'] ?? 0) . '</td>'
            . '<td>' . htmlspecialchars((string)($row['name'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td>'
            . '<td>' . htmlspecialchars($team, ENT_QUOTES, 'UTF-8') . '</td>'
            . '<td class="num">' . (int)($row['saisons'] ?? 0) . '</td>'
            . '<td class="center">' . (int)($row['erste_saison'] ?? 0) . '</td>'
            . '<td class="center">' . (int)($row['letzte_saison'] ?? 0) . '</td>'
            . '<td class="num">' . (int)($row['rennen'] ?? 0) . '</td>'
            . '<td class="num">' . (int)($row['siege'] ?? 0) . '</td>'
            . '<td class="num">' . (int)($row['zweite'] ?? 0) . '</td>'
            . '<td class="num">' . (int)($row['dritte'] ?? 0) . '</td>'
            . '<td class="num strong">' . (int)($row['punkte'] ?? 0) . '</td>'
            . '<td class="num">' . htmlspecialchars(
                number_format((float)($row['punkte_pro_rennen'] ?? 0), 2, ',', '.'),
                ENT_QUOTES,
                'UTF-8'
            ) . '</td>'
            . '<td class="center">' . (int)($row['meistertitel'] ?? 0) . ' / '
            . (int)($row['vizetitel'] ?? 0) . ' / '
            . (int)($row['dritte_titel'] ?? 0) . '</td>'
            . '</tr>';
    }

    return '<!DOCTYPE html><html lang="de"><head><meta charset="UTF-8">'
        . '<title>Ewige Wertung</title>'
        . '<style>
            @page { margin: 12mm 10mm; }
            body { font-family: DejaVu Sans, sans-serif; font-size: 8pt; color: #111; }
            .pdf-logo { text-align: center; margin: 0 0 8px; }
            .pdf-logo img { height: 42px; width: auto; }
            h1 { font-size: 14pt; margin: 0 0 4px; color: #1e3a8a; }
            p.meta { margin: 0 0 10px; color: #475569; font-size: 8pt; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid #cbd5e1; padding: 3px 4px; vertical-align: top; }
            th { background: #eff6ff; color: #1e3a8a; font-size: 7pt; text-transform: uppercase; }
            td.num, th.num { text-align: right; }
            td.center, th.center { text-align: center; }
            td.strong { font-weight: bold; }
            tr:nth-child(even) td { background: #f8fafc; }
        </style></head><body>'
        . $logoHtml
        . '<h1>Ewige Wertung</h1>'
        . '<p class="meta">' . $subtitle . '</p>'
        . '<table><thead><tr>'
        . '<th class="center">Pos</th>'
        . '<th>Fahrer</th>'
        . '<th>Team</th>'
        . '<th class="num">Saisons</th>'
        . '<th class="center">Erste</th>'
        . '<th class="center">Letzte</th>'
        . '<th class="num">Rennen</th>'
        . '<th class="num">1.</th>'
        . '<th class="num">2.</th>'
        . '<th class="num">3.</th>'
        . '<th class="num">Punkte</th>'
        . '<th class="num">Ø/Rennen</th>'
        . '<th class="center">Titel M/V/B</th>'
        . '</tr></thead><tbody>'
        . $rowsHtml
        . '</tbody></table></body></html>';
}

function ewigeWertungPdfFilename(string $search): string
{
    if ($search === '') {
        return 'ewige-wertung.pdf';
    }

    $slug = preg_replace('/[^a-z0-9]+/i', '-', $search);
    $slug = trim((string)$slug, '-');
    if ($slug === '') {
        $slug = 'filter';
    }

    return 'ewige-wertung-' . strtolower($slug) . '.pdf';
}

function ewigeWertungPdfStream(mysqli $mysqli, string $search = ''): void
{
    $autoload = dirname(__DIR__) . '/vendor/autoload.php';
    if (!is_readable($autoload)) {
        throw new RuntimeException('PDF-Bibliothek fehlt. Bitte „composer install“ im app-Verzeichnis ausführen.');
    }

    require_once $autoload;

    $search = trim($search);
    $all = ewigeWertungLoad($mysqli);
    $standings = ewigeWertungFilterRows($all, $search);

    if ($standings === []) {
        throw new RuntimeException(
            $search !== '' ? 'Keine Fahrer für diesen Suchfilter gefunden.' : 'Noch keine Ergebnisse vorhanden.'
        );
    }

    $html = ewigeWertungPdfHtml($standings, $search, count($all));

    $options = new Dompdf\Options();
    $options->set('isRemoteEnabled', false);
    $options->set('defaultFont', 'DejaVu Sans');

    $dompdf = new Dompdf\Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'landscape');
    $dompdf->render();

    $filename = ewigeWertungPdfFilename($search);
    $dompdf->stream($filename, ['Attachment' => true]);
}
