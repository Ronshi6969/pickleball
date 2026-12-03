<?php
require_once 'connect.php';

// Handle join / leave form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'player') {
        $_SESSION['flash_error'] = 'Please log in as a player to join an open play.';
        header("Location: login.php?next=openplays.php");
        exit;
    }

    $uid = (int)$_SESSION['user_id'];
    $action = $_POST['action'] ?? '';
    $playId = (int)($_POST['open_play_id'] ?? 0);

    $resPlay = sqlsrv_query($conn, "SELECT * FROM open_plays WHERE id = ?", array($playId));
    $play = sqlsrv_fetch_array($resPlay, SQLSRV_FETCH_ASSOC);

    if (!$play) {
        $_SESSION['flash_error'] = 'That open play session no longer exists.';
        header("Location: openplays.php");
        exit;
    }

    $startDt = $play['play_date'] . ' ' . substr($play['start_time'], 0, 8);
    if ($startDt <= date('Y-m-d H:i:s')) {
        $_SESSION['flash_error'] = 'This open play session has already started.';
        header("Location: openplays.php");
        exit;
    }

    $resEx = sqlsrv_query($conn, "SELECT id, status FROM open_play_registrations WHERE open_play_id = ? AND user_id = ?", array($playId, $uid));
    $existing = sqlsrv_fetch_array($resEx, SQLSRV_FETCH_ASSOC);

    if ($action === 'join') {
        $slots = (int)($_POST['slots'] ?? 0);
        if ($slots < 1 || $slots > 10) {
            $_SESSION['flash_error'] = 'Choose between 1 and 10 slots.';
        } elseif ($existing && $existing['status'] === 'joined') {
            $_SESSION['flash_error'] = 'You have already joined this game.';
        } else {
            $resTaken = sqlsrv_query($conn, "SELECT COALESCE(SUM(slots), 0) AS taken FROM open_play_registrations WHERE open_play_id = ? AND status = 'joined'", array($playId));
            $rowTaken = sqlsrv_fetch_array($resTaken, SQLSRV_FETCH_ASSOC);
            $left = (int)$play['max_slots'] - (int)$rowTaken['taken'];

            if ($slots > $left) {
                $_SESSION['flash_error'] = ($left < 1) ? 'Sorry, this game is already full.' : "Only $left slot(s) left.";
            } else {
                $amount = (float)$play['price'] * $slots;
                if ($existing) {
                    sqlsrv_query($conn, "UPDATE open_play_registrations SET slots = ?, amount = ?, status = 'joined', created_at = ? WHERE id = ?", array($slots, $amount, date('Y-m-d H:i:s'), $existing['id']));
                } else {
                    sqlsrv_query($conn, "INSERT INTO open_play_registrations (open_play_id, user_id, slots, amount) VALUES (?, ?, ?, ?)", array($playId, $uid, $slots, $amount));
                }
                $_SESSION['flash_success'] = "You joined {$play['title']} ($slots slot" . ($slots > 1 ? 's' : '') . "). Pay at the branch.";
            }
        }
    } elseif ($action === 'leave') {
        if ($existing && $existing['status'] === 'joined') {
            sqlsrv_query($conn, "UPDATE open_play_registrations SET status = 'cancelled' WHERE id = ?", array($existing['id']));
            $_SESSION['flash_success'] = "You left {$play['title']}. Your slots are open again.";
        }
    }

    header("Location: openplays.php#play-" . $playId);
    exit;
}

$pid = pickleball_id($conn);
$today = date('Y-m-d');
$nowTime = date('H:i:s');
$filterDate = trim($_GET['date'] ?? '');
$filterVenue = (int)($_GET['venue'] ?? 0);

// All branches for filter dropdown
$resBranches = sqlsrv_query($conn, "SELECT id, name, city FROM venues ORDER BY city");
$branches = [];
while ($r = sqlsrv_fetch_array($resBranches, SQLSRV_FETCH_ASSOC)) {
    $branches[] = $r;
}

// Fetch upcoming open plays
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

$loggedIn = isset($_SESSION['user_id']);
$isPlayer = $loggedIn && ($_SESSION['role'] ?? '') === 'player';
$uid = (int)($_SESSION['user_id'] ?? 0);
$nowFull = date('Y-m-d H:i:s');

$pageTitle = 'Open Play';
$activeNav = 'open';
include 'header.php';
?>

