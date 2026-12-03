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
$branches = [];
$resAll = sqlsrv_query($conn, "SELECT * FROM venues WHERE manager_id = ? ORDER BY city, id", array($uid));
while ($r = sqlsrv_fetch_array($resAll, SQLSRV_FETCH_ASSOC)) { $branches[] = $r; }

$activeId = (isset($_SESSION['manager_branch_id']) ? (int)$_SESSION['manager_branch_id'] : 0);
$venue = null;
foreach ($branches as $b) { if ((int)$b['id'] === $activeId) { $venue = $b; break; } }
if (!$venue && !empty($branches)) { $venue = $branches[0]; }
$_SESSION['manager_branch_id'] = (int)$venue['id'];
$vid = (int)$venue['id'];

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
  <title>Branch Details | Play Together Pickleball</title>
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
      <li class="nav-item"><a class="nav-link py-1 px-3 text-success" href="bookings.php">Rentals</a></li>
      <li class="nav-item"><a class="nav-link py-1 px-3 active bg-success" href="venue.php">Branch Details</a></li>
    </ul>

    <form method="POST" action="switch_branch.php" class="d-flex align-items-center gap-2">
      <input type="hidden" name="return_to" value="venue.php">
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

  <div class="form-box wide">
    <h1 class="h3 fw-bold mb-3">Branch Details &mdash; <?php echo htmlspecialchars($venue['city']); ?></h1>

    <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3 p-3 border rounded bg-light mb-3">
      <img src="<?php echo htmlspecialchars($branchImg); ?>" alt="<?php echo htmlspecialchars($venue['name']); ?>" class="branch-thumb" style="max-width:210px;">
      <div>
        <div class="fw-bold mb-1"><?php echo htmlspecialchars($venue['name']); ?></div>
        <div class="small text-muted mb-2"><?php echo htmlspecialchars($venue['address']); ?></div>
        <?php if (!empty($venue['photo']) && file_exists('../' . $venue['photo'])): ?>
          <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deletePhotoModal">Delete Photo</button>
        <?php endif; ?>
      </div>
    </div>

    <form method="POST" action="venue_process.php" enctype="multipart/form-data">
      <input type="hidden" name="action" value="update">
      <table class="table-form mb-3">
        <tr><th>Field</th><th>Input</th></tr>
        <tr>
          <td><label for="photo">Upload Branch Photo</label></td>
          <td><input type="file" id="photo" name="photo" class="form-control" accept=".jpg, .jpeg, .png, .gif"></td>
        </tr>
        <tr>
          <td><label for="name">Branch Name*</label></td>
          <td><input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars($venue['name']); ?>" required></td>
        </tr>
        <tr>
          <td><label for="address">Address*</label></td>
          <td><input type="text" id="address" name="address" class="form-control" value="<?php echo htmlspecialchars($venue['address']); ?>" required></td>
        </tr>
        <tr>
          <td><label for="city">Location (City / Municipality)*</label></td>
          <td><input type="text" id="city" name="city" class="form-control" value="<?php echo htmlspecialchars($venue['city']); ?>" required></td>
        </tr>
        <tr>
          <td><label for="description">Description</label></td>
          <td><textarea id="description" name="description" class="form-control" rows="3"><?php echo htmlspecialchars(isset($venue['description']) ? $venue['description'] : ''); ?></textarea></td>
        </tr>
        <tr>
          <td><label for="open">Opens At</label></td>
          <td>
            <select id="open" name="open" class="form-select">
              <?php for ($h = 0; $h <= 23; $h++): ?>
                <option value="<?php echo $h; ?>" <?php echo $h === (int)$venue['opening_hour'] ? 'selected' : ''; ?>><?php echo date('g:i A', strtotime($h . ':00')); ?></option>
              <?php endfor; ?>
            </select>
          </td>
        </tr>
        <tr>
          <td><label for="close">Closes At</label></td>
          <td>
            <select id="close" name="close" class="form-select">
              <?php for ($h = 1; $h <= 24; $h++): ?>
                <option value="<?php echo $h; ?>" <?php echo $h === (int)$venue['closing_hour'] ? 'selected' : ''; ?>><?php echo $h === 24 ? '12:00 AM (Midnight)' : date('g:i A', strtotime($h . ':00')); ?></option>
              <?php endfor; ?>
            </select>
          </td>
        </tr>
      </table>
      <button type="submit" class="btn btn-green w-100">Save Branch Details</button>
    </form>
  </div>

  <div class="form-box wide" id="add-branch">
    <h2 class="h4 fw-bold mb-3">Add a New Branch</h2>
    <form method="POST" action="venue_process.php">
      <input type="hidden" name="action" value="create">
      <table class="table-form mb-3">
        <tr><th>Field</th><th>Input</th></tr>
        <tr>
          <td><label for="new-name">Branch Name*</label></td>
          <td><input type="text" id="new-name" name="name" class="form-control" placeholder="e.g. Play Together - Tagaytay Branch" required></td>
        </tr>
        <tr>
          <td><label for="new-city">Location*</label></td>
          <td><input type="text" id="new-city" name="city" class="form-control" placeholder="e.g. Tagaytay" required></td>
        </tr>
        <tr>
          <td><label for="new-address">Address*</label></td>
          <td><input type="text" id="new-address" name="address" class="form-control" placeholder="Street / Highway, Cavite" required></td>
        </tr>
        <tr>
          <td><label for="new-open">Opens At</label></td>
          <td>
            <select id="new-open" name="open" class="form-select">
              <?php for ($h = 0; $h <= 23; $h++): ?>
                <option value="<?php echo $h; ?>" <?php echo $h === 6 ? 'selected' : ''; ?>><?php echo date('g:i A', strtotime($h . ':00')); ?></option>
              <?php endfor; ?>
            </select>
          </td>
        </tr>
        <tr>
          <td><label for="new-close">Closes At</label></td>
          <td>
            <select id="new-close" name="close" class="form-select">
              <?php for ($h = 1; $h <= 24; $h++): ?>
                <option value="<?php echo $h; ?>" <?php echo $h === 22 ? 'selected' : ''; ?>><?php echo $h === 24 ? '12:00 AM (Midnight)' : date('g:i A', strtotime($h . ':00')); ?></option>
              <?php endfor; ?>
            </select>
          </td>
        </tr>
      </table>
      <button type="submit" class="btn btn-outline-green w-100">Add New Branch</button>
    </form>
  </div>
</main>

<div class="modal fade" id="deletePhotoModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" action="venue_process.php">
        <input type="hidden" name="action" value="delete_photo">
        <div class="modal-header"><h5 class="modal-title">Delete Branch Photo?</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body">Are you sure you want to delete this branch photo? It will return to the default Play Together photo.</div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep Photo</button><button type="submit" class="btn btn-danger">Yes, Delete Photo</button></div>
      </form>
    </div>
  </div>
</div>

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
