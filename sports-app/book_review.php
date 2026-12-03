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

$courtId = isset($_POST['court_id']) ? (int)$_POST['court_id'] : 0;
$date = isset($_POST['date']) ? trim($_POST['date']) : '';
$start = isset($_POST['start_hour']) ? (int)$_POST['start_hour'] : -1;
$end = isset($_POST['end_hour']) ? (int)$_POST['end_hour'] : -1;

if ($courtId <= 0) {
    header("Location: venues.php");
    exit;
}

$today = date('Y-m-d');
$nowHour = (int)date('G');

$sqlCourt = "SELECT c.id, c.name, c.hourly_rate, v.name AS venue_name, v.address, v.city, v.opening_hour, v.closing_hour
             FROM courts c JOIN venues v ON v.id = c.venue_id
             WHERE c.id = ? AND c.is_active = 1";
$resCourt = sqlsrv_query($conn, $sqlCourt, array($courtId));
$court = sqlsrv_fetch_array($resCourt, SQLSRV_FETCH_ASSOC);

if (!$court || strlen($date) !== 10 || !strtotime($date) || $date < $today || $start >= $end || $start < (int)$court['opening_hour'] || $end > (int)$court['closing_hour']) {
    $_SESSION['flash_error'] = 'Choose valid date and hours within branch opening times.';
    header("Location: court.php?id=" . $courtId . "&date=" . urlencode($date));
    exit;
}

$booked = [];
$resB = sqlsrv_query($conn, "SELECT slot_hour FROM booking_slots WHERE court_id = ? AND slot_date = ?", array($courtId, $date));
while ($r = sqlsrv_fetch_array($resB, SQLSRV_FETCH_ASSOC)) {
    $booked[] = (int)$r['slot_hour'];
}

$blocks = [];
$resBl = sqlsrv_query($conn, "SELECT start_hour, end_hour FROM court_blocks WHERE court_id = ? AND block_date = ?", array($courtId, $date));
while ($r = sqlsrv_fetch_array($resBl, SQLSRV_FETCH_ASSOC)) {
    $blocks[] = $r;
}

for ($h = $start; $h < $end; $h++) {
    if (($date === $today && $h <= $nowHour) || in_array($h, $booked)) {
        $_SESSION['flash_error'] = 'One of those hours is no longer open. Please pick another time.';
        header("Location: court.php?id=" . $courtId . "&date=" . urlencode($date));
        exit;
    }
    foreach ($blocks as $bl) {
        if ($h >= (int)$bl['start_hour'] && $h < (int)$bl['end_hour']) {
            $_SESSION['flash_error'] = 'One of those hours is blocked for maintenance.';
            header("Location: court.php?id=" . $courtId . "&date=" . urlencode($date));
            exit;
        }
    }
}

$hours = $end - $start;
$rate = (float)$court['hourly_rate'];
$total = $rate * $hours;
$startStr = date('g:i A', strtotime($start . ':00'));
$endStr = ($end === 24) ? '12:00 AM' : date('g:i A', strtotime($end . ':00'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Confirm Booking | PickleSmash</title>
  <link rel="icon" type="image/png" href="assets/img/logo-mark.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">
  <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-green">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="index.html">
      <img src="assets/img/logo-mark.png" alt="Logo" width="32" height="32" class="rounded bg-white p-1">
      <span>PickleSmash</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
        <li class="nav-item"><a class="nav-link" href="index.html">Home</a></li>
        <li class="nav-item"><a class="nav-link active fw-bold" href="venues.php">Courts</a></li>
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
    <h1 class="h3 fw-bold text-center mb-2">Review &amp; Confirm Booking</h1>
    <p class="text-center text-muted mb-4">Please check your schedule and total payment before confirming.</p>

    <table class="table-form mb-3">
      <tr><th>Booking Detail</th><th>Information</th></tr>
      <tr><td>Court</td><td><?php echo htmlspecialchars($court['name']); ?></td></tr>
      <tr><td>Branch</td><td><?php echo htmlspecialchars($court['venue_name']); ?> (<?php echo htmlspecialchars($court['city']); ?>)</td></tr>
      <tr><td>Address</td><td><?php echo htmlspecialchars($court['address']); ?></td></tr>
      <tr><td>Date</td><td><?php echo date('D, M j, Y', strtotime($date)); ?></td></tr>
      <tr><td>Time</td><td><?php echo $startStr . ' to ' . $endStr; ?></td></tr>
      <tr><td>Duration</td><td><?php echo $hours; ?> hour<?php echo $hours > 1 ? 's' : ''; ?></td></tr>
      <tr><td>Rate per Hour</td><td>&#8369;<?php echo number_format($rate, 2); ?></td></tr>
      <tr class="section"><td colspan="2">Payment Summary</td></tr>
      <tr>
        <td>Total Payment</td>
        <td class="fs-5 fw-bold text-success">&#8369;<?php echo number_format($total, 2); ?></td>
      </tr>
    </table>

    <div class="alert alert-light border small text-center mb-4">
      Payment is collected in person at the branch. No online charge will be made right now.
    </div>

    <form method="POST" action="book_process.php">
      <input type="hidden" name="court_id" value="<?php echo (int)$court['id']; ?>">
      <input type="hidden" name="date" value="<?php echo htmlspecialchars($date); ?>">
      <input type="hidden" name="start_hour" value="<?php echo $start; ?>">
      <input type="hidden" name="end_hour" value="<?php echo $end; ?>">
      <div class="d-flex justify-content-between gap-2 flex-wrap">
        <a href="court.php?id=<?php echo (int)$court['id']; ?>&amp;date=<?php echo urlencode($date); ?>" class="btn btn-outline-secondary">Back / Change Time</a>
        <button type="submit" class="btn btn-green">Confirm &amp; Book Court</button>
      </div>
    </form>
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
    <div><strong class="text-success">PickleSmash Pickleball Club</strong><div class="small text-muted">Open Daily &middot; 6:00 AM - 11:00 PM</div></div>
    <div class="small text-muted">Cavite Branches: Silang &middot; Dasmarinas &middot; Imus &middot; Bacoor &middot; Trece</div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous"></script>
</body>
</html>
