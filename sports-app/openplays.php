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
$isPlayer = $loggedIn && $userRole === 'player';
$uid = (isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0);

$resSport = sqlsrv_query($conn, "SELECT TOP 1 id FROM sports WHERE name = 'Pickleball'");
$rowSport = sqlsrv_fetch_array($resSport, SQLSRV_FETCH_ASSOC);
$pid = $rowSport ? (int)$rowSport['id'] : 1;

$today = date('Y-m-d');
$nowTime = date('H:i:s');
$nowFull = date('Y-m-d H:i:s');
$filterDate = (isset($_GET['date']) ? trim($_GET['date']) : '');
$filterVenue = (isset($_GET['venue']) ? (int)$_GET['venue'] : 0);

$resBranches = sqlsrv_query($conn, "SELECT id, name, city FROM venues ORDER BY city");
$branches = [];
while ($r = sqlsrv_fetch_array($resBranches, SQLSRV_FETCH_ASSOC)) {
    $branches[] = $r;
}

$sql = "SELECT o.*, v.name AS venue_name, v.city,
               o.max_slots - COALESCE((SELECT SUM(r.slots) FROM open_play_registrations r WHERE r.open_play_id = o.id AND r.status = 'joined'), 0) AS slots_left
        FROM open_plays o
        JOIN venues v ON v.id = o.venue_id
        WHERE (o.play_date > ? OR (o.play_date = ? AND o.end_time > ?))
          AND o.sport_id = ?";
$params = array($today, $today, $nowTime, $pid);
if ($filterDate !== '') {
    $sql .= " AND o.play_date = ?";
    $params[] = $filterDate;
}
if ($filterVenue > 0) {
    $sql .= " AND o.venue_id = ?";
    $params[] = $filterVenue;
}
$sql .= " ORDER BY o.play_date, o.start_time";
$resPlays = sqlsrv_query($conn, $sql, $params);

