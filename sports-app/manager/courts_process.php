<?php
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

session_start();
date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['user_id']) || (isset($_SESSION['role']) ? $_SESSION['role'] : '') !== 'manager') {
    header("Location: ../login.html");
    exit;
}

$uid = (int)$_SESSION['user_id'];
$vid = (isset($_SESSION['manager_branch_id']) ? (int)$_SESSION['manager_branch_id'] : 0);
$resV = sqlsrv_query($conn, "SELECT TOP 1 id FROM venues WHERE id = ? AND manager_id = ?", array($vid, $uid));
$rowV = sqlsrv_fetch_array($resV, SQLSRV_FETCH_ASSOC);
if (!$rowV) {
    $resV = sqlsrv_query($conn, "SELECT TOP 1 id FROM venues WHERE manager_id = ? ORDER BY id", array($uid));
    $rowV = sqlsrv_fetch_array($resV, SQLSRV_FETCH_ASSOC);
}
$vid = $rowV ? (int)$rowV['id'] : 0;

$resSport = sqlsrv_query($conn, "SELECT TOP 1 id FROM sports WHERE name = 'Pickleball'");
$rowSport = sqlsrv_fetch_array($resSport, SQLSRV_FETCH_ASSOC);
$pid = $rowSport ? (int)$rowSport['id'] : 1;

$action = (isset($_POST['action']) ? $_POST['action'] : '');
$cid = (isset($_POST['id']) ? (int)$_POST['id'] : 0);

if ($action === 'save') {
    $cname = (isset($_POST['name']) ? trim($_POST['name']) : '');
    $rate = (isset($_POST['hourly_rate']) ? (float)$_POST['hourly_rate'] : 0);

    if ($cname === '' || strlen($cname) > 80 || $rate <= 0 || $rate > 100000) {
        $_SESSION['flash_error'] = 'Enter a valid court name and hourly rate greater than 0.';
        header("Location: courts.php" . ($cid > 0 ? "?edit=$cid" : ""));
        exit;
    }

    if ($cid > 0) {
        sqlsrv_query($conn, "UPDATE courts SET name = ?, hourly_rate = ? WHERE id = ? AND venue_id = ?", array($cname, $rate, $cid, $vid));
        $_SESSION['flash_success'] = 'Court updated.';
    } else {
        sqlsrv_query($conn, "INSERT INTO courts (venue_id, sport_id, name, hourly_rate) VALUES (?, ?, ?, ?)", array($vid, $pid, $cname, $rate));
        $_SESSION['flash_success'] = 'Court added.';
    }
} elseif ($action === 'toggle') {
    sqlsrv_query($conn, "UPDATE courts SET is_active = 1 - is_active WHERE id = ? AND venue_id = ?", array($cid, $vid));
    $_SESSION['flash_success'] = 'Court visibility updated.';
} elseif ($action === 'delete') {
    $del = sqlsrv_query($conn, "DELETE FROM courts WHERE id = ? AND venue_id = ?", array($cid, $vid));
    if ($del) {
        $_SESSION['flash_success'] = 'Court deleted.';
    } else {
        $_SESSION['flash_error'] = 'This court has booking history and cannot be deleted. Hide it instead.';
    }
}

header("Location: courts.php");
exit;
?>
