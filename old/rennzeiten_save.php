<?php
require_once __DIR__ . '/database.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

$rennen = intval($_POST['rennen'] ?? 0);
$rows = $_POST['rows'] ?? [];

if (!$rennen || !is_array($rows)) {
    die("❌ Ungültige Daten");
}

function parseTimeToCs($t)
{
    if (!$t) return 0;

    $t = trim($t);

    if (preg_match('/^(\d{1,2}):(\d{2}):(\d{2})$/', $t, $m)) {
        return ($m[1]*6000)+($m[2]*100)+$m[3];
    }

    $d = preg_replace('/\D/','',$t);
    if(!$d) return 0;

    $d = str_pad($d,6,'0',STR_PAD_LEFT);

    return ((int)substr($d,0,2)*6000)
         + ((int)substr($d,2,2)*100)
         + ((int)substr($d,4,2));
}

$res = $mysqli->query("
    SELECT YEAR(RennDatum) AS Y
    FROM rennen
    WHERE RennID = $rennen
    LIMIT 1
");

$yy = intval($res->fetch_assoc()['Y'] ?? 0);

$mysqli->begin_transaction();

try {

    foreach ($rows as $i => $row) {

        $fahrerID = intval($row['fahrer'] ?? 0);
        if (!$fahrerID) continue;

        $zeit = parseTimeToCs($row['zeit'] ?? '');
        $reifen = intval($row['reifen'] ?? 0);
        $dnf = !empty($row['dnf']) ? 1 : 0;

        $pos = intval($row['pos'] ?? 0);
        $punkte = intval($row['punkte'] ?? 0);

        $res = $mysqli->query("
            SELECT VID FROM personal WHERE ID=$fahrerID
        ");

        $vereinID = intval($res->fetch_assoc()['VID'] ?? 0);

        $gzeit = $dnf ? $zeit : $zeit + ($reifen * 100);

        $mysqli->query("
            INSERT INTO rennzeiten
            (VereinID,RennID,FahrerID,YY,Zeit,GZeit,Reifen,Pos,Punkte,Ausfall)
            VALUES
            ($vereinID,$rennen,$fahrerID,$yy,$zeit,$gzeit,$reifen,$pos,$punkte,$dnf)
            ON DUPLICATE KEY UPDATE
                Zeit=VALUES(Zeit),
                GZeit=VALUES(GZeit),
                Reifen=VALUES(Reifen),
                Pos=VALUES(Pos),
                Punkte=VALUES(Punkte),
                Ausfall=VALUES(Ausfall)
        ");
    }

    $mysqli->commit();
    header("Location: rennzeiten_edit.php?rennen=".$rennen);
    exit;

} catch(Exception $e){
    $mysqli->rollback();
    die("❌ SAVE FEHLER: ".$e->getMessage());
}