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

$loggedIn = isset($_SESSION['user_id']);
$userRole = (isset($_SESSION['role']) ? $_SESSION['role'] : '');

$resSport = sqlsrv_query($conn, "SELECT TOP 1 id FROM sports WHERE name = 'Pickleball'");
$rowSport = sqlsrv_fetch_array($resSport, SQLSRV_FETCH_ASSOC);
$pid = $rowSport ? (int)$rowSport['id'] : 1;

$id = (isset($_GET['id']) ? (int)$_GET['id'] : 0);
$sqlCourt = "SELECT c.id, c.name, c.hourly_rate, v.name AS venue_name, v.address, v.city, v.photo, v.description, v.opening_hour, v.closing_hour
             FROM courts c
             JOIN venues v ON v.id = c.venue_id
             WHERE c.id = ? AND c.is_active = 1 AND c.sport_id = ?";
$resCourt = sqlsrv_query($conn, $sqlCourt, array($id, $pid));
$court = sqlsrv_fetch_array($resCourt, SQLSRV_FETCH_ASSOC);

if (!$court) {
    header("Location: venues.php");
    exit;
}

$today = date('Y-m-d');
$date = (isset($_GET['date']) ? $_GET['date'] : $today);
if (strlen($date) !== 10 || !strtotime($date) || $date < $today) {
    $date = $today;
}

$openHour  = (int)$court['opening_hour'];
$closeHour = (int)$court['closing_hour'];
$nowHour   = (int)date('G');

$booked = [];
$resB = sqlsrv_query($conn, "SELECT slot_hour FROM booking_slots WHERE court_id = ? AND slot_date = ?", array($id, $date));
while ($r = sqlsrv_fetch_array($resB, SQLSRV_FETCH_ASSOC)) {
    $booked[] = (int)$r['slot_hour'];
}

$blocks = [];
$resBl = sqlsrv_query($conn, "SELECT start_hour, end_hour FROM court_blocks WHERE court_id = ? AND block_date = ?", array($id, $date));
while ($r = sqlsrv_fetch_array($resBl, SQLSRV_FETCH_ASSOC)) {
    $blocks[] = $r;
}

$slots = [];
for ($h = $openHour; $h < $closeHour; $h++) {
    $status = 'Open';
    if ($date < $today || ($date === $today && $h <= $nowHour)) {
        $status = 'Past';
    } elseif (in_array($h, $booked)) {
        $status = 'Booked';
    } else {
        foreach ($blocks as $bl) {
            if ($h >= (int)$bl['start_hour'] && $h < (int)$bl['end_hour']) {
                $status = 'Blocked';
                break;
            }
        }
    }
    $slots[$h] = $status;
}

$hasOpen = in_array('Open', $slots);
$firstOpen = $hasOpen ? array_search('Open', $slots) : $openHour;
$imgSrc = (!empty($court['photo']) && file_exists($court['photo'])) ? $court['photo'] : 'assets/img/branch-default.jpg';

