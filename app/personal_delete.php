<?php
require_once __DIR__ . '/database.php';

$id = intval($_POST['id'] ?? 0);

if ($id > 0) {

    $stmt = $mysqli->prepare("DELETE FROM personal WHERE ID = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

header("Location: personal_list.php");
exit;