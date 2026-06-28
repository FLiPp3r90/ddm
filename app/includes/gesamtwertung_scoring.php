<?php

/** Virtual placement when a driver did not participate in a finished race. */
const GESAMTWERTUNG_VIRTUAL_POS = 777;

/**
 * @param array<int, array{pos:int, punkte?:int}> $daten keyed by RennOrtID
 * @param list<array{RoID:int|string}> $orte
 */
function gesamtwertungPlacementSum(array $daten, array $orte): int
{
    $sum = 0;

    foreach ($orte as $o) {
        $roId = (int)$o['RoID'];
        if (isset($daten[$roId])) {
            $sum += (int)$daten[$roId]['pos'];
        } else {
            $sum += GESAMTWERTUNG_VIRTUAL_POS;
        }
    }

    return $sum;
}

/**
 * @param list<array{gesamt:int, platz_sum:int}> $entries
 * @return list<array{gesamt:int, platz_sum:int, platz:int}>
 */
function gesamtwertungAssignRanks(array $entries): array
{
    usort($entries, static function (array $a, array $b): int {
        if ($a['gesamt'] !== $b['gesamt']) {
            return $b['gesamt'] <=> $a['gesamt'];
        }

        return $a['platz_sum'] <=> $b['platz_sum'];
    });

    $platz = 1;
    $letztePunkte = null;
    $letztePlatzSum = null;
    $offset = 0;

    foreach ($entries as &$entry) {
        if ($letztePunkte !== null && (
            $entry['gesamt'] < $letztePunkte
            || ($entry['gesamt'] === $letztePunkte && $entry['platz_sum'] > $letztePlatzSum)
        )) {
            $platz += 1 + $offset;
            $offset = 0;
        } elseif ($letztePunkte !== null
            && $entry['gesamt'] === $letztePunkte
            && $entry['platz_sum'] === $letztePlatzSum
        ) {
            $offset++;
        }

        $entry['platz'] = $platz;
        $letztePunkte = $entry['gesamt'];
        $letztePlatzSum = $entry['platz_sum'];
    }
    unset($entry);

    return $entries;
}
