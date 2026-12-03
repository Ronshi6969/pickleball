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
$editId = (isset($_GET['edit']) ? (int)$_GET['edit'] : 0);
$rosterId = (isset($_GET['roster']) ? (int)$_GET['roster'] : 0);

$editing = null;
if ($editId > 0) {
    $editing = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT * FROM open_plays WHERE id = ? AND venue_id = ?", array($editId, $vid)), SQLSRV_FETCH_ASSOC);
}

$roster = null;
if ($rosterId > 0) {
    $own = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT id, title FROM open_plays WHERE id = ? AND venue_id = ?", array($rosterId, $vid)), SQLSRV_FETCH_ASSOC);
    if ($own) {
        $roster = ['title' => $own['title'], 'rows' => []];
        $resRos = sqlsrv_query($conn, "SELECT u.name, r.slots FROM open_play_registrations r JOIN users u ON u.id = r.user_id WHERE r.open_play_id = ? AND r.status = 'joined' ORDER BY r.created_at", array($rosterId));
        while ($r = sqlsrv_fetch_array($resRos, SQLSRV_FETCH_ASSOC)) { $roster['rows'][] = $r; }
    }
}

$plays = [];
$sqlPlays = "SELECT o.*, COALESCE((SELECT SUM(r.slots) FROM open_play_registrations r WHERE r.open_play_id = o.id AND r.status = 'joined'), 0) AS taken
             FROM open_plays o
             WHERE o.venue_id = ? AND o.sport_id = ?
             ORDER BY o.play_date DESC, o.start_time";
$resPlays = sqlsrv_query($conn, $sqlPlays, array($vid, $pid));
while ($r = sqlsrv_fetch_array($resPlays, SQLSRV_FETCH_ASSOC)) { $plays[] = $r; }

