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

$ref = (isset($_GET['ref']) ? trim($_GET['ref']) : '');
$uid = (int)$_SESSION['user_id'];

$sql = "SELECT b.id, b.reference, b.booking_date, b.start_hour, b.end_hour, b.total_price,
               c.name AS court_name, v.name AS venue_name, v.address, v.city
        FROM bookings b
        JOIN courts c ON c.id = b.court_id
        JOIN venues v ON v.id = c.venue_id
        WHERE b.reference = ? AND b.user_id = ?";
$res = sqlsrv_query($conn, $sql, array($ref, $uid));
$booking = sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC);

if (!$booking) {
    header("Location: dashboard.php");
    exit;
}

$startStr = date('g:i A', strtotime($booking['start_hour'] . ':00'));
$endStr = ((int)$booking['end_hour'] === 24) ? '12:00 AM' : date('g:i A', strtotime($booking['end_hour'] . ':00'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Booking Confirmed | Play Together Pickleball</title>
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
  <div class="form-box wide">
    <h1 class="h3 fw-bold text-center mb-2">Booking Confirmed!</h1>
    <p class="text-center text-muted mb-4">Show this reference at the branch: <strong><?php echo htmlspecialchars($booking['reference']); ?></strong></p>

    <table class="table-form mb-4">
      <tr><th>Detail</th><th>Information</th></tr>
      <tr><td>Court</td><td><?php echo htmlspecialchars($booking['court_name']); ?></td></tr>
      <tr><td>Branch</td><td><?php echo htmlspecialchars($booking['venue_name']); ?> (<?php echo htmlspecialchars($booking['city']); ?>)</td></tr>
      <tr><td>Address</td><td><?php echo htmlspecialchars($booking['address']); ?></td></tr>
      <tr><td>Date</td><td><?php echo date('D, M j, Y', strtotime($booking['booking_date'])); ?></td></tr>
      <tr><td>Time</td><td><?php echo $startStr . ' to ' . $endStr; ?></td></tr>
      <tr><td>Total Amount</td><td class="fw-bold text-success">&#8369;<?php echo number_format((float)$booking['total_price'], 2); ?></td></tr>
    </table>

    <p class="small text-muted text-center mb-3">Payment is collected at the branch.</p>

    <div class="d-flex justify-content-center gap-2 flex-wrap">
      <a href="dashboard.php" class="btn btn-green">View My Bookings</a>
      <a href="receipt.php?type=booking&id=<?php echo (int)$booking['id']; ?>" class="btn btn-outline-green">View Receipt</a>
    </div>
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
