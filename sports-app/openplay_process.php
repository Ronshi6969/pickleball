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
    $_SESSION['flash_error'] = 'Please log in as a player to join an open play.';
    header("Location: login.html");
    exit;
}

$uid = (int)$_SESSION['user_id'];
$action = (isset($_POST['action']) ? $_POST['action'] : '');
$playId = (isset($_POST['open_play_id']) ? (int)$_POST['open_play_id'] : 0);

$resPlay = sqlsrv_query($conn, "SELECT * FROM open_plays WHERE id = ?", array($playId));
$play = sqlsrv_fetch_array($resPlay, SQLSRV_FETCH_ASSOC);

if (!$play) {
    $_SESSION['flash_error'] = 'That open play session no longer exists.';
    header("Location: openplays.php");
    exit;
}

$startDt = $play['play_date'] . ' ' . substr($play['start_time'], 0, 8);
if ($startDt <= date('Y-m-d H:i:s')) {
    $_SESSION['flash_error'] = 'This open play session has already started.';
    header("Location: openplays.php");
    exit;
}

$resEx = sqlsrv_query($conn, "SELECT id, status FROM open_play_registrations WHERE open_play_id = ? AND user_id = ?", array($playId, $uid));
$existing = sqlsrv_fetch_array($resEx, SQLSRV_FETCH_ASSOC);

if ($action === 'join') {
    $slots = (isset($_POST['slots']) ? (int)$_POST['slots'] : 0);
    $maxAllowed = (int)$play['courts_used'] * 4;
    if ($slots < 1 || $slots > $maxAllowed) {
        $_SESSION['flash_error'] = "Choose between 1 and $maxAllowed slots.";
    } elseif ($existing && $existing['status'] === 'joined') {
        $_SESSION['flash_error'] = 'You have already joined this game.';
    } else {
        $resTaken = sqlsrv_query($conn, "SELECT COALESCE(SUM(slots), 0) AS taken FROM open_play_registrations WHERE open_play_id = ? AND status = 'joined'", array($playId));
        $rowTaken = sqlsrv_fetch_array($resTaken, SQLSRV_FETCH_ASSOC);
        $left = (int)$play['max_slots'] - (int)$rowTaken['taken'];

        if ($slots > $left) {
            $_SESSION['flash_error'] = ($left < 1) ? 'Sorry, this game is already full.' : "Only $left slot(s) left.";
        } else {
            $amount = (float)$play['price'] * $slots;
            if ($existing) {
                sqlsrv_query($conn, "UPDATE open_play_registrations SET slots = ?, amount = ?, status = 'joined', created_at = ? WHERE id = ?", array($slots, $amount, date('Y-m-d H:i:s'), $existing['id']));
            } else {
                sqlsrv_query($conn, "INSERT INTO open_play_registrations (open_play_id, user_id, slots, amount) VALUES (?, ?, ?, ?)", array($playId, $uid, $slots, $amount));
            }
            $_SESSION['flash_success'] = "You joined {$play['title']} ($slots slot" . ($slots > 1 ? 's' : '') . "). Pay at the branch.";
        }
    }
} elseif ($action === 'leave') {
    if ($existing && $existing['status'] === 'joined') {
        sqlsrv_query($conn, "UPDATE open_play_registrations SET status = 'cancelled' WHERE id = ?", array($existing['id']));
        $_SESSION['flash_success'] = "You left {$play['title']}. Your slots are open again.";
    }
}

header("Location: openplays.php#play-" . $playId);
exit;
?>
