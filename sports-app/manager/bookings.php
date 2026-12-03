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

if (!isset($_SESSION['user_id']) || (isset($_SESSION['role']) ? $_SESSION['role'] : '') !== 'manager') {
    header("Location: ../login.html");
    exit;
}

$uid = (int)$_SESSION['user_id'];
$resSport = sqlsrv_query($conn, "SELECT TOP 1 id FROM sports WHERE name = 'Pickleball'");
$rowSport = sqlsrv_fetch_array($resSport, SQLSRV_FETCH_ASSOC);
$pid = $rowSport ? (int)$rowSport['id'] : 1;

$branches = [];
$resAll = sqlsrv_query($conn, "SELECT * FROM venues WHERE manager_id = ? ORDER BY city, id", array($uid));
while ($r = sqlsrv_fetch_array($resAll, SQLSRV_FETCH_ASSOC)) { $branches[] = $r; }

$activeId = (isset($_SESSION['manager_branch_id']) ? (int)$_SESSION['manager_branch_id'] : 0);
$venue = null;
foreach ($branches as $b) { if ((int)$b['id'] === $activeId) { $venue = $b; break; } }
if (!$venue && !empty($branches)) { $venue = $branches[0]; }
$_SESSION['manager_branch_id'] = (int)$venue['id'];
$vid = (int)$venue['id'];

$today = date('Y-m-d');
$show = ((isset($_GET['show']) ? $_GET['show'] : 'upcoming') === 'all') ? 'all' : 'upcoming';

$activeCourts = [];
$resAc = sqlsrv_query($conn, "SELECT id, name, hourly_rate FROM courts WHERE venue_id = ? AND sport_id = ? AND is_active = 1 ORDER BY name", array($vid, $pid));
while ($r = sqlsrv_fetch_array($resAc, SQLSRV_FETCH_ASSOC)) { $activeCourts[] = $r; }

$players = [];
$resPl = sqlsrv_query($conn, "SELECT id, name, email FROM users WHERE role = 'player' ORDER BY name");
while ($r = sqlsrv_fetch_array($resPl, SQLSRV_FETCH_ASSOC)) { $players[] = $r; }

$sql = "SELECT b.id, b.reference, b.booking_date, b.start_hour, b.end_hour, b.total_price, b.status,
               c.name AS court_name, u.name AS player, u.email
        FROM bookings b
        JOIN courts c ON c.id = b.court_id
        JOIN users u ON u.id = b.user_id
        WHERE c.venue_id = ? AND c.sport_id = ?";
$params = array($vid, $pid);
if ($show === 'upcoming') {
    $sql .= " AND b.status = 'confirmed' AND b.booking_date >= ?";
    $params[] = $today;
}
$sql .= " ORDER BY b.booking_date " . ($show === 'upcoming' ? 'ASC' : 'DESC') . ", b.start_hour";
$rows = [];
$resR = sqlsrv_query($conn, $sql, $params);
while ($r = sqlsrv_fetch_array($resR, SQLSRV_FETCH_ASSOC)) { $rows[] = $r; }

$flashOk = (isset($_SESSION['flash_success']) ? $_SESSION['flash_success'] : '');
$flashErr = (isset($_SESSION['flash_error']) ? $_SESSION['flash_error'] : '');
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Court Rentals | Play Together Pickleball</title>
  <link rel="icon" type="image/png" href="../assets/img/logo-mark.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">
  <link rel="stylesheet" href="../style.css">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-green">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="../index.html">
      <img src="../assets/img/logo-mark.png" alt="Logo" width="32" height="32" class="rounded bg-white p-1">
      <span>Play Together Pickleball</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
        <li class="nav-item"><a class="nav-link" href="../index.html">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="../venues.php">Courts</a></li>
        <li class="nav-item"><a class="nav-link" href="../openplays.php">Open Play</a></li>
        <li class="nav-item"><a class="nav-link active fw-bold" href="index.php">Manager</a></li>
        <li class="nav-item"><a class="btn btn-light btn-sm fw-semibold text-success ms-lg-1" href="../venues.php">Book a Court</a></li>
        <li class="nav-item"><button type="button" class="btn btn-outline-light btn-sm ms-lg-1" data-bs-toggle="modal" data-bs-target="#logoutModal">Log out</button></li>
      </ul>
    </div>
  </div>