$flashErr = (isset($_SESSION['flash_error']) ? $_SESSION['flash_error'] : '');
unset($_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($court['name']); ?> | PickleSmash</title>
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
        <?php if ($loggedIn && $userRole === 'manager'): ?>
          <li class="nav-item"><a class="nav-link" href="manager/index.php">Manager</a></li>
          <li class="nav-item"><button type="button" class="btn btn-outline-light btn-sm ms-lg-1" data-bs-toggle="modal" data-bs-target="#logoutModal">Log out</button></li>
        <?php elseif ($loggedIn): ?>
          <li class="nav-item"><a class="nav-link" href="dashboard.php">My Plays</a></li>
          <li class="nav-item"><a class="nav-link" href="profile.php">Profile</a></li>
          <li class="nav-item"><button type="button" class="btn btn-outline-light btn-sm ms-lg-1" data-bs-toggle="modal" data-bs-target="#logoutModal">Log out</button></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="login.html">Log in</a></li>
          <li class="nav-item"><a class="nav-link" href="register.html">Register</a></li>
        <?php endif; ?>
        <li class="nav-item"><a class="btn btn-light btn-sm fw-semibold text-success ms-lg-1" href="venues.php">Book a Court</a></li>
      </ul>
    </div>
  </div>
</nav>

<main class="container py-5">
  <?php if ($flashErr !== ''): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($flashErr); ?></div>
  <?php endif; ?>

  <div class="row g-4">
    <!-- Court Info -->
    <div class="col-12 col-lg-5">
      <div class="card">
        <img src="<?php echo htmlspecialchars($imgSrc); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($court['venue_name']); ?>">
        <div class="card-body">
          <span class="badge bg-success mb-2"><?php echo htmlspecialchars($court['city']); ?></span>
          <span class="badge bg-secondary mb-2">Pickleball</span>
          <h1 class="h3 fw-bold mt-1"><?php echo htmlspecialchars($court['name']); ?></h1>
          <p class="mb-1"><strong><?php echo htmlspecialchars($court['venue_name']); ?></strong></p>
          <p class="small text-muted mb-2"><?php echo htmlspecialchars($court['address']); ?></p>
          <p class="h5 fw-bold text-success mb-2">&#8369;<?php echo number_format((float)$court['hourly_rate'], 2); ?> <span class="small fw-normal text-muted">per hour</span></p>
          <?php if (!empty($court['description'])): ?>
            <p class="small text-secondary"><?php echo htmlspecialchars($court['description']); ?></p>
          <?php endif; ?>
          <p class="small text-muted mb-0">
            Branch Hours: <?php echo date('g:i A', strtotime($openHour . ':00')); ?> to <?php echo ($closeHour === 24) ? '12:00 AM' : date('g:i A', strtotime($closeHour . ':00')); ?>
          </p>
        </div>
      </div>
    </div>

    <!-- Date Picker & Hourly Schedule -->
    <div class="col-12 col-lg-7">
      <div class="card p-4">
        <h2 class="h4 fw-bold text-success mb-3">Pick a Date and Time</h2>

        <form method="GET" action="court.php" class="row g-2 align-items-end mb-4">
          <input type="hidden" name="id" value="<?php echo (int)$court['id']; ?>">
          <div class="col-12 col-sm-7">
            <label for="book-date" class="form-label fw-semibold">Select Date</label>
            <input type="date" id="book-date" name="date" class="form-control" min="<?php echo $today; ?>" value="<?php echo htmlspecialchars($date); ?>">
          </div>
          <div class="col-auto">
            <button type="submit" class="btn btn-outline-green">Check Availability</button>
          </div>
        </form>

        <h6 class="fw-bold mb-2">Hourly Schedule for <?php echo date('D, M j, Y', strtotime($date)); ?></h6>
        <div class="table-responsive mb-4">
          <table class="table-form">
            <tr>
              <th>Time Slot</th>
              <th>Rate</th>
              <th>Status</th>
            </tr>
            <?php foreach ($slots as $h => $status): ?>
              <?php
              $startLbl = date('g:i A', strtotime($h . ':00'));
              $endLbl = ($h + 1 === 24) ? '12:00 AM' : date('g:i A', strtotime(($h + 1) . ':00'));
              ?>
              <tr>
                <td><?php echo $startLbl . ' - ' . $endLbl; ?></td>
                <td>&#8369;<?php echo number_format((float)$court['hourly_rate'], 2); ?></td>
                <td>
                  <?php if ($status === 'Open'): ?>
                    <span class="badge bg-success">Open</span>
                  <?php elseif ($status === 'Booked'): ?>
                    <span class="badge bg-danger">Booked</span>
                  <?php elseif ($status === 'Blocked'): ?>
                    <span class="badge bg-warning text-dark">Blocked</span>
                  <?php else: ?>
                    <span class="badge bg-secondary">Past</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </table>
        </div>

        <?php if (!$loggedIn): ?>
          <a href="login.html" class="btn btn-green w-100">Log in to Book This Court</a>
        <?php elseif ($userRole !== 'player'): ?>
          <div class="alert alert-light border mb-0">Admin accounts cannot book player rentals here. Use Rentals in the Manager panel.</div>
        <?php elseif (!$hasOpen): ?>
          <div class="alert alert-light border mb-0">No open slots left for this date. Please select another date above.</div>
        <?php else: ?>
          <form method="POST" action="book_review.php">
            <input type="hidden" name="court_id" value="<?php echo (int)$court['id']; ?>">
            <input type="hidden" name="date" value="<?php echo htmlspecialchars($date); ?>">
            <div class="row g-3 mb-3">
              <div class="col-12 col-sm-6">
                <label for="start_hour" class="form-label fw-semibold">Start Time</label>
                <select name="start_hour" id="start_hour" class="form-select">
                  <?php for ($h = $openHour; $h < $closeHour; $h++): ?>
                    <?php if ((isset($slots[$h]) ? $slots[$h] : '') === 'Open'): ?>
                      <option value="<?php echo $h; ?>" <?php echo $h === $firstOpen ? 'selected' : ''; ?>><?php echo date('g:i A', strtotime($h . ':00')); ?></option>
                    <?php endif; ?>
                  <?php endfor; ?>
                </select>
              </div>
              <div class="col-12 col-sm-6">
                <label for="end_hour" class="form-label fw-semibold">End Time</label>
                <select name="end_hour" id="end_hour" class="form-select">
                  <?php for ($h = $firstOpen + 1; $h <= $closeHour; $h++): ?>
                    <option value="<?php echo $h; ?>" <?php echo $h === ($firstOpen + 1) ? 'selected' : ''; ?>><?php echo ($h === 24) ? '12:00 AM (Midnight)' : date('g:i A', strtotime($h . ':00')); ?></option>
                  <?php endfor; ?>
                </select>
              </div>
            </div>
            <p class="small text-muted mb-3">Rate is &#8369;<?php echo number_format((float)$court['hourly_rate'], 2); ?>/hour. Next step shows your total payment and confirmation before booking.</p>
            <button type="submit" class="btn btn-green w-100">Review Booking &amp; Total Payment</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>

<?php if ($loggedIn): ?>
<div class="modal fade" id="logoutModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Confirm Log Out</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body">Are you sure you want to log out?</div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><a href="logout.php" class="btn btn-danger">Yes, Log Out</a></div>
    </div>
  </div>
</div>
<?php endif; ?>

<footer class="py-4 bg-white border-top mt-auto">
  <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
    <div><strong class="text-success">PickleSmash Pickleball Club</strong><div class="small text-muted">Open Daily &middot; 6:00 AM - 11:00 PM</div></div>
    <div class="small text-muted">Cavite Branches: Silang &middot; Dasmarinas &middot; Imus &middot; Bacoor &middot; Trece</div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous"></script>
</body>
</html>
