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

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'player') {
    header("Location: login.html");
    exit;
}

$uid = (int)$_SESSION['user_id'];
$resUser = sqlsrv_query($conn, "SELECT id, name, avatar FROM users WHERE id = ?", array($uid));
$user = sqlsrv_fetch_array($resUser, SQLSRV_FETCH_ASSOC);

if (($_POST['action'] ?? '') === 'delete_avatar') {
    $oldAvatar = $user['avatar'] ?? '';
    sqlsrv_query($conn, "UPDATE users SET avatar = NULL WHERE id = ?", array($uid));
    if ($oldAvatar !== '' && strpos($oldAvatar, 'uploads/avatars/') === 0 && file_exists($oldAvatar)) {
        @unlink($oldAvatar);
    }
    $_SESSION['flash_success'] = 'Profile photo deleted.';
    header("Location: profile.php");
    exit;
}

$name = trim($_POST['name'] ?? '');
$skill = $_POST['skill'] ?? 'beginner';

if ($name === '' || strlen($name) > 100 || !in_array($skill, ['beginner', 'intermediate', 'advanced'], true)) {
    $_SESSION['flash_error'] = 'Enter a valid name and skill level.';
    header("Location: profile.php");
    exit;
}

// Lab 5 upload format
$avatarPath = $user['avatar'];
if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
    $destination = "uploads/avatars/";
    if (!is_dir($destination)) {
        mkdir($destination, 0775, true);
    }
    $filename = time() . "_" . basename($_FILES['avatar']['name']);
    $targetfilepath = $destination . $filename;
    $allowfile = array('jpg', 'jpeg', 'png', 'gif');
    $filetype = pathinfo($targetfilepath, PATHINFO_EXTENSION);

    if (in_array(strtolower($filetype), $allowfile)) {
        $finalfolder = move_uploaded_file($_FILES['avatar']['tmp_name'], $targetfilepath);
        if ($finalfolder) {
            $avatarPath = $targetfilepath;
        } else {
            $_SESSION['flash_error'] = 'Could not save uploaded file.';
            header("Location: profile.php");
            exit;
        }
    } else {
        $_SESSION['flash_error'] = 'Only JPG, JPEG, PNG, or GIF images are allowed.';
        header("Location: profile.php");
        exit;
    }
}

$sqlUpd = "UPDATE users SET name = ?, skill_level = ?, avatar = ? WHERE id = ?";
$resUpd = sqlsrv_query($conn, $sqlUpd, array($name, $skill, $avatarPath, $uid));
if (!$resUpd) {
    die(print_r(sqlsrv_errors(), true));
}

$_SESSION['name'] = $name;

$resSport = sqlsrv_query($conn, "SELECT TOP 1 id FROM sports WHERE name = 'Pickleball'");
$rowSport = sqlsrv_fetch_array($resSport, SQLSRV_FETCH_ASSOC);
$pid = $rowSport ? (int)$rowSport['id'] : 1;

sqlsrv_query($conn, "DELETE FROM user_sports WHERE user_id = ?", array($uid));
sqlsrv_query($conn, "INSERT INTO user_sports (user_id, sport_id) VALUES (?, ?)", array($uid, $pid));

$_SESSION['flash_success'] = 'Profile saved.';
header("Location: dashboard.php");
exit;
?>
