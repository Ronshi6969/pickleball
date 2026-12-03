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

$today = date('Y-m-d');
$action = (isset($_POST['action']) ? $_POST['action'] : '');
$opId = (isset($_POST['id']) ? (int)$_POST['id'] : 0);

if ($action === 'save') {
    $title = (isset($_POST['title']) ? trim($_POST['title']) : '');
    $desc  = (isset($_POST['description']) ? trim($_POST['description']) : '');
    $date  = (isset($_POST['play_date']) ? trim($_POST['play_date']) : '');
    $start = (isset($_POST['start_time']) ? trim($_POST['start_time']) : '');
    $end   = (isset($_POST['end_time']) ? trim($_POST['end_time']) : '');
    $skill = (isset($_POST['skill_level']) ? $_POST['skill_level'] : 'all');
    $used  = (isset($_POST['courts_used']) ? (int)$_POST['courts_used'] : 1);
    $max   = (isset($_POST['max_slots']) ? (int)$_POST['max_slots'] : 4);
    $price = (isset($_POST['price']) ? (float)$_POST['price'] : -1);

    $error = '';
    if ($title === '' || strlen($title) > 120) { $error = 'Enter a title (max 120 characters).'; }
    elseif (strlen($date) !== 10 || !strtotime($date)) { $error = 'Choose a valid date.'; }
    elseif ($opId === 0 && $date < $today) { $error = 'Date cannot be in the past.'; }
    elseif ($start === '' || $end === '' || $end <= $start) { $error = 'End time must be later than start time.'; }
    elseif (!in_array($skill, ['all', 'beginner', 'intermediate', 'advanced'])) { $error = 'Choose a valid skill level.'; }
    elseif ($used < 1 || $used > 50 || $max < 1 || $price < 0) { $error = 'Enter valid courts, slots, and price.'; }
    elseif ($max > ($used * 4)) { $error = 'Maximum of 4 players per court is allowed (max ' . ($used * 4) . ' slots for ' . $used . ' court/s).'; }

    if ($error === '' && $opId > 0) {
        $resT = sqlsrv_query($conn, "SELECT COALESCE(SUM(slots), 0) AS taken FROM open_play_registrations WHERE open_play_id = ? AND status = 'joined'", array($opId));
        $rowT = sqlsrv_fetch_array($resT, SQLSRV_FETCH_ASSOC);
        if ($max < (int)$rowT['taken']) {
            $error = "Total slots cannot be lower than the {$rowT['taken']} slots already taken.";
        }
    }

    if ($error !== '') {
        $_SESSION['flash_error'] = $error;
        header("Location: openplays.php" . ($opId > 0 ? "?edit=$opId" : ""));
        exit;
    }

    if ($opId > 0) {
        $sqlU = "UPDATE open_plays SET title=?, description=?, play_date=?, start_time=?, end_time=?, skill_level=?, courts_used=?, max_slots=?, price=? WHERE id=? AND venue_id=?";
        sqlsrv_query($conn, $sqlU, array($title, $desc !== '' ? $desc : null, $date, $start, $end, $skill, $used, $max, $price, $opId, $vid));
        $_SESSION['flash_success'] = 'Open play updated.';
    } else {
        $sqlI = "INSERT INTO open_plays (title, description, play_date, start_time, end_time, sport_id, skill_level, courts_used, max_slots, price, venue_id) VALUES (?,?,?,?,?,?,?,?,?,?,?)";
        sqlsrv_query($conn, $sqlI, array($title, $desc !== '' ? $desc : null, $date, $start, $end, $pid, $skill, $used, $max, $price, $vid));
        $_SESSION['flash_success'] = 'Open play created.';
    }
} elseif ($action === 'delete') {
    sqlsrv_query($conn, "DELETE FROM open_plays WHERE id = ? AND venue_id = ?", array($opId, $vid));
    $_SESSION['flash_success'] = 'Open play deleted.';
}

header("Location: openplays.php");
exit;
?>
