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

$editId = (isset($_GET['edit']) ? (int)$_GET['edit'] : 0);
$editing = null;
if ($editId > 0) {
    $resEd = sqlsrv_query($conn, "SELECT * FROM courts WHERE id = ? AND venue_id = ? AND sport_id = ?", array($editId, $vid, $pid));
    $editing = sqlsrv_fetch_array($resEd, SQLSRV_FETCH_ASSOC);
}

$courts = [];
$resList = sqlsrv_query($conn, "SELECT * FROM courts WHERE venue_id = ? AND sport_id = ? ORDER BY name", array($vid, $pid));
while ($r = sqlsrv_fetch_array($resList, SQLSRV_FETCH_ASSOC)) { $courts[] = $r; }

$flashOk = (isset($_SESSION['flash_success']) ? $_SESSION['flash_success'] : '');
$flashErr = (isset($_SESSION['flash_error']) ? $_SESSION['flash_error'] : '');
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Courts &amp; Rates | Play Together Pickleball</title>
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
      <li class="nav-item"><a class="nav-link py-1 px-3 active bg-success" href="courts.php">Courts</a></li>
      <li class="nav-item"><a class="nav-link py-1 px-3 text-success" href="blocks.php">Blocked Hours</a></li>
      <li class="nav-item"><a class="nav-link py-1 px-3 text-success" href="bookings.php">Rentals</a></li>
      <li class="nav-item"><a class="nav-link py-1 px-3 text-success" href="venue.php">Branch Details</a></li>
    </ul>

    <form method="POST" action="switch_branch.php" class="d-flex align-items-center gap-2">
      <input type="hidden" name="return_to" value="courts.php">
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

  <h1 class="h3 fw-bold mb-3">Courts &amp; Rates &mdash; <?php echo htmlspecialchars($venue['city']); ?></h1>

  <div class="card p-4 mb-4">
    <h2 class="h5 fw-bold text-success mb-3"><?php echo $editing ? 'Edit Pickleball Court' : 'Add a Pickleball Court'; ?></h2>
    <form method="POST" action="courts_process.php" class="row g-3 align-items-end">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?php echo $editing ? (int)$editing['id'] : 0; ?>">
      <div class="col-12 col-md-5">
        <label for="name" class="form-label fw-semibold">Court Name</label>
        <input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars(isset($editing['name']) ? $editing['name'] : ''); ?>" placeholder="e.g. Court 1" required>
      </div>
      <div class="col-12 col-md-4">
        <label for="hourly_rate" class="form-label fw-semibold">Rate per Hour (&#8369;)</label>
        <input type="number" id="hourly_rate" name="hourly_rate" class="form-control" min="1" step="0.01" value="<?php echo htmlspecialchars(isset($editing['hourly_rate']) ? $editing['hourly_rate'] : ''); ?>" required>
      </div>
      <div class="col-auto d-flex gap-2">
        <button type="submit" class="btn btn-green"><?php echo $editing ? 'Save Changes' : 'Add Court'; ?></button>
        <?php if ($editing): ?>
          <a href="courts.php" class="btn btn-outline-secondary">Cancel</a>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <?php if (empty($courts)): ?>
    <div class="alert alert-light border">No pickleball courts in this branch yet. Add your first court above.</div>
  <?php else: ?>
    <div class="table-responsive bg-white rounded border">
      <table class="table-form">
        <tr><th>Court</th><th>Rate</th><th>Status</th><th>Actions</th></tr>
        <?php foreach ($courts as $c): ?>
          <?php $cid = (int)$c['id']; ?>
          <tr>
            <td><?php echo htmlspecialchars($c['name']); ?> <span class="badge bg-success ms-1">Pickleball</span></td>
            <td>&#8369;<?php echo number_format((float)$c['hourly_rate'], 2); ?>/hr</td>
            <td>
              <?php if ((int)$c['is_active'] === 1): ?>
                <span class="badge bg-success">Open for booking</span>
              <?php else: ?>
                <span class="badge bg-warning text-dark">Hidden</span>
              <?php endif; ?>
            </td>
            <td>
              <div class="d-flex gap-2 flex-wrap">
                <a href="courts.php?edit=<?php echo $cid; ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                <form method="POST" action="courts_process.php" class="d-inline">
                  <input type="hidden" name="action" value="toggle">
                  <input type="hidden" name="id" value="<?php echo $cid; ?>">
                  <button type="submit" class="btn btn-sm btn-outline-secondary"><?php echo (int)$c['is_active'] === 1 ? 'Hide' : 'Show'; ?></button>
                </form>
                <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#delCourt<?php echo $cid; ?>">Delete</button>
              </div>

              <div class="modal fade" id="delCourt<?php echo $cid; ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                  <div class="modal-content">
                    <form method="POST" action="courts_process.php">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?php echo $cid; ?>">
                      <div class="modal-header"><h5 class="modal-title">Delete Court?</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                      <div class="modal-body">Are you sure you want to delete <strong><?php echo htmlspecialchars($c['name']); ?></strong>?</div>
                      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-danger">Yes, Delete</button></div>
                    </form>
                  </div>
                </div>
              </div>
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
