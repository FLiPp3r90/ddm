#!/usr/bin/env php
<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "testrun.php must be run from the command line.\n");
    exit(1);
}

require_once __DIR__ . '/tests/TestRunner.php';

$runner = new TestRunner();
$suiteFiles = glob(__DIR__ . '/tests/*_test.php') ?: [];

if ($suiteFiles === []) {
    fwrite(STDERR, "No test suites found in tests/.\n");
    exit(1);
}

sort($suiteFiles);

echo "DDM testrun\n";
echo str_repeat('-', 11) . "\n";

foreach ($suiteFiles as $suiteFile) {
    $suiteName = basename($suiteFile, '.php');
    echo "{$suiteName}\n";

    $register = require $suiteFile;
    if (!is_callable($register)) {
        fwrite(STDERR, "Test suite {$suiteFile} must return a callable.\n");
        exit(1);
    }

    $register($runner);
    echo "\n";
}

exit($runner->exitCode());
