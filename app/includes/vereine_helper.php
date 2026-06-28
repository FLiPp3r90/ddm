<?php

/**
 * Vereine/Rennteams, die bei der Fahrer-Zuordnung wählbar sind.
 *
 * @return list<array{VereinID: int|string, Name: string, Aktiv: int|string}>
 */
function vereineSelectableForPersonal(mysqli $mysqli, int $currentVid = 0): array
{
    if ($currentVid > 0) {
        $stmt = $mysqli->prepare('
            SELECT VereinID, Name, Aktiv
            FROM vereine
            WHERE Aktiv = 1 OR VereinID = ?
            ORDER BY Name
        ');
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param('i', $currentVid);
    } else {
        $stmt = $mysqli->prepare('
            SELECT VereinID, Name, Aktiv
            FROM vereine
            WHERE Aktiv = 1
            ORDER BY Name
        ');
        if (!$stmt) {
            return [];
        }
    }

    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

function vereinIsAssignable(mysqli $mysqli, int $vid, int $currentVid = 0): bool
{
    if ($vid <= 0) {
        return false;
    }

    if ($currentVid > 0 && $vid === $currentVid) {
        $stmt = $mysqli->prepare('SELECT VereinID FROM vereine WHERE VereinID = ? LIMIT 1');
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('i', $vid);
        $stmt->execute();
        $ok = (bool)$stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $ok;
    }

    $stmt = $mysqli->prepare('SELECT VereinID FROM vereine WHERE VereinID = ? AND Aktiv = 1 LIMIT 1');
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('i', $vid);
    $stmt->execute();
    $ok = (bool)$stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $ok;
}
