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
while ($r = sqlsrv_fetch_array($resAll, SQLSRV_FETCH_ASSOC)) {
    $branches[] = $r;
}

$activeId = (isset($_SESSION['manager_branch_id']) ? (int)$_SESSION['manager_branch_id'] : 0);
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
$_SESSION['manager_branch_id'] = (int)$venue['id'];
$vid = (int)$venue['id'];

$today = date('Y-m-d');
$r1 = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT COUNT(*) AS cnt FROM courts WHERE venue_id = ? AND sport_id = ? AND is_active = 1", array($vid, $pid)), SQLSRV_FETCH_ASSOC);
$r2 = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT COUNT(*) AS cnt FROM bookings b JOIN courts c ON c.id = b.court_id WHERE c.venue_id = ? AND c.sport_id = ? AND b.status = 'confirmed' AND b.booking_date >= ?", array($vid, $pid, $today)), SQLSRV_FETCH_ASSOC);
$r3 = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT COUNT(*) AS cnt FROM open_plays WHERE venue_id = ? AND sport_id = ? AND play_date >= ?", array($vid, $pid, $today)), SQLSRV_FETCH_ASSOC);
$r4 = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT COALESCE(SUM(r.slots), 0) AS cnt FROM open_play_registrations r JOIN open_plays o ON o.id = r.open_play_id WHERE o.venue_id = ? AND o.sport_id = ? AND o.play_date >= ? AND r.status = 'joined'", array($vid, $pid, $today)), SQLSRV_FETCH_ASSOC);

$branchImg = (!empty($venue['photo']) && file_exists('../' . $venue['photo'])) ? ('../' . $venue['photo']) : '../assets/img/branch-default.jpg';

$flashOk = (isset($_SESSION['flash_success']) ? $_SESSION['flash_success'] : '');
$flashErr = (isset($_SESSION['flash_error']) ? $_SESSION['flash_error'] : '');
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manager | Play Together Pickleball</title>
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
      <li class="nav-item"><a class="nav-link py-1 px-3 active bg-success" href="index.php">Overview</a></li>
      <li class="nav-item"><a class="nav-link py-1 px-3 text-success" href="openplays.php">Open Plays</a></li>
      <li class="nav-item"><a class="nav-link py-1 px-3 text-success" href="courts.php">Courts</a></li>
      <li class="nav-item"><a class="nav-link py-1 px-3 text-success" href="blocks.php">Blocked Hours</a></li>
      <li class="nav-item"><a class="nav-link py-1 px-3 text-success" href="bookings.php">Rentals</a></li>
      <li class="nav-item"><a class="nav-link py-1 px-3 text-success" href="venue.php">Branch Details</a></li>
    </ul>

    <form method="POST" action="switch_branch.php" class="d-flex align-items-center gap-2">
      <input type="hidden" name="return_to" value="index.php">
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

<main>
<?php if ($flashOk !== ''): ?>
  <div class="container mt-3"><div class="alert alert-success"><?php echo htmlspecialchars($flashOk); ?></div></div>
<?php endif; ?>
<?php if ($flashErr !== ''): ?>
  <div class="container mt-3"><div class="alert alert-danger"><?php echo htmlspecialchars($flashErr); ?></div></div>
<?php endif; ?>

<section class="bg-white border-bottom py-4">
  <div class="container">
    <div class="d-flex flex-column flex-md-row align-items-md-center gap-4">
      <img src="<?php echo htmlspecialchars($branchImg); ?>" alt="<?php echo htmlspecialchars($venue['name']); ?>" class="branch-thumb">
      <div>
        <span class="badge bg-success mb-2"><?php echo htmlspecialchars($venue['city']); ?> Branch</span>
        <h1 class="h3 fw-bold mb-1"><?php echo htmlspecialchars($venue['name']); ?></h1>
        <p class="text-muted mb-3"><?php echo htmlspecialchars($venue['address']); ?></p>
        <a href="venue.php" class="btn btn-sm btn-green">Edit Branch &amp; Photo</a>
      </div>
    </div>
  </div>
