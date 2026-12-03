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

$today = date('Y-m-d');
$action = (isset($_POST['action']) ? $_POST['action'] : '');

if ($action === 'add') {
    $courtIds = [];
    $resC = sqlsrv_query($conn, "SELECT id FROM courts WHERE venue_id = ?", array($vid));
    while ($r = sqlsrv_fetch_array($resC, SQLSRV_FETCH_ASSOC)) {
        $courtIds[] = (int)$r['id'];
    }

    $courtPick = (isset($_POST['court_id']) ? $_POST['court_id'] : '');
    $date = (isset($_POST['block_date']) ? trim($_POST['block_date']) : '');
    $start = (isset($_POST['start_hour']) ? (int)$_POST['start_hour'] : -1);
    $end = (isset($_POST['end_hour']) ? (int)$_POST['end_hour'] : -1);
    $reason = (isset($_POST['reason']) ? trim($_POST['reason']) : '');

    $targets = ($courtPick === 'all') ? $courtIds : (in_array((int)$courtPick, $courtIds) ? [(int)$courtPick] : []);
    if (empty($targets) || strlen($date) !== 10 || !strtotime($date) || $date < $today || $start < 0 || $end > 24 || $end <= $start) {
        $_SESSION['flash_error'] = 'Choose a valid court, date (today or later), and time range.';
        header("Location: blocks.php");
        exit;
    }

    foreach ($targets as $cid) {
        sqlsrv_query($conn, "INSERT INTO court_blocks (court_id, block_date, start_hour, end_hour, reason) VALUES (?, ?, ?, ?, ?)", array($cid, $date, $start, $end, $reason !== '' ? $reason : null));
    }
    $_SESSION['flash_success'] = 'Hours blocked. Players can no longer book them.';
} elseif ($action === 'delete') {
    $bid = (isset($_POST['id']) ? (int)$_POST['id'] : 0);
    sqlsrv_query($conn, "DELETE cb FROM court_blocks AS cb JOIN courts AS c ON c.id = cb.court_id WHERE cb.id = ? AND c.venue_id = ?", array($bid, $vid));
    $_SESSION['flash_success'] = 'Block removed.';
}

header("Location: blocks.php");
exit;
?>
