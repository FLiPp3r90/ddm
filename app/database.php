<?php
$mysqli = new mysqli(
    '127.0.0.1',
    'mysql_user',
    'mysql_password',
    'usr_web30_1'
);

if ($mysqli->connect_error) {
    die('Connection failed: ' . $mysqli->connect_error);
}
