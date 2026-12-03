<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Asia/Manila');

//variables for the database details
$serverName = "LAPTOP-9M40AKII\SQLEXPRESS";
$connectionOptions = [
    "Database" => "DLSU",
    "uid" => "",
    "PWD" => "",
    "ReturnDatesAsStrings" => true
];

//connection to the database
$conn = sqlsrv_connect($serverName, $connectionOptions);
if ($conn === false) {
    die(print_r(sqlsrv_errors(), true));
}

function pickleball_id($conn) {
    $sql = "SELECT TOP 1 id FROM sports WHERE name = 'Pickleball'";
    $result = sqlsrv_query($conn, $sql);
    $row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);
    if ($row) {
        return (int)$row['id'];
    }
    return 1;
}

function hour_label($h) {
    return date('g:i A', mktime((int)$h, 0, 0, 1, 1, 2000));
}

function time_label($t) {
    return date('g:i A', strtotime($t));
}

function date_label($d) {
    return date('D, M j, Y', strtotime($d));
}

function money($n) {
    return '₱' . number_format((float)$n, 2);
}
?>
