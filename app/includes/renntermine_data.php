<?php

require_once __DIR__ . '/saison_helper.php';

function renntermineDaysUntil(string $dateYmd): int
{
    $today = new DateTimeImmutable('today');
    $target = new DateTimeImmutable($dateYmd);

    return (int)$today->diff($target)->format('%r%a');
}

function renntermineDaysLabel(int $days): string
{
    return match (true) {
        $days === 0 => 'Heute',
        $days === 1 => 'Morgen',
        $days > 1 => 'in ' . $days . ' Tagen',
        $days === -1 => 'Gestern',
        default => 'vor ' . abs($days) . ' Tagen',
    };
}

function renntermineRaceStatus(bool $beendet, int $daysUntil): string
{
    if ($beendet) {
        return 'beendet';
    }

    if ($daysUntil < 0) {
        return 'vergangen';
    }

    if ($daysUntil === 0) {
        return 'heute';
    }

    return 'bevorstehend';
}

/**
 * @return array{
 *     jahr: int,
 *     saison_abgeschlossen: bool,
 *     saison_status: string,
 *     message: string|null,
 *     heute: string,
 *     naechstes_rennen: array<string, mixed>|null,
 *     termine: list<array<string, mixed>>,
 *     meta: array<string, int>
 * }
 */
function renntermineLoad(mysqli $mysqli, ?int $jahr = null): array
{
    $jahrAngefragt = $jahr !== null;
    $jahr = $jahr ?? (int)date('Y');
    if (!$jahrAngefragt && saisonAbgeschlossen($mysqli, $jahr)) {
        $stmtNaechsteSaison = $mysqli->prepare('
            SELECT MIN(YEAR(r.RennDatum)) AS Jahr
            FROM rennen r
            LEFT JOIN saisons s ON s.Jahr = YEAR(r.RennDatum)
            WHERE YEAR(r.RennDatum) > ?
              AND COALESCE(r.Aktiv, 1) = 1
              AND COALESCE(s.Abgeschlossen, 0) = 0
        ');
        $stmtNaechsteSaison->bind_param('i', $jahr);
        $stmtNaechsteSaison->execute();
        $naechsteSaison = $stmtNaechsteSaison->get_result()->fetch_assoc();
        if (!empty($naechsteSaison['Jahr'])) {
            $jahr = (int)$naechsteSaison['Jahr'];
        }
    }

    $heute = (new DateTimeImmutable('today'))->format('Y-m-d');
    $saisonAbgeschlossen = saisonAbgeschlossen($mysqli, $jahr);

    $stmt = $mysqli->prepare('
        SELECT
            r.RennID,
            r.RennDatum,
            r.RennZeit,
            r.Beendet,
            r.Aktiv,
            o.RoID,
            o.RoName
        FROM rennen r
        JOIN rennorte o ON o.RoID = r.RennOrtID
        WHERE YEAR(r.RennDatum) = ?
          AND COALESCE(r.Aktiv, 1) = 1
        ORDER BY r.RennDatum ASC, r.RennZeit ASC
    ');
    $stmt->bind_param('i', $jahr);
    $stmt->execute();
    $res = $stmt->get_result();

    $termine = [];
    $naechstesRennen = null;
    $anzahlBeendet = 0;
    $anzahlAusstehend = 0;

    while ($row = $res->fetch_assoc()) {
        $beendet = (int)($row['Beendet'] ?? 0) === 1;
        $datum = (string)$row['RennDatum'];
        $tageBis = renntermineDaysUntil($datum);
        $status = renntermineRaceStatus($beendet, $tageBis);
        $zeit = substr((string)($row['RennZeit'] ?? '00:00:00'), 0, 5);

        if ($beendet) {
            $anzahlBeendet++;
        } else {
            $anzahlAusstehend++;
        }

        $istNaechstes = false;
        if (!$saisonAbgeschlossen && !$beendet && $tageBis >= 0 && $naechstesRennen === null) {
            $naechstesRennen = [
                'id' => (int)$row['RennID'],
                'datum' => $datum,
                'datum_formatiert' => date('d.m.Y', strtotime($datum)),
                'zeit' => $zeit,
                'ort' => $row['RoName'],
                'ort_id' => (int)$row['RoID'],
                'tage_bis' => $tageBis,
                'tage_label' => renntermineDaysLabel($tageBis),
            ];
            $istNaechstes = true;
        }

        $termine[] = [
            'id' => (int)$row['RennID'],
            'datum' => $datum,
            'datum_formatiert' => date('d.m.Y', strtotime($datum)),
            'zeit' => $zeit,
            'ort' => $row['RoName'],
            'ort_id' => (int)$row['RoID'],
            'beendet' => $beendet,
            'status' => $status,
            'tage_bis' => $beendet || $tageBis < 0 ? null : $tageBis,
            'tage_label' => $beendet ? null : renntermineDaysLabel($tageBis),
            'ist_naechstes' => $istNaechstes,
        ];
    }

    $saisonStatus = $saisonAbgeschlossen ? 'abgeschlossen' : 'laufend';
    $message = null;

    if ($saisonAbgeschlossen) {
        $message = 'Saison abgeschlossen';
        $naechstesRennen = null;
        foreach ($termine as &$termin) {
            $termin['ist_naechstes'] = false;
            if (!$termin['beendet'] && $termin['tage_bis'] !== null) {
                $termin['tage_bis'] = null;
                $termin['tage_label'] = null;
            }
        }
        unset($termin);
    } elseif ($naechstesRennen === null && $termine !== []) {
        $alleBeendet = $anzahlAusstehend === 0;
        $message = $alleBeendet
            ? 'Alle Rennen der Saison sind beendet.'
            : 'Kein bevorstehendes Rennen geplant.';
    } elseif ($termine === []) {
        $message = 'Für dieses Jahr sind noch keine Renntermine hinterlegt.';
    }

    return [
        'jahr' => $jahr,
        'saison_abgeschlossen' => $saisonAbgeschlossen,
        'saison_status' => $saisonStatus,
        'message' => $message,
        'heute' => $heute,
        'naechstes_rennen' => $naechstesRennen,
        'termine' => $termine,
        'meta' => [
            'anzahl_termine' => count($termine),
            'anzahl_beendet' => $anzahlBeendet,
            'anzahl_ausstehend' => $anzahlAusstehend,
        ],
    ];
}
