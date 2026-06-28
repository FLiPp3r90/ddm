<?php

require_once __DIR__ . '/../includes/gesamtwertung_scoring.php';
require_once __DIR__ . '/TestRunner.php';

return static function (TestRunner $t): void {
    $orte = [
        ['RoID' => 1, 'RoName' => 'A'],
        ['RoID' => 2, 'RoName' => 'B'],
    ];

    $t->run('placementSum adds actual positions', function (TestRunner $t) use ($orte): void {
        $sum = gesamtwertungPlacementSum([
            1 => ['pos' => 1, 'punkte' => 20],
            2 => ['pos' => 3, 'punkte' => 16],
        ], $orte);

        $t->assertSame(4, $sum);
    });

    $t->run('placementSum uses 777 for missing races', function (TestRunner $t) use ($orte): void {
        $sum = gesamtwertungPlacementSum([
            1 => ['pos' => 2, 'punkte' => 18],
        ], $orte);

        $t->assertSame(2 + GESAMTWERTUNG_VIRTUAL_POS, $sum);
    });

    $t->run('placementSum uses 777 for each missed race', function (TestRunner $t) use ($orte): void {
        $sum = gesamtwertungPlacementSum([], $orte);

        $t->assertSame(GESAMTWERTUNG_VIRTUAL_POS * 2, $sum);
    });

    $t->run('assignRanks sorts by points then placement sum', function (TestRunner $t): void {
        $ranked = gesamtwertungAssignRanks([
            ['gesamt' => 40, 'platz_sum' => 10],
            ['gesamt' => 50, 'platz_sum' => 999],
            ['gesamt' => 40, 'platz_sum' => 8],
        ]);

        $t->assertSame(50, $ranked[0]['gesamt']);
        $t->assertSame(1, $ranked[0]['platz']);
        $t->assertSame(40, $ranked[1]['gesamt']);
        $t->assertSame(8, $ranked[1]['platz_sum']);
        $t->assertSame(2, $ranked[1]['platz']);
        $t->assertSame(10, $ranked[2]['platz_sum']);
        $t->assertSame(3, $ranked[2]['platz']);
    });

    $t->run('assignRanks ties when points and placement sum match', function (TestRunner $t): void {
        $ranked = gesamtwertungAssignRanks([
            ['gesamt' => 30, 'platz_sum' => 5],
            ['gesamt' => 30, 'platz_sum' => 5],
        ]);

        $t->assertSame(1, $ranked[0]['platz']);
        $t->assertSame(1, $ranked[1]['platz']);
    });
};
