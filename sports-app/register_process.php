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

$name  = isset($_POST['name']) ? trim($_POST['name']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$pass  = isset($_POST['password']) ? $_POST['password'] : '';
$pass2 = isset($_POST['password2']) ? $_POST['password2'] : '';
$skill = isset($_POST['skill']) ? $_POST['skill'] : 'beginner';

$error = '';
if ($name === '' || strlen($name) > 100) {
    $error = 'Full name is required (max 100 characters).';
} elseif ($email === '') {
    $error = 'Enter a valid email address.';
} elseif (strlen($pass) < 8) {
    $error = 'Password must be at least 8 characters.';
} elseif ($pass !== $pass2) {
    $error = 'Passwords do not match.';
} elseif (!in_array($skill, ['beginner', 'intermediate', 'advanced'])) {
    $error = 'Choose a valid skill level.';
}

if ($error === '') {
    $check = sqlsrv_query($conn, "SELECT id FROM users WHERE email = ?", array($email));
    if (sqlsrv_fetch_array($check, SQLSRV_FETCH_ASSOC)) {
        $error = 'That email is already registered.';
    }
}

if ($error !== '') {
    echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><link href='https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css' rel='stylesheet'><link rel='stylesheet' href='style.css'></head><body class='p-4'><div class='form-box text-center'><h2 class='h4 mb-3'>Registration Failed</h2><p>" . htmlspecialchars($error) . "</p><button onClick=\"window.location.href='register.html'\" class='btn btn-green'>Back to Register</button></div></body></html>";
    exit;
}

$hash = password_hash($pass, PASSWORD_DEFAULT);
$sql1 = "INSERT INTO users (name, email, password_hash, role, skill_level) VALUES (?, ?, ?, 'player', ?)";
$result1 = sqlsrv_query($conn, $sql1, array($name, $email, $hash, $skill));

if ($result1) {
    $sqlid = "SELECT MAX(id) AS new_id FROM users";
    $resultid = sqlsrv_query($conn, $sqlid);
    $row = sqlsrv_fetch_array($resultid, SQLSRV_FETCH_ASSOC);
    $uid = (int)$row['new_id'];

    $resSport = sqlsrv_query($conn, "SELECT TOP 1 id FROM sports WHERE name = 'Pickleball'");
    $rowSport = sqlsrv_fetch_array($resSport, SQLSRV_FETCH_ASSOC);
    $pid = $rowSport ? (int)$rowSport['id'] : 1;

    sqlsrv_query($conn, "INSERT INTO user_sports (user_id, sport_id) VALUES (?, ?)", array($uid, $pid));

    $_SESSION['user_id'] = $uid;
    $_SESSION['name'] = $name;
    $_SESSION['role'] = 'player';
    $_SESSION['flash_success'] = "Account created successfully. Welcome, $name!";
    header("Location: dashboard.php");
    exit;
} else {
    echo 'Registration failed';
    die(print_r(sqlsrv_errors(), true));
}
?>