<div class="container py-5">
  <h1 class="fw-bold mb-1">Pickleball Open Play</h1>
  <p class="text-muted mb-4">Drop in for rotating games, check who is playing, and reserve one or more slots.</p>

  <!-- Filters -->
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
      <h4 class="fw-bold text-success mt-4 mb-3"><?php echo date_label($playDate); ?></h4>

      <?php foreach ($list as $p): ?>
        <?php
        $playId = (int)$p['id'];
        $max = (int)$p['max_slots'];
        $left = max(0, (int)$p['slots_left']);
        $pct = $max > 0 ? (int)round(($max - $left) / $max * 100) : 0;
        $started = ($p['play_date'] . ' ' . substr($p['start_time'], 0, 8)) <= $nowFull;

        // Roster list
        $roster = [];
        $resRos = sqlsrv_query($conn, "SELECT r.user_id, r.slots, u.name FROM open_play_registrations r JOIN users u ON u.id = r.user_id WHERE r.open_play_id = ? AND r.status = 'joined' ORDER BY r.created_at", array($playId));
        while ($rr = sqlsrv_fetch_array($resRos, SQLSRV_FETCH_ASSOC)) {
            $roster[] = $rr;
        }

        // My joined slots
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
                <p class="small text-muted mb-2"><?php echo time_label($p['start_time']) . ' to ' . time_label($p['end_time']); ?></p>
                <?php if (!empty($p['description'])): ?>
                  <p class="small text-secondary mb-2"><?php echo htmlspecialchars($p['description']); ?></p>
                <?php endif; ?>

                <!-- Roster Accordion (Bootstrap Collapse) -->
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
                <p class="h5 fw-bold text-success mb-2"><?php echo money($p['price']); ?> <span class="small fw-normal text-muted">per slot</span></p>
                <div class="progress mb-2" style="height: 10px;">
                  <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $pct; ?>%;" aria-valuenow="<?php echo $pct; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
                <p class="small mb-3"><strong><?php echo $left; ?></strong> of <?php echo $max; ?> slots left</p>

                <?php if ($started): ?>
                  <p class="small text-muted mb-0">This session has started.</p>
                <?php elseif ($loggedIn && !$isPlayer): ?>
                  <p class="small text-muted mb-0">Log in as a player to join.</p>
                <?php elseif (!$loggedIn): ?>
                  <a href="login.php?next=<?php echo urlencode('openplays.php#play-' . $playId); ?>" class="btn btn-green btn-sm w-100">Log in to Join</a>
                <?php elseif ($mySlots > 0): ?>
                  <p class="mb-2"><span class="badge bg-success">You're in with <?php echo $mySlots; ?> slot<?php echo $mySlots > 1 ? 's' : ''; ?></span></p>
                  <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#leaveModal<?php echo $playId; ?>">Leave Game</button>

                  <!-- Leave Confirmation Modal -->
                  <div class="modal fade" id="leaveModal<?php echo $playId; ?>" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                      <div class="modal-content">
                        <form method="POST" action="openplays.php">
                          <input type="hidden" name="action" value="leave">
                          <input type="hidden" name="open_play_id" value="<?php echo $playId; ?>">
                          <div class="modal-header">
                            <h5 class="modal-title">Leave Open Play?</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                          </div>
                          <div class="modal-body">
                            Are you sure you want to leave <strong><?php echo htmlspecialchars($p['title']); ?></strong>?
                          </div>
                          <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Stay in Game</button>
                            <button type="submit" class="btn btn-danger">Yes, Leave Game</button>
                          </div>
                        </form>
                      </div>
                    </div>
                  </div>
                <?php elseif ($left < 1): ?>
                  <span class="badge bg-danger">Full</span>
                <?php else: ?>
                  <form method="POST" action="openplays.php">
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

                    <!-- Join Confirmation Modal -->
                    <div class="modal fade" id="joinModal<?php echo $playId; ?>" tabindex="-1" aria-hidden="true">
                      <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                          <div class="modal-header">
                            <h5 class="modal-title">Confirm Join</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                          </div>
                          <div class="modal-body">
                            Are you sure you want to join <strong><?php echo htmlspecialchars($p['title']); ?></strong>?
                          </div>
                          <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-green">Yes, Join Game</button>
                          </div>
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
</div>

<?php include 'footer.php'; ?>
