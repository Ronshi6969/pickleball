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
$reqId = (isset($_POST['switch_branch_id']) ? (int)$_POST['switch_branch_id'] : 0);

$resCheck = sqlsrv_query($conn, "SELECT id, city FROM venues WHERE id = ? AND manager_id = ?", array($reqId, $uid));
$picked = sqlsrv_fetch_array($resCheck, SQLSRV_FETCH_ASSOC);
if ($picked) {
    $_SESSION['manager_branch_id'] = (int)$picked['id'];
    $_SESSION['flash_success'] = "Switched to {$picked['city']} branch.";
}

$allowed = ['index.php', 'openplays.php', 'courts.php', 'blocks.php', 'bookings.php', 'venue.php'];
$back = basename((isset($_POST['return_to']) ? trim($_POST['return_to']) : 'index.php'));
if (!in_array($back, $allowed)) {
    $back = 'index.php';
}
header("Location: " . $back);
exit;
?>
