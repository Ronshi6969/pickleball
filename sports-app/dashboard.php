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
$resUser = sqlsrv_query($conn, "SELECT id, name, email, avatar, skill_level FROM users WHERE id = ?", array($uid));
$user = sqlsrv_fetch_array($resUser, SQLSRV_FETCH_ASSOC);

$tab = ((isset($_GET['tab']) ? $_GET['tab'] : 'upcoming') === 'history') ? 'history' : 'upcoming';
$today = date('Y-m-d');

$sqlBookings = "SELECT b.id, b.reference, b.booking_date, b.start_hour, b.end_hour, b.total_price, b.status,
                       c.name AS court_name, v.name AS venue_name
                FROM bookings b
                JOIN courts c ON c.id = b.court_id
                JOIN venues v ON v.id = c.venue_id
                WHERE b.user_id = ? AND ";
if ($tab === 'upcoming') {
    $sqlBookings .= "b.status = 'confirmed' AND b.booking_date >= ? ORDER BY b.booking_date, b.start_hour";
} else {
    $sqlBookings .= "(b.status = 'cancelled' OR b.booking_date < ?) ORDER BY b.booking_date DESC";
}
$resBook = sqlsrv_query($conn, $sqlBookings, array($uid, $today));
$bookings = [];
while ($r = sqlsrv_fetch_array($resBook, SQLSRV_FETCH_ASSOC)) {
    $bookings[] = $r;
}

$sqlPlays = "SELECT r.id AS reg_id, r.slots, r.amount, r.status, o.id AS play_id, o.title, o.play_date,
                    o.start_time, o.end_time, v.name AS venue_name
             FROM open_play_registrations r
             JOIN open_plays o ON o.id = r.open_play_id
             JOIN venues v ON v.id = o.venue_id
             WHERE r.user_id = ? AND ";
if ($tab === 'upcoming') {
    $sqlPlays .= "r.status = 'joined' AND o.play_date >= ? ORDER BY o.play_date, o.start_time";
} else {
    $sqlPlays .= "(r.status = 'cancelled' OR o.play_date < ?) ORDER BY o.play_date DESC";
}
$resPlay = sqlsrv_query($conn, $sqlPlays, array($uid, $today));
$plays = [];
while ($r = sqlsrv_fetch_array($resPlay, SQLSRV_FETCH_ASSOC)) {
    $plays[] = $r;
}

$flashOk = (isset($_SESSION['flash_success']) ? $_SESSION['flash_success'] : '');
$flashErr = (isset($_SESSION['flash_error']) ? $_SESSION['flash_error'] : '');
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Plays | Play Together Pickleball</title>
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
        <li class="nav-item"><a class="nav-link active fw-bold" href="dashboard.php">My Plays</a></li>
        <li class="nav-item"><a class="nav-link" href="profile.php">Profile</a></li>
        <li class="nav-item"><a class="btn btn-light btn-sm fw-semibold text-success ms-lg-1" href="venues.php">Book a Court</a></li>
        <li class="nav-item"><button type="button" class="btn btn-outline-light btn-sm ms-lg-1" data-bs-toggle="modal" data-bs-target="#logoutModal">Log out</button></li>
      </ul>
    </div>
  </div>
</nav>

<main>
<?php if ($flashOk !== ''): ?>
  <div class="container mt-3"><div class="alert alert-success"><?php echo htmlspecialchars($flashOk); ?></div></div>
<?php endif; ?>
<?php if ($flashErr !== ''): ?>
  <div class="container mt-3"><div class="alert alert-danger"><?php echo htmlspecialchars($flashErr); ?></div></div>
<?php endif; ?>

<section class="bg-white border-bottom py-4">
  <div class="container">
    <div class="d-flex flex-column flex-md-row align-items-md-center gap-3">
      <?php if (!empty($user['avatar']) && file_exists($user['avatar'])): ?>
        <img src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="Profile photo" class="avatar-img">
      <?php else: ?>
        <div class="avatar-placeholder"><?php echo htmlspecialchars(strtoupper(substr($user['name'], 0, 1))); ?></div>
      <?php endif; ?>

      <div>
        <h1 class="h3 fw-bold mb-1">Hello, <?php echo htmlspecialchars(explode(' ', $user['name'])[0]); ?>!</h1>
        <p class="text-muted mb-2"><?php echo htmlspecialchars($user['name']); ?> &middot; <?php echo htmlspecialchars(ucfirst($user['skill_level'])); ?> Pickleball Player</p>
        <div class="d-flex flex-wrap gap-2">
          <a href="profile.php" class="btn btn-sm btn-green">Edit Profile</a>
          <a href="openplays.php" class="btn btn-sm btn-outline-green">Find a Game</a>
          <a href="venues.php" class="btn btn-sm btn-outline-green">Rent a Court</a>
        </div>
      </div>
    </div>
  </div>
</section>

