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
$resV = sqlsrv_query($conn, "SELECT TOP 1 * FROM venues WHERE id = ? AND manager_id = ?", array($vid, $uid));
$venue = sqlsrv_fetch_array($resV, SQLSRV_FETCH_ASSOC);
if (!$venue) {
    $resV = sqlsrv_query($conn, "SELECT TOP 1 * FROM venues WHERE manager_id = ? ORDER BY id", array($uid));
    $venue = sqlsrv_fetch_array($resV, SQLSRV_FETCH_ASSOC);
}
$vid = (int)$venue['id'];

$resSport = sqlsrv_query($conn, "SELECT TOP 1 id FROM sports WHERE name = 'Pickleball'");
$rowSport = sqlsrv_fetch_array($resSport, SQLSRV_FETCH_ASSOC);
$pid = $rowSport ? (int)$rowSport['id'] : 1;

$today = date('Y-m-d');
$show = ((isset($_POST['show']) ? $_POST['show'] : 'upcoming') === 'all') ? 'all' : 'upcoming';
$action = (isset($_POST['action']) ? $_POST['action'] : '');

if ($action === 'create') {
    $courtId = (isset($_POST['court_id']) ? (int)$_POST['court_id'] : 0);
    $playerId = (isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0);
    $date = (isset($_POST['booking_date']) ? trim($_POST['booking_date']) : '');
    $start = (isset($_POST['start_hour']) ? (int)$_POST['start_hour'] : -1);
    $end = (isset($_POST['end_hour']) ? (int)$_POST['end_hour'] : -1);

    $court = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT id, name, hourly_rate FROM courts WHERE id = ? AND venue_id = ? AND sport_id = ? AND is_active = 1", array($courtId, $vid, $pid)), SQLSRV_FETCH_ASSOC);
    $player = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT id, name FROM users WHERE id = ? AND role = 'player'", array($playerId)), SQLSRV_FETCH_ASSOC);

    if (!$court || !$player || strlen($date) !== 10 || !strtotime($date) || $date < $today || $start >= $end || $start < (int)$venue['opening_hour'] || $end > (int)$venue['closing_hour']) {
        $_SESSION['flash_error'] = 'Select a valid court, player, date, and hours within branch opening times.';
        header("Location: bookings.php?show=" . $show);
        exit;
    }

    $booked = [];
    $resB = sqlsrv_query($conn, "SELECT slot_hour FROM booking_slots WHERE court_id = ? AND slot_date = ?", array($courtId, $date));
    while ($rb = sqlsrv_fetch_array($resB, SQLSRV_FETCH_ASSOC)) { $booked[] = (int)$rb['slot_hour']; }

    $blocks = [];
    $resBl = sqlsrv_query($conn, "SELECT start_hour, end_hour FROM court_blocks WHERE court_id = ? AND block_date = ?", array($courtId, $date));
    while ($rbl = sqlsrv_fetch_array($resBl, SQLSRV_FETCH_ASSOC)) { $blocks[] = $rbl; }

    $nowHour = (int)date('G');
    for ($h = $start; $h < $end; $h++) {
        if (($date === $today && $h <= $nowHour) || in_array($h, $booked)) {
            $_SESSION['flash_error'] = 'One of those hours is not available on that date.';
            header("Location: bookings.php?show=" . $show);
            exit;
        }
        foreach ($blocks as $bl) {
            if ($h >= (int)$bl['start_hour'] && $h < (int)$bl['end_hour']) {
                $_SESSION['flash_error'] = 'One of those hours is blocked on that date.';
                header("Location: bookings.php?show=" . $show);
                exit;
            }
        }
    }

    $total = (float)$court['hourly_rate'] * ($end - $start);
    $ref = 'BK-' . rand(100000, 999999);
    $ok = sqlsrv_query($conn, "INSERT INTO bookings (reference, user_id, court_id, booking_date, start_hour, end_hour, total_price) VALUES (?, ?, ?, ?, ?, ?, ?)", array($ref, $playerId, $courtId, $date, $start, $end, $total));
    if ($ok) {
        $rowId = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT MAX(id) AS last_id FROM bookings"), SQLSRV_FETCH_ASSOC);
        $bookingId = (int)$rowId['last_id'];
        for ($h = $start; $h < $end; $h++) {
            sqlsrv_query($conn, "INSERT INTO booking_slots (booking_id, court_id, slot_date, slot_hour) VALUES (?, ?, ?, ?)", array($bookingId, $courtId, $date, $h));
        }
        $_SESSION['flash_success'] = "Court rental $ref created for {$player['name']}.";
    } else {
        $_SESSION['flash_error'] = 'Could not create court rental.';
    }
} elseif ($action === 'cancel') {
    $bid = (isset($_POST['id']) ? (int)$_POST['id'] : 0);
    $row = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT b.id, b.reference, c.name AS court_name FROM bookings b JOIN courts c ON c.id = b.court_id WHERE b.id = ? AND c.venue_id = ? AND b.status = 'confirmed'", array($bid, $vid)), SQLSRV_FETCH_ASSOC);
    if ($row) {
        sqlsrv_query($conn, "DELETE FROM booking_slots WHERE booking_id = ?", array($bid));
        sqlsrv_query($conn, "UPDATE bookings SET status = 'cancelled' WHERE id = ?", array($bid));
        $_SESSION['flash_success'] = "Booking for {$row['court_name']} (Ref {$row['reference']}) was cancelled. The hours are open again.";
    } else {
        $_SESSION['flash_error'] = 'Booking not found.';
    }
}

header("Location: bookings.php?show=" . $show);
exit;
?>
