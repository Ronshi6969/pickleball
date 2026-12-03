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
$userRole = $_SESSION['role'] ?? '';

$resSport = sqlsrv_query($conn, "SELECT TOP 1 id FROM sports WHERE name = 'Pickleball'");
$rowSport = sqlsrv_fetch_array($resSport, SQLSRV_FETCH_ASSOC);
$pid = $rowSport ? (int)$rowSport['id'] : 1;

$location = trim($_GET['location'] ?? '');

$sqlLocs = "SELECT v.city, v.name, COUNT(c.id) AS court_count
            FROM venues v
            LEFT JOIN courts c ON c.venue_id = v.id AND c.is_active = 1 AND c.sport_id = ?
            GROUP BY v.city, v.name
            ORDER BY v.city";
$resLocs = sqlsrv_query($conn, $sqlLocs, array($pid));
$locations = [];
while ($row = sqlsrv_fetch_array($resLocs, SQLSRV_FETCH_ASSOC)) {
    $locations[] = $row;
}

$sqlCourts = "SELECT c.id, c.name, c.hourly_rate, v.name AS venue_name, v.address, v.city, v.photo, v.opening_hour, v.closing_hour
              FROM courts c
              JOIN venues v ON v.id = c.venue_id
              WHERE c.is_active = 1 AND c.sport_id = ?";
$params = array($pid);
if ($location !== '') {
    $sqlCourts .= " AND (v.city LIKE ? OR v.address LIKE ?)";
    $like = '%' . $location . '%';
    $params[] = $like;
    $params[] = $like;
}
$sqlCourts .= " ORDER BY v.city, c.name";
$resCourts = sqlsrv_query($conn, $sqlCourts, $params);
$courts = [];
while ($row = sqlsrv_fetch_array($resCourts, SQLSRV_FETCH_ASSOC)) {
    $courts[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pickleball Courts | Play Together Pickleball</title>
  <link rel="icon" type="image/png" href="assets/img/logo-mark.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">
  <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- Navbar -->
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
  <h1 class="fw-bold mb-1">Pickleball Courts</h1>
  <p class="text-muted mb-4">Choose a branch location in Cavite to view available courts.</p>

  <!-- Location-only search form with HTML5 datalist + branch suggestions -->
  <div class="card mb-4">
    <div class="card-body">
      <form method="GET" action="venues.php" class="row g-2 align-items-end">
        <div class="col-12 col-md-8">
          <label for="location" class="form-label fw-semibold">Location</label>
          <input type="text" class="form-control" id="location" name="location" list="branch-locations" value="<?php echo htmlspecialchars($location); ?>" placeholder="Select or type branch location (Silang, Dasmarinas, Imus, Bacoor, Trece)">
          <datalist id="branch-locations">
            <?php foreach ($locations as $l): ?>
              <option value="<?php echo htmlspecialchars($l['city']); ?>">
            <?php endforeach; ?>
          </datalist>
        </div>
        <div class="col-auto">
          <button type="submit" class="btn btn-green">Search</button>
        </div>
        <?php if ($location !== ''): ?>
          <div class="col-auto">
            <a href="venues.php" class="btn btn-outline-secondary">Clear</a>
          </div>
        <?php endif; ?>
      </form>

      <div class="mt-3 pt-3 border-top d-flex flex-wrap align-items-center gap-2">
        <span class="small fw-semibold text-muted me-1">Available branch locations:</span>
        <a href="venues.php" class="btn btn-sm <?php echo $location === '' ? 'btn-green' : 'btn-outline-secondary'; ?>">All branches</a>
        <?php foreach ($locations as $l): ?>
          <?php $isActive = strtolower($location) === strtolower($l['city']); ?>
          <a href="venues.php?location=<?php echo urlencode($l['city']); ?>" class="btn btn-sm <?php echo $isActive ? 'btn-green' : 'btn-outline-secondary'; ?>">
            <?php echo htmlspecialchars($l['city']); ?> (<?php echo (int)$l['court_count']; ?>)
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <?php if (count($courts) === 0): ?>
    <div class="alert alert-light border text-center p-4">
      <h5 class="fw-bold">No pickleball courts match that location</h5>
      <p class="text-muted mb-2">Pick one of the available branch locations above or view all courts.</p>
      <a href="venues.php" class="btn btn-sm btn-green">View All Branches</a>
    </div>
  <?php else: ?>
    <p class="text-muted mb-3"><?php echo count($courts); ?> pickleball court<?php echo count($courts) === 1 ? '' : 's'; ?> found</p>
    <div class="row g-4">
      <?php foreach ($courts as $c): ?>
        <?php
        $imgSrc = (!empty($c['photo']) && file_exists($c['photo'])) ? $c['photo'] : 'assets/img/branch-default.jpg';
        $openStr = date('g:i A', mktime((int)$c['opening_hour'], 0, 0, 1, 1, 2000));
        $closeStr = ((int)$c['closing_hour'] === 24) ? '12:00 AM' : date('g:i A', mktime((int)$c['closing_hour'], 0, 0, 1, 1, 2000));
        ?>
        <div class="col-12 col-md-4">
          <div class="card h-100">
            <img src="<?php echo htmlspecialchars($imgSrc); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($c['venue_name']); ?>">
            <div class="card-body">
              <span class="badge bg-success mb-2"><?php echo htmlspecialchars($c['city']); ?></span>
              <span class="badge bg-secondary mb-2">Pickleball</span>
              <h5 class="card-title fw-bold"><?php echo htmlspecialchars($c['name']); ?></h5>
              <p class="card-text small mb-1"><strong><?php echo htmlspecialchars($c['venue_name']); ?></strong></p>
              <p class="card-text small text-muted mb-2">
                <?php echo htmlspecialchars($c['address']); ?><br>
                Open <?php echo $openStr; ?> to <?php echo $closeStr; ?>
              </p>
              <p class="fw-bold text-success mb-0">&#8369;<?php echo number_format((float)$c['hourly_rate'], 2); ?> <span class="fw-normal text-muted small">per hour</span></p>
            </div>
            <div class="card-footer bg-transparent border-0">
              <a href="court.php?id=<?php echo (int)$c['id']; ?>" class="btn btn-green btn-sm w-100">Check Times</a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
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
    <div><strong class="text-success">Play Together Pickleball Club</strong><div class="small text-muted">Open Daily &middot; 6:00 AM - 11:00 PM</div></div>
    <div class="small text-muted">Cavite Branches: Silang &middot; Dasmarinas &middot; Imus &middot; Bacoor &middot; Trece</div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous"></script>
</body>
</html>