</nav>

<div class="bg-white border-bottom py-2">
  <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
    <ul class="nav nav-pills gap-1">
      <li class="nav-item"><a class="nav-link py-1 px-3 text-success" href="index.php">Overview</a></li>
      <li class="nav-item"><a class="nav-link py-1 px-3 text-success" href="openplays.php">Open Plays</a></li>
      <li class="nav-item"><a class="nav-link py-1 px-3 text-success" href="courts.php">Courts</a></li>
      <li class="nav-item"><a class="nav-link py-1 px-3 text-success" href="blocks.php">Blocked Hours</a></li>
      <li class="nav-item"><a class="nav-link py-1 px-3 active bg-success" href="bookings.php">Rentals</a></li>
      <li class="nav-item"><a class="nav-link py-1 px-3 text-success" href="venue.php">Branch Details</a></li>
    </ul>

    <form method="POST" action="switch_branch.php" class="d-flex align-items-center gap-2">
      <input type="hidden" name="return_to" value="bookings.php">
      <label for="switch_branch_id" class="small fw-semibold text-muted mb-0">Branch:</label>
      <select id="switch_branch_id" name="switch_branch_id" class="form-select form-select-sm" style="width:auto;">
        <?php foreach ($branches as $b): ?>
          <option value="<?php echo (int)$b['id']; ?>" <?php echo (int)$b['id'] === $vid ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($b['city'] . ' - ' . $b['name']); ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-sm btn-green">Go</button>
    </form>
  </div>
</div>

