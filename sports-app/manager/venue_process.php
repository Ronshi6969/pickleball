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

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'manager') {
    header("Location: ../login.html");
    exit;
}

$uid = (int)$_SESSION['user_id'];
$vid = (int)($_SESSION['manager_branch_id'] ?? 0);
$resV = sqlsrv_query($conn, "SELECT TOP 1 * FROM venues WHERE id = ? AND manager_id = ?", array($vid, $uid));
$venue = sqlsrv_fetch_array($resV, SQLSRV_FETCH_ASSOC);
if (!$venue) {
    $resV = sqlsrv_query($conn, "SELECT TOP 1 * FROM venues WHERE manager_id = ? ORDER BY id", array($uid));
    $venue = sqlsrv_fetch_array($resV, SQLSRV_FETCH_ASSOC);
}
$vid = (int)$venue['id'];

$action = $_POST['action'] ?? 'update';

if ($action === 'delete_photo') {
    $oldPhoto = $venue['photo'] ?? '';
    sqlsrv_query($conn, "UPDATE venues SET photo = NULL WHERE id = ?", array($vid));
    if ($oldPhoto !== '' && strpos($oldPhoto, 'uploads/venues/') === 0 && file_exists('../' . $oldPhoto)) {
        @unlink('../' . $oldPhoto);
    }
    $_SESSION['flash_success'] = 'Branch photo deleted.';
    header("Location: venue.php");
    exit;
}

$name = trim($_POST['name'] ?? '');
$address = trim($_POST['address'] ?? '');
$city = trim($_POST['city'] ?? '');
$desc = trim($_POST['description'] ?? '');
$open = (int)($_POST['open'] ?? 6);
$close = (int)($_POST['close'] ?? 22);

if ($name === '' || $address === '' || $city === '' || $open < 0 || $open > 23 || $close < 1 || $close > 24 || $close <= $open) {
    $_SESSION['flash_error'] = 'Enter a valid branch name, address, location, and opening hours.';
    header("Location: venue.php");
    exit;
}

if ($action === 'create') {
    sqlsrv_query($conn, "INSERT INTO venues (manager_id, name, address, city, opening_hour, closing_hour) VALUES (?, ?, ?, ?, ?, ?)", array($uid, $name, $address, $city, $open, $close));
    $rowId = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT MAX(id) AS new_id FROM venues WHERE manager_id = ?", array($uid)), SQLSRV_FETCH_ASSOC);
    $_SESSION['manager_branch_id'] = (int)$rowId['new_id'];
    $_SESSION['flash_success'] = "New branch created ($city). Add courts for this branch next.";
    header("Location: courts.php");
    exit;
}

// Lab 5 upload format
$photoPath = $venue['photo'];
if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
    $destination = "../uploads/venues/";
    if (!is_dir($destination)) {
        mkdir($destination, 0775, true);
    }
    $filename = time() . "_" . basename($_FILES['photo']['name']);
    $targetfilepath = $destination . $filename;
    $allowfile = array('jpg', 'jpeg', 'png', 'gif');
    $filetype = pathinfo($targetfilepath, PATHINFO_EXTENSION);

    if (in_array(strtolower($filetype), $allowfile)) {
        $finalfolder = move_uploaded_file($_FILES['photo']['tmp_name'], $targetfilepath);
        if ($finalfolder) {
            $photoPath = "uploads/venues/" . $filename;
        } else {
            $_SESSION['flash_error'] = 'Could not save uploaded branch photo.';
            header("Location: venue.php");
            exit;
        }
    } else {
        $_SESSION['flash_error'] = 'Only JPG, JPEG, PNG, or GIF images are allowed.';
        header("Location: venue.php");
        exit;
    }
}

sqlsrv_query($conn, "UPDATE venues SET name=?, address=?, city=?, description=?, photo=?, opening_hour=?, closing_hour=? WHERE id=?", array($name, $address, $city, $desc, $photoPath, $open, $close, $vid));
$_SESSION['flash_success'] = 'Branch details saved.';
header("Location: venue.php");
exit;
?>