<div class="container py-4">
  <ul class="nav nav-pills mb-4">
    <li class="nav-item"><a class="nav-link <?php echo $tab === 'upcoming' ? 'active bg-success' : 'text-success'; ?>" href="dashboard.php">Upcoming</a></li>
    <li class="nav-item"><a class="nav-link <?php echo $tab === 'history' ? 'active bg-success' : 'text-success'; ?>" href="dashboard.php?tab=history">Past Activity</a></li>
  </ul>

  <h2 class="h4 fw-bold mb-3"><?php echo $tab === 'upcoming' ? 'Reserved Courts' : 'Past Court Rentals'; ?></h2>
  <?php if (empty($bookings)): ?>
    <div class="alert alert-light border mb-4">
      <?php echo $tab === 'upcoming' ? 'No court bookings yet. <a href="venues.php">Browse courts</a>.' : 'No past court rentals yet.'; ?>
    </div>
  <?php else: ?>
    <?php foreach ($bookings as $b): ?>
      <?php
      $bid = (int)$b['id'];
      $startsAt = strtotime($b['booking_date'] . ' ' . $b['start_hour'] . ':00');
      $cancellable = ($b['status'] === 'confirmed' && $startsAt > time());
      $startStr = date('g:i A', strtotime($b['start_hour'] . ':00'));
      $endStr = ((int)$b['end_hour'] === 24) ? '12:00 AM' : date('g:i A', strtotime($b['end_hour'] . ':00'));
      ?>
      <div class="card mb-3">
        <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
          <div>
            <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($b['court_name']); ?> <span class="fw-normal small text-muted">at <?php echo htmlspecialchars($b['venue_name']); ?></span></h5>
            <div class="mb-1"><strong><?php echo date('D, M j, Y', strtotime($b['booking_date'])); ?></strong> &middot; <?php echo $startStr . ' to ' . $endStr; ?></div>
            <div class="small text-muted">Ref <?php echo htmlspecialchars($b['reference']); ?> &middot; &#8369;<?php echo number_format((float)$b['total_price'], 2); ?></div>
          </div>
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <?php if ($b['status'] === 'cancelled'): ?>
              <span class="badge bg-danger">Cancelled</span>
            <?php endif; ?>
            <a href="receipt.php?type=booking&id=<?php echo $bid; ?>" class="btn btn-sm btn-outline-secondary">Receipt</a>
            <?php if ($cancellable): ?>
              <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#cancelModal<?php echo $bid; ?>">Cancel</button>

              <div class="modal fade" id="cancelModal<?php echo $bid; ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                  <div class="modal-content">
                    <form method="POST" action="cancel_booking_process.php">
                      <input type="hidden" name="booking_id" value="<?php echo $bid; ?>">
                      <div class="modal-header"><h5 class="modal-title">Cancel Booking?</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                      <div class="modal-body">Are you sure you want to cancel your booking for <strong><?php echo htmlspecialchars($b['court_name']); ?></strong> at <strong><?php echo htmlspecialchars($b['venue_name']); ?></strong>?</div>
                      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep Booking</button><button type="submit" class="btn btn-danger">Yes, Cancel Booking</button></div>
                    </form>
                  </div>
                </div>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <h2 class="h4 fw-bold mt-4 mb-3"><?php echo $tab === 'upcoming' ? 'Joined Open Plays' : 'Past Open Plays'; ?></h2>
  <?php if (empty($plays)): ?>
    <div class="alert alert-light border">
      <?php echo $tab === 'upcoming' ? 'You have not joined any open plays yet. <a href="openplays.php">See open plays</a>.' : 'No past open plays yet.'; ?>
    </div>
  <?php else: ?>
    <?php foreach ($plays as $p): ?>
      <div class="card mb-3">
        <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
          <div>
            <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($p['title']); ?> <span class="fw-normal small text-muted">at <?php echo htmlspecialchars($p['venue_name']); ?></span></h5>
            <div class="mb-1"><strong><?php echo date('D, M j, Y', strtotime($p['play_date'])); ?></strong> &middot; <?php echo date('g:i A', strtotime($p['start_time'])) . ' to ' . date('g:i A', strtotime($p['end_time'])); ?></div>
            <div class="small text-muted"><?php echo (int)$p['slots']; ?> slot<?php echo (int)$p['slots'] > 1 ? 's' : ''; ?> &middot; &#8369;<?php echo number_format((float)$p['amount'], 2); ?></div>
          </div>
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <?php if ($p['status'] === 'cancelled'): ?>
              <span class="badge bg-danger">Left</span>
            <?php endif; ?>
            <a href="receipt.php?type=openplay&id=<?php echo (int)$p['reg_id']; ?>" class="btn btn-sm btn-outline-secondary">Receipt</a>
            <?php if ($tab === 'upcoming'): ?>
              <a href="openplays.php?date=<?php echo urlencode($p['play_date']); ?>#play-<?php echo (int)$p['play_id']; ?>" class="btn btn-sm btn-outline-green">View</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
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
