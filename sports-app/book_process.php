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

$courtId = (isset($_POST['court_id']) ? (int)$_POST['court_id'] : 0);
$date = (isset($_POST['date']) ? trim($_POST['date']) : '');
$start = (isset($_POST['start_hour']) ? (int)$_POST['start_hour'] : -1);
$end = (isset($_POST['end_hour']) ? (int)$_POST['end_hour'] : -1);
$uid = (int)$_SESSION['user_id'];
$today = date('Y-m-d');
$nowHour = (int)date('G');

$sqlCourt = "SELECT c.id, c.hourly_rate, v.opening_hour, v.closing_hour
             FROM courts c JOIN venues v ON v.id = c.venue_id
             WHERE c.id = ? AND c.is_active = 1";
$resCourt = sqlsrv_query($conn, $sqlCourt, array($courtId));
$court = sqlsrv_fetch_array($resCourt, SQLSRV_FETCH_ASSOC);

if (!$court || strlen($date) !== 10 || !strtotime($date) || $date < $today || $start >= $end || $start < (int)$court['opening_hour'] || $end > (int)$court['closing_hour']) {
    $_SESSION['flash_error'] = 'Choose valid date and hours within branch opening times.';
    header("Location: court.php?id=" . $courtId . "&date=" . urlencode($date));
    exit;
}

$booked = [];
$resB = sqlsrv_query($conn, "SELECT slot_hour FROM booking_slots WHERE court_id = ? AND slot_date = ?", array($courtId, $date));
while ($r = sqlsrv_fetch_array($resB, SQLSRV_FETCH_ASSOC)) { $booked[] = (int)$r['slot_hour']; }

$blocks = [];
$resBl = sqlsrv_query($conn, "SELECT start_hour, end_hour FROM court_blocks WHERE court_id = ? AND block_date = ?", array($courtId, $date));
while ($r = sqlsrv_fetch_array($resBl, SQLSRV_FETCH_ASSOC)) { $blocks[] = $r; }

for ($h = $start; $h < $end; $h++) {
    if (($date === $today && $h <= $nowHour) || in_array($h, $booked)) {
        $_SESSION['flash_error'] = 'One of those hours is no longer open. Please pick another time.';
        header("Location: court.php?id=" . $courtId . "&date=" . urlencode($date));
        exit;
    }
    foreach ($blocks as $bl) {
        if ($h >= (int)$bl['start_hour'] && $h < (int)$bl['end_hour']) {
            $_SESSION['flash_error'] = 'One of those hours is blocked for maintenance.';
            header("Location: court.php?id=" . $courtId . "&date=" . urlencode($date));
            exit;
        }
    }
}

$total = (float)$court['hourly_rate'] * ($end - $start);
$ref = 'BK-' . rand(100000, 999999);

$sqlIns = "INSERT INTO bookings (reference, user_id, court_id, booking_date, start_hour, end_hour, total_price)
           VALUES (?, ?, ?, ?, ?, ?, ?)";
$resIns = sqlsrv_query($conn, $sqlIns, array($ref, $uid, $courtId, $date, $start, $end, $total));

if ($resIns) {
    $resId = sqlsrv_query($conn, "SELECT MAX(id) AS last_id FROM bookings");
    $rowId = sqlsrv_fetch_array($resId, SQLSRV_FETCH_ASSOC);
    $bookingId = (int)$rowId['last_id'];

    $okSlots = true;
    for ($h = $start; $h < $end; $h++) {
        $rSlot = sqlsrv_query($conn, "INSERT INTO booking_slots (booking_id, court_id, slot_date, slot_hour) VALUES (?, ?, ?, ?)", array($bookingId, $courtId, $date, $h));
        if (!$rSlot) {
            $okSlots = false;
            break;
        }
    }

    if ($okSlots) {
        header("Location: booking_confirmation.php?ref=" . urlencode($ref));
        exit;
    } else {
        sqlsrv_query($conn, "DELETE FROM booking_slots WHERE booking_id = ?", array($bookingId));
        sqlsrv_query($conn, "DELETE FROM bookings WHERE id = ?", array($bookingId));
        $_SESSION['flash_error'] = 'Someone just booked one of those hours. Pick another time.';
        header("Location: court.php?id=" . $courtId . "&date=" . urlencode($date));
        exit;
    }
} else {
    die(print_r(sqlsrv_errors(), true));
}
?>
