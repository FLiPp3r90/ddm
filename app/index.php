<?php

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';

if (isAdminLoggedIn()) {
    header('Location: admin/index.php');
    exit;
}

header('Location: admin/login.php');
exit;
