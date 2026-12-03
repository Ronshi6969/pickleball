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
$type = (isset($_GET['type']) ? $_GET['type'] : '');
$id = (isset($_GET['id']) ? (int)$_GET['id'] : 0);

if ($type === 'booking') {
    $sql = "SELECT b.reference, b.total_price AS amount, b.status, b.created_at, b.booking_date AS d,
                   b.start_hour, b.end_hour, c.name AS item, v.name AS venue
            FROM bookings b
            JOIN courts c ON c.id = b.court_id
            JOIN venues v ON v.id = c.venue_id
            WHERE b.id = ? AND b.user_id = ?";
} elseif ($type === 'openplay') {
    $sql = "SELECT CONCAT('OP-', r.id) AS reference, r.amount, r.status, r.created_at, o.play_date AS d,
                   o.start_time, o.end_time, r.slots, o.title AS item, v.name AS venue
            FROM open_play_registrations r
            JOIN open_plays o ON o.id = r.open_play_id
            JOIN venues v ON v.id = o.venue_id
            WHERE r.id = ? AND r.user_id = ?";
} else {
    header("Location: dashboard.php");
    exit;
}

$res = sqlsrv_query($conn, $sql, array($id, $uid));
$r = sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC);

if (!$r) {
    header("Location: dashboard.php");
    exit;
}

$timeText = ($type === 'booking')
    ? date('g:i A', strtotime($r['start_hour'] . ':00')) . ' to ' . (((int)$r['end_hour'] === 24) ? '12:00 AM' : date('g:i A', strtotime($r['end_hour'] . ':00')))
    : date('g:i A', strtotime($r['start_time'])) . ' to ' . date('g:i A', strtotime($r['end_time']));
$issuedText = date('M j, Y g:i A', strtotime($r['created_at']));
$statusText = ($type === 'openplay' && $r['status'] === 'cancelled') ? 'Left' : ucfirst($r['status']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Receipt | Play Together Pickleball</title>
  <link rel="icon" type="image/png" href="assets/img/logo-mark.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">
  <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-green">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="index.html">
      <img src="assets/img/logo-mark.png" alt="Logo" width="32" height="32" class="rounded bg-white p-1">
      <span>Play Together Pickleball</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
        <li class="nav-item"><a class="nav-link" href="index.html">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="venues.php">Courts</a></li>
        <li class="nav-item"><a class="nav-link" href="openplays.php">Open Play</a></li>
        <li class="nav-item"><a class="nav-link" href="dashboard.php">My Plays</a></li>
        <li class="nav-item"><a class="nav-link" href="profile.php">Profile</a></li>
        <li class="nav-item"><button type="button" class="btn btn-outline-light btn-sm ms-lg-1" data-bs-toggle="modal" data-bs-target="#logoutModal">Log out</button></li>
      </ul>
    </div>
  </div>
</nav>

<main class="container py-4">
  <div class="receipt-box">
    <h1 class="h4 fw-bold text-success mb-1">Play Together Pickleball</h1>
    <p class="small text-muted mb-3">
      Receipt: <strong><?php echo htmlspecialchars($r['reference']); ?></strong><br>
      Issued: <?php echo htmlspecialchars($issuedText); ?>
    </p>

    <table class="table-form mb-3">
      <tr><td>Player</td><td><?php echo htmlspecialchars($_SESSION['name']); ?></td></tr>
      <tr><td><?php echo $type === 'booking' ? 'Court' : 'Open Play'; ?></td><td><?php echo htmlspecialchars($r['item']); ?></td></tr>
      <tr><td>Branch</td><td><?php echo htmlspecialchars($r['venue']); ?></td></tr>
      <tr><td>Date</td><td><?php echo date('D, M j, Y', strtotime($r['d'])); ?></td></tr>
      <tr><td>Time</td><td><?php echo htmlspecialchars($timeText); ?></td></tr>
      <?php if ($type === 'openplay'): ?>
        <tr><td>Slots</td><td><?php echo (int)$r['slots']; ?></td></tr>
      <?php endif; ?>
      <tr><td>Status</td><td><?php echo htmlspecialchars($statusText); ?></td></tr>
      <tr class="section"><td>Total Amount</td><td>&#8369;<?php echo number_format((float)$r['amount'], 2); ?></td></tr>
    </table>

    <p class="small text-muted mb-3">Payment is collected at the branch.</p>

    <a href="dashboard.php?tab=history" class="btn btn-outline-green w-100">Back to My Plays</a>
  </div>
</main>

<div class="modal fade" id="logoutModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Confirm Log Out</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body">Are you sure you want to log out?</div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><a href="logout.php" class="btn btn-danger">Yes, Log Out</a></div>
    </div>
  </div>
</div>

<footer class="py-4 bg-white border-top mt-auto">
  <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
    <div><strong class="text-success">Play Together Pickleball Club</strong><div class="small text-muted">Open Daily &middot; 6:00 AM - 11:00 PM</div></div>
    <div class="small text-muted">Cavite Branches: Silang &middot; Dasmarinas &middot; Imus &middot; Bacoor &middot; Trece</div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous"></script>
</body>
</html>