</section>

<div class="container py-4">
  <div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="card text-center p-3"><div class="h2 fw-bold text-success mb-0"><?php echo (int)$r1['cnt']; ?></div><div class="small text-muted">Active courts</div></div></div>
    <div class="col-6 col-md-3"><div class="card text-center p-3"><div class="h2 fw-bold text-success mb-0"><?php echo (int)$r2['cnt']; ?></div><div class="small text-muted">Upcoming rentals</div></div></div>
    <div class="col-6 col-md-3"><div class="card text-center p-3"><div class="h2 fw-bold text-success mb-0"><?php echo (int)$r3['cnt']; ?></div><div class="small text-muted">Upcoming open plays</div></div></div>
    <div class="col-6 col-md-3"><div class="card text-center p-3"><div class="h2 fw-bold text-success mb-0"><?php echo (int)$r4['cnt']; ?></div><div class="small text-muted">Open play slots taken</div></div></div>
  </div>

  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h2 class="h4 fw-bold mb-0">All Play Together Branches</h2>
    <a href="venue.php#add-branch" class="btn btn-sm btn-outline-green">+ Add Branch</a>
  </div>
  <div class="row g-3 mb-4">
    <?php foreach ($branches as $b): ?>
      <?php
      $bid = (int)$b['id'];
      $isCur = ($bid === $vid);
      $rc = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT COUNT(*) AS cnt FROM courts WHERE venue_id = ? AND sport_id = ? AND is_active = 1", array($bid, $pid)), SQLSRV_FETCH_ASSOC);
      ?>
      <div class="col-12 col-sm-6 col-lg">
        <div class="card h-100 <?php echo $isCur ? 'border-success bg-light' : ''; ?>">
          <div class="card-body d-flex flex-column">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="badge <?php echo $isCur ? 'bg-success' : 'bg-secondary'; ?>"><?php echo $isCur ? 'Active' : 'Branch'; ?></span>
              <span class="small text-muted"><?php echo (int)$rc['cnt']; ?> court<?php echo (int)$rc['cnt'] === 1 ? '' : 's'; ?></span>
            </div>
            <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($b['city']); ?></h5>
            <p class="small text-muted mb-3 flex-grow-1"><?php echo htmlspecialchars($b['address']); ?></p>
            <form method="POST" action="switch_branch.php">
              <input type="hidden" name="return_to" value="index.php">
              <input type="hidden" name="switch_branch_id" value="<?php echo $bid; ?>">
              <button type="submit" class="btn btn-sm w-100 <?php echo $isCur ? 'btn-green' : 'btn-outline-secondary'; ?>">
                <?php echo $isCur ? 'Selected' : 'Manage ' . htmlspecialchars($b['city']); ?>
              </button>
            </form>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="row g-3">
    <div class="col-12 col-md-3"><a href="openplays.php" class="card h-100 text-decoration-none"><div class="card-body"><h5 class="card-title fw-bold text-success">Manage Open Plays</h5><p class="card-text small text-muted">Create, edit and delete pickleball sessions. View player rosters.</p></div></a></div>
    <div class="col-12 col-md-3"><a href="courts.php" class="card h-100 text-decoration-none"><div class="card-body"><h5 class="card-title fw-bold text-success">Manage Courts</h5><p class="card-text small text-muted">Add pickleball courts, set hourly rates, show or hide courts.</p></div></a></div>
    <div class="col-12 col-md-3"><a href="blocks.php" class="card h-100 text-decoration-none"><div class="card-body"><h5 class="card-title fw-bold text-success">Block Out Hours</h5><p class="card-text small text-muted">Close courts temporarily for maintenance or holidays.</p></div></a></div>
    <div class="col-12 col-md-3"><a href="bookings.php" class="card h-100 text-decoration-none"><div class="card-body"><h5 class="card-title fw-bold text-success">Court Rentals</h5><p class="card-text small text-muted">Create rentals and monitor or cancel player bookings.</p></div></a></div>
  </div>
</div>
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
