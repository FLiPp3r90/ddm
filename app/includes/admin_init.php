<?php

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/auth.php';

requireAdmin();
requirePasswordChanged();

$baseHref = '../';