<main class="container py-4">
  <?php if ($flashOk !== ''): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($flashOk); ?></div>
  <?php endif; ?>
  <?php if ($flashErr !== ''): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($flashErr); ?></div>
  <?php endif; ?>

  <h1 class="h3 fw-bold mb-3">Court Rentals &mdash; <?php echo htmlspecialchars($venue['city']); ?></h1>

  <?php if (empty($activeCourts)): ?>
    <div class="alert alert-light border mb-4"><a href="courts.php">Add an active pickleball court first</a> before creating rentals.</div>
  <?php else: ?>
    <div class="card p-4 mb-4">
      <h2 class="h5 fw-bold text-success mb-3">Create a Court Rental</h2>
      <form method="POST" action="bookings_process.php">
        <input type="hidden" name="action" value="create">
        <input type="hidden" name="show" value="<?php echo $show; ?>">
        <div class="row g-3 mb-3">
          <div class="col-12 col-md-4">
            <label for="court_id" class="form-label fw-semibold">Court</label>
            <select id="court_id" name="court_id" class="form-select">
              <?php foreach ($activeCourts as $c): ?>
                <option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars($c['name']) . ' (&#8369;' . number_format((float)$c['hourly_rate'], 2) . '/hr)'; ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12 col-md-4">
            <label for="user_id" class="form-label fw-semibold">Player</label>
            <select id="user_id" name="user_id" class="form-select">
              <?php if (empty($players)): ?>
                <option value="0">No players registered yet</option>
              <?php else: ?>
                <?php foreach ($players as $u): ?>
                  <option value="<?php echo (int)$u['id']; ?>"><?php echo htmlspecialchars($u['name'] . ' (' . $u['email'] . ')'); ?></option>
                <?php endforeach; ?>
              <?php endif; ?>
            </select>
          </div>
          <div class="col-12 col-md-4">
            <label for="booking_date" class="form-label fw-semibold">Date</label>
            <input type="date" id="booking_date" name="booking_date" class="form-control" min="<?php echo $today; ?>" value="<?php echo $today; ?>" required>
          </div>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-6">
            <label for="start_hour" class="form-label fw-semibold">From</label>
            <select id="start_hour" name="start_hour" class="form-select">
              <?php for ($h = (int)$venue['opening_hour']; $h < (int)$venue['closing_hour']; $h++): ?>
                <option value="<?php echo $h; ?>"><?php echo date('g:i A', strtotime($h . ':00')); ?></option>
              <?php endfor; ?>
            </select>
          </div>
          <div class="col-6">
            <label for="end_hour" class="form-label fw-semibold">Until</label>
            <select id="end_hour" name="end_hour" class="form-select">
              <?php for ($h = (int)$venue['opening_hour'] + 1; $h <= (int)$venue['closing_hour']; $h++): ?>
                <option value="<?php echo $h; ?>"><?php echo $h === 24 ? '12:00 AM (Midnight)' : date('g:i A', strtotime($h . ':00')); ?></option>
              <?php endfor; ?>
            </select>
          </div>
        </div>
        <button type="submit" class="btn btn-green">Create Court Rental</button>
      </form>
    </div>
  <?php endif; ?>

  <ul class="nav nav-pills mb-3">
    <li class="nav-item"><a class="nav-link <?php echo $show === 'upcoming' ? 'active bg-success' : 'text-success'; ?>" href="bookings.php?show=upcoming">Upcoming</a></li>
    <li class="nav-item"><a class="nav-link <?php echo $show === 'all' ? 'active bg-success' : 'text-success'; ?>" href="bookings.php?show=all">All History</a></li>
  </ul>

  <?php if (empty($rows)): ?>
    <div class="alert alert-light border">No court rentals to show yet.</div>
  <?php else: ?>
    <div class="table-responsive bg-white rounded border">
      <table class="table-form">
        <tr><th>Ref</th><th>Date</th><th>Time</th><th>Court</th><th>Player</th><th>Total</th><th>Status</th><th></th></tr>
        <?php foreach ($rows as $b): ?>
          <?php
          $bid = (int)$b['id'];
          $startsAt = strtotime($b['booking_date'] . ' ' . $b['start_hour'] . ':00');
          $future = ($b['status'] === 'confirmed' && $startsAt > time());
          $startStr = date('g:i A', strtotime($b['start_hour'] . ':00'));
          $endStr = ((int)$b['end_hour'] === 24) ? '12:00 AM' : date('g:i A', strtotime($b['end_hour'] . ':00'));
          ?>
          <tr>
            <td><strong><?php echo htmlspecialchars($b['reference']); ?></strong></td>
            <td><?php echo date('D, M j, Y', strtotime($b['booking_date'])); ?></td>
            <td><?php echo $startStr . ' to ' . $endStr; ?></td>
            <td><?php echo htmlspecialchars($b['court_name']); ?></td>
            <td><?php echo htmlspecialchars($b['player']); ?><br><span class="small text-muted"><?php echo htmlspecialchars($b['email']); ?></span></td>
            <td>&#8369;<?php echo number_format((float)$b['total_price'], 2); ?></td>
            <td>
              <?php if ($b['status'] === 'confirmed'): ?>
                <span class="badge bg-success">Confirmed</span>
              <?php else: ?>
                <span class="badge bg-danger">Cancelled</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($future): ?>
                <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#cancelRent<?php echo $bid; ?>">Cancel</button>

                <div class="modal fade" id="cancelRent<?php echo $bid; ?>" tabindex="-1" aria-hidden="true">
                  <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                      <form method="POST" action="bookings_process.php">
                        <input type="hidden" name="action" value="cancel">
                        <input type="hidden" name="show" value="<?php echo $show; ?>">
                        <input type="hidden" name="id" value="<?php echo $bid; ?>">
                        <div class="modal-header"><h5 class="modal-title">Cancel Booking?</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                        <div class="modal-body">Are you sure you want to cancel <strong><?php echo htmlspecialchars($b['player']); ?></strong>'s booking for <strong><?php echo htmlspecialchars($b['court_name']); ?></strong>?</div>
                        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep Booking</button><button type="submit" class="btn btn-danger">Yes, Cancel Booking</button></div>
                      </form>
                    </div>
                  </div>
                </div>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  <?php endif; ?>
</main>

<div class="modal fade" id="logoutModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Confirm Log Out</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body">Are you sure you want to log out?</div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><a href="../logout.php" class="btn btn-danger">Yes, Log Out</a></div>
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