$flashOk = (isset($_SESSION['flash_success']) ? $_SESSION['flash_success'] : '');
$flashErr = (isset($_SESSION['flash_error']) ? $_SESSION['flash_error'] : '');
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Open Plays | PickleSmash</title>
  <link rel="icon" type="image/png" href="../assets/img/logo-mark.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">
  <link rel="stylesheet" href="../style.css">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-green">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="../index.html">
      <img src="../assets/img/logo-mark.png" alt="Logo" width="32" height="32" class="rounded bg-white p-1">
      <span>PickleSmash</span>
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
      <li class="nav-item"><a class="nav-link py-1 px-3 active bg-success" href="openplays.php">Open Plays</a></li>
      <li class="nav-item"><a class="nav-link py-1 px-3 text-success" href="courts.php">Courts</a></li>
      <li class="nav-item"><a class="nav-link py-1 px-3 text-success" href="blocks.php">Blocked Hours</a></li>
      <li class="nav-item"><a class="nav-link py-1 px-3 text-success" href="bookings.php">Rentals</a></li>
      <li class="nav-item"><a class="nav-link py-1 px-3 text-success" href="venue.php">Branch Details</a></li>
    </ul>

    <form method="POST" action="switch_branch.php" class="d-flex align-items-center gap-2">
      <input type="hidden" name="return_to" value="openplays.php">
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

  <h1 class="h3 fw-bold mb-3">Open Plays &mdash; <?php echo htmlspecialchars($venue['city']); ?></h1>

  <div class="card p-4 mb-4">
    <h2 class="h5 fw-bold text-success mb-3"><?php echo $editing ? 'Edit Pickleball Open Play' : 'Create a Pickleball Open Play'; ?></h2>
    <form method="POST" action="openplays_process.php">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?php echo $editing ? (int)$editing['id'] : 0; ?>">

      <div class="mb-3">
        <label for="title" class="form-label fw-semibold">Title</label>
        <input type="text" id="title" name="title" class="form-control" maxlength="120" value="<?php echo htmlspecialchars(isset($editing['title']) ? $editing['title'] : ''); ?>" required>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-12 col-md-4">
          <label for="play_date" class="form-label fw-semibold">Date</label>
          <input type="date" id="play_date" name="play_date" class="form-control" min="<?php echo $editing ? '' : $today; ?>" value="<?php echo htmlspecialchars(isset($editing['play_date']) ? $editing['play_date'] : $today); ?>" required>
        </div>
        <div class="col-6 col-md-4">
          <label for="start_time" class="form-label fw-semibold">Starts</label>
          <input type="time" id="start_time" name="start_time" class="form-control" value="<?php echo htmlspecialchars($editing ? substr($editing['start_time'], 0, 5) : '07:00'); ?>" required>
        </div>
        <div class="col-6 col-md-4">
          <label for="end_time" class="form-label fw-semibold">Ends</label>
          <input type="time" id="end_time" name="end_time" class="form-control" value="<?php echo htmlspecialchars($editing ? substr($editing['end_time'], 0, 5) : '10:00'); ?>" required>
        </div>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-12 col-md-3">
          <label for="skill_level" class="form-label fw-semibold">Skill Level</label>
          <?php $sk = (isset($editing['skill_level']) ? $editing['skill_level'] : 'all'); ?>
          <select id="skill_level" name="skill_level" class="form-select">
            <option value="all" <?php echo $sk === 'all' ? 'selected' : ''; ?>>All levels</option>
            <option value="beginner" <?php echo $sk === 'beginner' ? 'selected' : ''; ?>>Beginner</option>
            <option value="intermediate" <?php echo $sk === 'intermediate' ? 'selected' : ''; ?>>Intermediate</option>
            <option value="advanced" <?php echo $sk === 'advanced' ? 'selected' : ''; ?>>Advanced</option>
          </select>
        </div>
        <div class="col-4 col-md-3">
          <label for="courts_used" class="form-label fw-semibold">Courts Used</label>
          <input type="number" id="courts_used" name="courts_used" class="form-control" min="1" value="<?php echo htmlspecialchars(isset($editing['courts_used']) ? $editing['courts_used'] : 1); ?>" required>
        </div>
        <div class="col-4 col-md-3">
          <label for="max_slots" class="form-label fw-semibold">Total Slots</label>
          <input type="number" id="max_slots" name="max_slots" class="form-control" min="1" value="<?php echo htmlspecialchars(isset($editing['max_slots']) ? $editing['max_slots'] : 4); ?>" required>
          <div class="form-text">Max 4 players per court.</div>
        </div>
        <div class="col-4 col-md-3">
          <label for="price" class="form-label fw-semibold">Price per Slot (&#8369;)</label>
          <input type="number" id="price" name="price" class="form-control" min="0" step="0.01" value="<?php echo htmlspecialchars(isset($editing['price']) ? $editing['price'] : ''); ?>" required>
        </div>
      </div>

      <div class="mb-3">
        <label for="description" class="form-label fw-semibold">Description (optional)</label>
        <textarea id="description" name="description" class="form-control" rows="2"><?php echo htmlspecialchars(isset($editing['description']) ? $editing['description'] : ''); ?></textarea>
      </div>

      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-green"><?php echo $editing ? 'Save Changes' : 'Create Open Play'; ?></button>
        <?php if ($editing): ?>
          <a href="openplays.php" class="btn btn-outline-secondary">Cancel</a>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <?php if ($roster !== null): ?>
    <div class="card p-4 mb-4 border-success">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="h5 fw-bold text-success mb-0">Registered Players &mdash; <?php echo htmlspecialchars($roster['title']); ?></h2>
        <a href="openplays.php" class="btn btn-sm btn-outline-secondary">Close</a>
      </div>
      <?php if (empty($roster['rows'])): ?>
        <p class="text-muted mb-0">No players have joined yet.</p>
      <?php else: ?>
        <ul class="mb-0">
          <?php foreach ($roster['rows'] as $rr): ?>
            <li><?php echo htmlspecialchars($rr['name']); ?> &mdash; <?php echo (int)$rr['slots']; ?> slot<?php echo (int)$rr['slots'] > 1 ? 's' : ''; ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if (empty($plays)): ?>
    <div class="alert alert-light border">No pickleball open plays in this branch yet. Create one above.</div>
  <?php else: ?>
    <div class="table-responsive bg-white rounded border">
      <table class="table-form">
        <tr><th>Date and Time</th><th>Title</th><th>Slots</th><th>Price</th><th>Actions</th></tr>
        <?php foreach ($plays as $p): ?>
          <?php $opId = (int)$p['id']; $isPast = ($p['play_date'] < $today); ?>
          <tr>
            <td>
              <?php echo date('D, M j, Y', strtotime($p['play_date'])); ?><br>
              <span class="small text-muted"><?php echo date('g:i A', strtotime($p['start_time'])) . ' to ' . date('g:i A', strtotime($p['end_time'])); ?></span>
            </td>
            <td>
              <strong><?php echo htmlspecialchars($p['title']); ?></strong>
              <?php if ($isPast): ?><span class="badge bg-secondary ms-1">Past</span><?php endif; ?><br>
              <span class="small text-muted">Pickleball &middot; <?php echo htmlspecialchars($p['skill_level']); ?></span>
            </td>
            <td>
              <?php echo (int)$p['taken']; ?> / <?php echo (int)$p['max_slots']; ?><br>
              <span class="small text-muted"><?php echo (int)$p['courts_used']; ?> court<?php echo (int)$p['courts_used'] > 1 ? 's' : ''; ?></span>
            </td>
            <td>&#8369;<?php echo number_format((float)$p['price'], 2); ?></td>
            <td>
              <div class="d-flex gap-2 flex-wrap">
                <a href="openplays.php?roster=<?php echo $opId; ?>" class="btn btn-sm btn-outline-secondary">Players</a>
                <a href="openplays.php?edit=<?php echo $opId; ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#delPlay<?php echo $opId; ?>">Delete</button>
              </div>

              <div class="modal fade" id="delPlay<?php echo $opId; ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                  <div class="modal-content">
                    <form method="POST" action="openplays_process.php">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?php echo $opId; ?>">
                      <div class="modal-header"><h5 class="modal-title">Delete Open Play?</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                      <div class="modal-body">Delete <strong><?php echo htmlspecialchars($p['title']); ?></strong> and all its player registrations?</div>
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
    <div><strong class="text-success">PickleSmash Pickleball Club</strong><div class="small text-muted">Open Daily &middot; 6:00 AM - 11:00 PM</div></div>
    <div class="small text-muted">Cavite Branches: Silang &middot; Dasmarinas &middot; Imus &middot; Bacoor &middot; Trece</div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous"></script>
</body>
</html>