$groups = [];
while ($p = sqlsrv_fetch_array($resPlays, SQLSRV_FETCH_ASSOC)) {
    $groups[$p['play_date']][] = $p;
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
  <title>Open Play | Play Together Pickleball</title>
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
        <li class="nav-item"><a class="nav-link active fw-bold" href="openplays.php">Open Play</a></li>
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
  <?php if ($flashOk !== ''): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($flashOk); ?></div>
  <?php endif; ?>
  <?php if ($flashErr !== ''): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($flashErr); ?></div>
  <?php endif; ?>

  <h1 class="fw-bold mb-1">Pickleball Open Play</h1>
  <p class="text-muted mb-4">Drop in for rotating games, check who is playing, and reserve one or more slots.</p>

  <div class="card mb-4">
    <div class="card-body">
      <form method="GET" action="openplays.php" class="row g-3 align-items-end">
        <div class="col-12 col-md-4">
          <label for="date" class="form-label fw-semibold">Date</label>
          <input type="date" id="date" name="date" class="form-control" min="<?php echo $today; ?>" value="<?php echo htmlspecialchars($filterDate); ?>">
        </div>
        <div class="col-12 col-md-5">
          <label for="venue" class="form-label fw-semibold">Branch</label>
          <select id="venue" name="venue" class="form-select">
            <option value="0">All branches</option>
            <?php foreach ($branches as $b): ?>
              <option value="<?php echo (int)$b['id']; ?>" <?php echo $filterVenue === (int)$b['id'] ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($b['city'] . ' - ' . $b['name']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-auto">
          <button type="submit" class="btn btn-green">Filter</button>
        </div>
        <?php if ($filterDate !== '' || $filterVenue > 0): ?>
          <div class="col-auto">
            <a href="openplays.php" class="btn btn-outline-secondary">Clear</a>
          </div>
        <?php endif; ?>
      </form>
    </div>
  </div>

  <?php if (empty($groups)): ?>
    <div class="alert alert-light border text-center p-4">
      <h5 class="fw-bold">No pickleball open plays found</h5>
      <p class="text-muted mb-0">Try another date or clear the filters.</p>
    </div>
  <?php else: ?>
    <?php foreach ($groups as $playDate => $list): ?>
      <h4 class="fw-bold text-success mt-4 mb-3"><?php echo date('D, M j, Y', strtotime($playDate)); ?></h4>

      <?php foreach ($list as $p): ?>
        <?php
        $playId = (int)$p['id'];
        $max = (int)$p['max_slots'];
        $left = max(0, (int)$p['slots_left']);
        $pct = $max > 0 ? (int)round(($max - $left) / $max * 100) : 0;
        $started = ($p['play_date'] . ' ' . substr($p['start_time'], 0, 8)) <= $nowFull;

        $roster = [];
        $resRos = sqlsrv_query($conn, "SELECT r.user_id, r.slots, u.name FROM open_play_registrations r JOIN users u ON u.id = r.user_id WHERE r.open_play_id = ? AND r.status = 'joined' ORDER BY r.created_at", array($playId));
        while ($rr = sqlsrv_fetch_array($resRos, SQLSRV_FETCH_ASSOC)) {
            $roster[] = $rr;
        }

        $mySlots = 0;
        if ($isPlayer) {
            foreach ($roster as $rr) {
                if ((int)$rr['user_id'] === $uid) {
                    $mySlots = (int)$rr['slots'];
                }
            }
        }
        ?>

        <div class="card mb-3" id="play-<?php echo $playId; ?>">
          <div class="card-body">
            <div class="row g-3 align-items-start">
              <div class="col-12 col-md-8">
                <div class="mb-2">
                  <span class="badge bg-success">Pickleball</span>
                  <span class="badge bg-secondary"><?php echo htmlspecialchars(ucfirst($p['skill_level'])); ?></span>
                  <span class="badge bg-light text-dark border"><?php echo (int)$p['courts_used']; ?> court<?php echo (int)$p['courts_used'] > 1 ? 's' : ''; ?></span>
                </div>
                <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($p['title']); ?></h5>
                <p class="mb-1"><strong><?php echo htmlspecialchars($p['venue_name']); ?></strong> (<?php echo htmlspecialchars($p['city']); ?>)</p>
                <p class="small text-muted mb-2"><?php echo date('g:i A', strtotime($p['start_time'])) . ' to ' . date('g:i A', strtotime($p['end_time'])); ?></p>
                <?php if (!empty($p['description'])): ?>
                  <p class="small text-secondary mb-2"><?php echo htmlspecialchars($p['description']); ?></p>
                <?php endif; ?>

                <div class="accordion accordion-flush border rounded" id="acc-<?php echo $playId; ?>">
                  <div class="accordion-item">
                    <h2 class="accordion-header" id="head-<?php echo $playId; ?>">
                      <button class="accordion-button collapsed py-2 small fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#col-<?php echo $playId; ?>" aria-expanded="false" aria-controls="col-<?php echo $playId; ?>">
                        Who's playing (<?php echo count($roster); ?>)
                      </button>
                    </h2>
                    <div id="col-<?php echo $playId; ?>" class="accordion-collapse collapse" aria-labelledby="head-<?php echo $playId; ?>" data-bs-parent="#acc-<?php echo $playId; ?>">
                      <div class="accordion-body py-2 small">
                        <?php if (empty($roster)): ?>
                          <span class="text-muted">No one has joined yet. Be the first!</span>
                        <?php else: ?>
                          <ul class="mb-0 ps-3">
                            <?php foreach ($roster as $rr): ?>
                              <li><?php echo htmlspecialchars($rr['name']); ?><?php echo (int)$rr['slots'] > 1 ? ' (' . (int)$rr['slots'] . ' slots)' : ''; ?></li>
                            <?php endforeach; ?>
                          </ul>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="col-12 col-md-4">
                <p class="h5 fw-bold text-success mb-2">&#8369;<?php echo number_format((float)$p['price'], 2); ?> <span class="small fw-normal text-muted">per slot</span></p>
                <div class="progress mb-2" style="height: 10px;">
                  <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $pct; ?>%;" aria-valuenow="<?php echo $pct; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
                <p class="small mb-3"><strong><?php echo $left; ?></strong> of <?php echo $max; ?> slots left</p>

                <?php if ($started): ?>
                  <p class="small text-muted mb-0">This session has started.</p>
                <?php elseif ($loggedIn && !$isPlayer): ?>
                  <p class="small text-muted mb-0">Log in as a player to join.</p>
                <?php elseif (!$loggedIn): ?>
                  <a href="login.html" class="btn btn-green btn-sm w-100">Log in to Join</a>
                <?php elseif ($mySlots > 0): ?>
                  <p class="mb-2"><span class="badge bg-success">You're in with <?php echo $mySlots; ?> slot<?php echo $mySlots > 1 ? 's' : ''; ?></span></p>
                  <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#leaveModal<?php echo $playId; ?>">Leave Game</button>

                  <div class="modal fade" id="leaveModal<?php echo $playId; ?>" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                      <div class="modal-content">
                        <form method="POST" action="openplay_process.php">
                          <input type="hidden" name="action" value="leave">
                          <input type="hidden" name="open_play_id" value="<?php echo $playId; ?>">
                          <div class="modal-header"><h5 class="modal-title">Leave Open Play?</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                          <div class="modal-body">Are you sure you want to leave <strong><?php echo htmlspecialchars($p['title']); ?></strong>?</div>
                          <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Stay in Game</button><button type="submit" class="btn btn-danger">Yes, Leave Game</button></div>
                        </form>
                      </div>
                    </div>
                  </div>
                <?php elseif ($left < 1): ?>
                  <span class="badge bg-danger">Full</span>
                <?php else: ?>
                  <form method="POST" action="openplay_process.php">
                    <input type="hidden" name="action" value="join">
                    <input type="hidden" name="open_play_id" value="<?php echo $playId; ?>">
                    <div class="mb-2">
                      <label for="slots-<?php echo $playId; ?>" class="form-label small fw-semibold mb-1">Slots</label>
                      <select id="slots-<?php echo $playId; ?>" name="slots" class="form-select form-select-sm">
                        <?php for ($i = 1; $i <= min($left, 10); $i++): ?>
                          <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                        <?php endfor; ?>
                      </select>
                    </div>
                    <button type="button" class="btn btn-green btn-sm w-100" data-bs-toggle="modal" data-bs-target="#joinModal<?php echo $playId; ?>">Join Game</button>

                    <div class="modal fade" id="joinModal<?php echo $playId; ?>" tabindex="-1" aria-hidden="true">
                      <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                          <div class="modal-header"><h5 class="modal-title">Confirm Join</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                          <div class="modal-body">Are you sure you want to join <strong><?php echo htmlspecialchars($p['title']); ?></strong>?</div>
                          <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-green">Yes, Join Game</button></div>
                        </div>
                      </div>
                    </div>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endforeach; ?>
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
