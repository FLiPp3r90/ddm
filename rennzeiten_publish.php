<?php
require_once __DIR__ . '/database.php';

$rennID = intval($_POST['rennen'] ?? 0);

if ($rennID > 0) {

    $mysqli->query("
        UPDATE rennen
        SET Published = 1
        WHERE RennID = $rennID
    ");
}

header("Location: rennergebnis.php?rennen=$rennID");
exit;