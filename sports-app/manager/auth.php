<?php
require_once __DIR__ . '/../connect.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'manager') {
    $_SESSION['flash_error'] = 'Please log in as Admin to open the manager panel.';
    header("Location: ../login.php");
    exit;
}

$uid = (int)$_SESSION['user_id'];

// Handle branch switcher dropdown / branch card click
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['switch_branch_id'])) {
    $reqId = (int)$_POST['switch_branch_id'];
    $resCheck = sqlsrv_query($conn, "SELECT id, city FROM venues WHERE id = ? AND manager_id = ?", array($reqId, $uid));
    $picked = sqlsrv_fetch_array($resCheck, SQLSRV_FETCH_ASSOC);
    if ($picked) {
        $_SESSION['manager_branch_id'] = (int)$picked['id'];
        $_SESSION['flash_success'] = "Switched to {$picked['city']} branch.";
    }
    $self = basename($_SERVER['PHP_SELF']);
    header("Location: " . $self);
    exit;
}

// Fetch all branches owned by this manager
$branches = [];
$resAll = sqlsrv_query($conn, "SELECT * FROM venues WHERE manager_id = ? ORDER BY city, id", array($uid));
while ($r = sqlsrv_fetch_array($resAll, SQLSRV_FETCH_ASSOC)) {
    $branches[] = $r;
}

// Resolve active branch
$activeId = (int)($_SESSION['manager_branch_id'] ?? 0);
$venue = null;
foreach ($branches as $b) {
    if ((int)$b['id'] === $activeId) {
        $venue = $b;
        break;
    }
}
if (!$venue && !empty($branches)) {
    $venue = $branches[0];
}
if (!$venue) {
    die('No branch is linked to this manager account.');
}
$_SESSION['manager_branch_id'] = (int)$venue['id'];
$vid = (int)$venue['id'];
$pid = pickleball_id($conn);
?>
