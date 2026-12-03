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

if (!isset($_SESSION['user_id']) || (isset($_SESSION['role']) ? $_SESSION['role'] : '') !== 'player') {
    header("Location: login.html");
    exit;
}

$uid = (int)$_SESSION['user_id'];
$bid = (isset($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0);

$sqlB = "SELECT b.*, c.name AS court_name, v.name AS venue_name
         FROM bookings b
         JOIN courts c ON c.id = b.court_id
         JOIN venues v ON v.id = c.venue_id
         WHERE b.id = ? AND b.user_id = ? AND b.status = 'confirmed'";
$resB = sqlsrv_query($conn, $sqlB, array($bid, $uid));
$b = sqlsrv_fetch_array($resB, SQLSRV_FETCH_ASSOC);

$startsAt = $b ? strtotime($b['booking_date'] . ' ' . $b['start_hour'] . ':00') : 0;
if (!$b || $startsAt <= time()) {
    $_SESSION['flash_error'] = 'This booking cannot be cancelled.';
} else {
    sqlsrv_query($conn, "DELETE FROM booking_slots WHERE booking_id = ?", array($bid));
    sqlsrv_query($conn, "UPDATE bookings SET status = 'cancelled' WHERE id = ?", array($bid));
    $_SESSION['flash_success'] = "Your booking for {$b['court_name']} at {$b['venue_name']} (Ref {$b['reference']}) was cancelled.";
}

header("Location: dashboard.php");
exit;
?>
