<?php

const RENNZEITEN_POINTS = [20, 18, 16, 14, 12, 10, 9, 8, 7, 6, 5, 4, 3, 2, 1];

/** Default stored time for DNF drivers (99:99:99) — sorts last in rankings. */
const RENNZEITEN_DNF_ZEIT = 999999;

function rennzeitenFormatZeit($v): string
{
    $v = str_pad((string)$v, 6, '0', STR_PAD_LEFT);

    return substr($v, 0, 2) . ':' . substr($v, 2, 2) . ':' . substr($v, 4, 2);
}

function rennzeitenParseZeit(string $input): ?int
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

function rennzeitenFormatResultZeit($v, bool $ausfall = false): string
{
    if ($ausfall) {
        return 'DNF';
    }

    return rennzeitenFormatZeit($v);
}

function rennzeitenCalculateGZeit(int $zeit, int $reifen, bool $ausfall = false): int
{
    if ($ausfall) {
        return RENNZEITEN_DNF_ZEIT;
    }

    return $zeit + (max(0, $reifen) * 100);
}

/**
 * @param array<int, array{fid:int, zeit:int, reifen?:int, ausfall?:bool, vid?:int}> $entries
 * @return list<array{fid:int, vid:int, zeit:int, reifen:int, gzeit:int, ausfall:bool, pos:int, punkte:int}>
 */
function rennzeitenRankResults(array $entries): array
{
    $data = [];

    foreach ($entries as $entry) {
        $fid = (int)($entry['fid'] ?? 0);
        if ($fid <= 0) {
            continue;
        }

        $reifen = max(0, (int)($entry['reifen'] ?? 0));
        $zeit = (int)($entry['zeit'] ?? 0);
        $ausfall = !empty($entry['ausfall']);

        if ($ausfall) {
            $zeit = RENNZEITEN_DNF_ZEIT;
            $reifen = 0;
        }

        $data[] = [
            'fid' => $fid,
            'vid' => (int)($entry['vid'] ?? 0),
            'zeit' => $zeit,
            'reifen' => $reifen,
            'gzeit' => rennzeitenCalculateGZeit($zeit, $reifen, $ausfall),
            'ausfall' => $ausfall,
        ];
    }

    usort($data, static function (array $a, array $b): int {
        if ($a['gzeit'] === $b['gzeit']) {
            return $a['fid'] <=> $b['fid'];
        }

        return $a['gzeit'] <=> $b['gzeit'];
    });

    $count = count($data);
    $i = 0;

    while ($i < $count) {
        $j = $i;
        while ($j + 1 < $count && $data[$j + 1]['gzeit'] === $data[$i]['gzeit']) {
            $j++;
        }

        $tieSize = $j - $i + 1;
        $pos = $i + 1;
        $punkte = RENNZEITEN_POINTS[$pos - 1] ?? 0;

        for ($k = $i; $k <= $j; $k++) {
            $data[$k]['pos'] = $pos;
            $data[$k]['punkte'] = $punkte;
        }

        $i = $j + 1;
    }

    return $data;
}
