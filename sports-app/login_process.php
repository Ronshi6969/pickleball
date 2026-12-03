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

$email = (isset($_POST['email']) ? trim($_POST['email']) : '');
$pass = (isset($_POST['password']) ? $_POST['password'] : '');
$loginRole = (isset($_POST['login_role']) ? $_POST['login_role'] : 'player');

$sql = "SELECT id, name, email, password_hash, role FROM users WHERE email = ?";
$result = sqlsrv_query($conn, $sql, array($email));
$row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);

if ($row && (password_verify($pass, $row['password_hash']) || $pass === $row['password_hash'])) {
    if ($loginRole !== '' && $row['role'] !== $loginRole) {
        $label = ($row['role'] === 'manager') ? 'Admin' : 'Player';
        echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><link href='https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css' rel='stylesheet'><link rel='stylesheet' href='style.css'></head><body class='p-4'><div class='form-box text-center'><h2 class='h4 mb-3'>Wrong Account Type</h2><p>This account is registered as <strong>$label</strong>. Please choose $label on the login page.</p><button onClick=\"window.location.href='login.html'\" class='btn btn-green'>Back to Login</button></div></body></html>";
        exit;
    }

    $_SESSION['user_id'] = (int)$row['id'];
    $_SESSION['name'] = $row['name'];
    $_SESSION['role'] = $row['role'];

    if ($row['role'] === 'manager') {
        header("Location: manager/index.php");
    } else {
        header("Location: dashboard.php");
    }
    exit;
} else {
    echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><link href='https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css' rel='stylesheet'><link rel='stylesheet' href='style.css'></head><body class='p-4'><div class='form-box text-center'><h2 class='h4 mb-3'>Login Failed</h2><p>Email or password is incorrect.</p><button onClick=\"window.location.href='login.html'\" class='btn btn-green'>Try Again</button></div></body></html>";
}
?>
