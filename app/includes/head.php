<?php
$pageTitle = $pageTitle ?? 'DDM Rennverwaltung';
$extraHead = $extraHead ?? '';
$baseHref = $baseHref ?? '';
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($pageTitle) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= htmlspecialchars($baseHref) ?>includes/theme.css" rel="stylesheet">
<?php
require_once __DIR__ . '/branding.php';
?>
<?= $extraHead ?>
