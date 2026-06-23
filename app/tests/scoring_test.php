<?php

require_once __DIR__ . '/../includes/rennzeiten_scoring.php';
require_once __DIR__ . '/TestRunner.php';

return static function (TestRunner $t): void {
    $t->run('formatZeit pads and formats stored values', function (TestRunner $t): void {
        $t->assertSame('12:34:56', rennzeitenFormatZeit(123456));
        $t->assertSame('00:01:05', rennzeitenFormatZeit(105));
    });

    $t->run('parseZeit accepts MM:SS:MI input', function (TestRunner $t): void {
        $t->assertSame(123456, rennzeitenParseZeit('12:34:56'));
        $t->assertSame(105, rennzeitenParseZeit('00:01:05'));
    });

    $t->run('parseZeit rejects invalid input', function (TestRunner $t): void {
        $t->assertNull(rennzeitenParseZeit(''));
        $t->assertNull(rennzeitenParseZeit('12:34'));
        $t->assertNull(rennzeitenParseZeit('ab:cd:ef'));
    });

    $t->run('calculateGZeit adds one second per tire', function (TestRunner $t): void {
        $t->assertSame(123456, rennzeitenCalculateGZeit(123456, 0));
        $t->assertSame(123556, rennzeitenCalculateGZeit(123456, 1));
        $t->assertSame(124456, rennzeitenCalculateGZeit(123456, 10));
    });

    $t->run('calculateGZeit treats DNF as last place sort key', function (TestRunner $t): void {
        $t->assertSame(RENNZEITEN_DNF_ZEIT, rennzeitenCalculateGZeit(100, 0, true));
    });

    $t->run('rankResults assigns positions and points', function (TestRunner $t): void {
        $ranked = rennzeitenRankResults([
            ['fid' => 3, 'zeit' => 120000, 'reifen' => 0],
            ['fid' => 1, 'zeit' => 110000, 'reifen' => 0],
            ['fid' => 2, 'zeit' => 115000, 'reifen' => 0],
        ]);

        $t->assertSame(1, $ranked[0]['fid']);
        $t->assertSame(1, $ranked[0]['pos']);
        $t->assertSame(20, $ranked[0]['punkte']);

        $t->assertSame(2, $ranked[1]['fid']);
        $t->assertSame(2, $ranked[1]['pos']);
        $t->assertSame(18, $ranked[1]['punkte']);

        $t->assertSame(3, $ranked[2]['fid']);
        $t->assertSame(3, $ranked[2]['pos']);
        $t->assertSame(16, $ranked[2]['punkte']);
    });

    $t->run('rankResults applies tire penalty before sorting', function (TestRunner $t): void {
        $ranked = rennzeitenRankResults([
            ['fid' => 1, 'zeit' => 100000, 'reifen' => 2],
            ['fid' => 2, 'zeit' => 100100, 'reifen' => 0],
        ]);

        $t->assertSame(2, $ranked[0]['fid']);
        $t->assertSame(1, $ranked[1]['fid']);
    });

    $t->run('rankResults breaks ties by driver id', function (TestRunner $t): void {
        $ranked = rennzeitenRankResults([
            ['fid' => 5, 'zeit' => 100000, 'reifen' => 0],
            ['fid' => 2, 'zeit' => 100000, 'reifen' => 0],
        ]);

        $t->assertSame(2, $ranked[0]['fid']);
        $t->assertSame(5, $ranked[1]['fid']);
    });

    $t->run('rankResults sorts DNF drivers after finishers', function (TestRunner $t): void {
        $ranked = rennzeitenRankResults([
            ['fid' => 1, 'zeit' => 50000, 'reifen' => 0, 'ausfall' => true],
            ['fid' => 2, 'zeit' => 200000, 'reifen' => 0],
        ]);

        $t->assertSame(2, $ranked[0]['fid']);
        $t->assertSame(1, $ranked[1]['fid']);
        $t->assertTrue($ranked[1]['ausfall']);
        $t->assertSame(RENNZEITEN_DNF_ZEIT, $ranked[1]['zeit']);
        $t->assertSame(RENNZEITEN_DNF_ZEIT, $ranked[1]['gzeit']);
    });

    $t->run('formatResultZeit shows DNF label', function (TestRunner $t): void {
        $t->assertSame('DNF', rennzeitenFormatResultZeit(999999, true));
        $t->assertSame('12:34:56', rennzeitenFormatResultZeit(123456, false));
    });
};
