<?php
require_once __DIR__ . '/auth.php';

$today = date('Y-m-d');
$show = (($_GET['show'] ?? $_POST['show'] ?? 'upcoming') === 'all') ? 'all' : 'upcoming';
$errors = [];

$activeCourts = [];
$resAc = sqlsrv_query($conn, "SELECT id, name, hourly_rate FROM courts WHERE venue_id = ? AND sport_id = ? AND is_active = 1 ORDER BY name", array($vid, $pid));
while ($r = sqlsrv_fetch_array($resAc, SQLSRV_FETCH_ASSOC)) {
    $activeCourts[] = $r;
}

$players = [];
$resPl = sqlsrv_query($conn, "SELECT id, name, email FROM users WHERE role = 'player' ORDER BY name");
while ($r = sqlsrv_fetch_array($resPl, SQLSRV_FETCH_ASSOC)) {
    $players[] = $r;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $courtId = (int)($_POST['court_id'] ?? 0);
        $playerId = (int)($_POST['user_id'] ?? 0);
        $date = trim($_POST['booking_date'] ?? '');
        $start = (int)($_POST['start_hour'] ?? -1);
        $end = (int)($_POST['end_hour'] ?? -1);

        $court = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT id, name, hourly_rate FROM courts WHERE id = ? AND venue_id = ? AND sport_id = ? AND is_active = 1", array($courtId, $vid, $pid)), SQLSRV_FETCH_ASSOC);
        $player = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT id, name FROM users WHERE id = ? AND role = 'player'", array($playerId)), SQLSRV_FETCH_ASSOC);

        if (!$court) { $errors[] = 'Select a valid active court in this branch.'; }
        if (!$player) { $errors[] = 'Select a valid player.'; }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < $today) { $errors[] = 'Choose a valid date (today or later).'; }
        if ($start >= $end || $start < (int)$venue['opening_hour'] || $end > (int)$venue['closing_hour']) {
            $errors[] = 'Choose hours within branch opening times.';
        }

        if (empty($errors)) {
            $booked = [];
            $resB = sqlsrv_query($conn, "SELECT slot_hour FROM booking_slots WHERE court_id = ? AND slot_date = ?", array($courtId, $date));
            while ($rb = sqlsrv_fetch_array($resB, SQLSRV_FETCH_ASSOC)) { $booked[] = (int)$rb['slot_hour']; }

            $blocks = [];
            $resBl = sqlsrv_query($conn, "SELECT start_hour, end_hour FROM court_blocks WHERE court_id = ? AND block_date = ?", array($courtId, $date));
            while ($rbl = sqlsrv_fetch_array($resBl, SQLSRV_FETCH_ASSOC)) { $blocks[] = $rbl; }

            $nowHour = (int)date('G');
            for ($h = $start; $h < $end; $h++) {
                if (($date === $today && $h <= $nowHour) || in_array($h, $booked, true)) {
                    $errors[] = hour_label($h) . ' is not available on that date.';
                    break;
                }
                foreach ($blocks as $bl) {
                    if ($h >= (int)$bl['start_hour'] && $h < (int)$bl['end_hour']) {
                        $errors[] = hour_label($h) . ' is blocked on that date.';
                        break 2;
                    }
                }
            }
        }

        if (empty($errors)) {
            $total = (float)$court['hourly_rate'] * ($end - $start);
            $ref = 'BK-' . strtoupper(substr(md5(uniqid((string)$playerId, true)), 0, 8));
            $ok = sqlsrv_query($conn, "INSERT INTO bookings (reference, user_id, court_id, booking_date, start_hour, end_hour, total_price) VALUES (?, ?, ?, ?, ?, ?, ?)", array($ref, $playerId, $courtId, $date, $start, $end, $total));
            if ($ok) {
                $rowId = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT MAX(id) AS last_id FROM bookings"), SQLSRV_FETCH_ASSOC);
                $bookingId = (int)$rowId['last_id'];
                for ($h = $start; $h < $end; $h++) {
                    sqlsrv_query($conn, "INSERT INTO booking_slots (booking_id, court_id, slot_date, slot_hour) VALUES (?, ?, ?, ?)", array($bookingId, $courtId, $date, $h));
                }
                $_SESSION['flash_success'] = "Court rental $ref created for {$player['name']}.";
                header("Location: bookings.php?show=" . $show);
                exit;
            }
            $errors[] = 'Could not create court rental.';
        }
    } elseif ($action === 'cancel') {
        $bid = (int)($_POST['id'] ?? 0);
        $row = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT b.id, b.reference, c.name AS court_name FROM bookings b JOIN courts c ON c.id = b.court_id WHERE b.id = ? AND c.venue_id = ? AND b.status = 'confirmed'", array($bid, $vid)), SQLSRV_FETCH_ASSOC);
        if ($row) {
            sqlsrv_query($conn, "DELETE FROM booking_slots WHERE booking_id = ?", array($bid));
            sqlsrv_query($conn, "UPDATE bookings SET status = 'cancelled' WHERE id = ?", array($bid));
            $_SESSION['flash_success'] = "Booking for {$row['court_name']} (Ref {$row['reference']}) was cancelled. The hours are open again.";
        } else {
            $_SESSION['flash_error'] = 'Booking not found.';
        }
        header("Location: bookings.php?show=" . $show);
        exit;
    }
}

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
while ($r = sqlsrv_fetch_array($resR, SQLSRV_FETCH_ASSOC)) {
    $rows[] = $r;
}
$nowFull = date('Y-m-d H:i:s');

$basePath = '../';
$pageTitle = 'Court Rentals';
$activeNav = 'manager';
$mnav = 'bookings';
include __DIR__ . '/../header.php';
include __DIR__ . '/nav.php';
?>

<div class="container py-4">
  <h1 class="h3 fw-bold mb-3">Court Rentals &mdash; <?php echo htmlspecialchars($venue['city']); ?></h1>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-danger"><?php foreach ($errors as $er) { echo '<div>' . htmlspecialchars($er) . '</div>'; } ?></div>
  <?php endif; ?>

  <?php if (empty($activeCourts)): ?>
    <div class="alert alert-light border mb-4"><a href="courts.php">Add an active pickleball court first</a> before creating rentals.</div>
  <?php else: ?>
    <div class="card p-4 mb-4">
      <h2 class="h5 fw-bold text-success mb-3">Create a Court Rental</h2>
      <form method="POST" action="bookings.php">
        <input type="hidden" name="action" value="create">
        <input type="hidden" name="show" value="<?php echo $show; ?>">
        <div class="row g-3 mb-3">
          <div class="col-12 col-md-4">
            <label for="court_id" class="form-label fw-semibold">Court</label>
            <select id="court_id" name="court_id" class="form-select">
              <?php foreach ($activeCourts as $c): ?>
                <option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars($c['name']) . ' (' . money($c['hourly_rate']) . '/hr)'; ?></option>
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
                <option value="<?php echo $h; ?>"><?php echo hour_label($h); ?></option>
              <?php endfor; ?>
            </select>
          </div>
          <div class="col-6">
            <label for="end_hour" class="form-label fw-semibold">Until</label>
            <select id="end_hour" name="end_hour" class="form-select">
              <?php for ($h = (int)$venue['opening_hour'] + 1; $h <= (int)$venue['closing_hour']; $h++): ?>
                <option value="<?php echo $h; ?>"><?php echo $h === 24 ? '12:00 AM (Midnight)' : hour_label($h); ?></option>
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
        <tr>
          <th>Ref</th>
          <th>Date</th>
          <th>Time</th>
          <th>Court</th>
          <th>Player</th>
          <th>Total</th>
          <th>Status</th>
          <th></th>
        </tr>
        <?php foreach ($rows as $b): ?>
          <?php
          $bid = (int)$b['id'];
          $startsAt = $b['booking_date'] . sprintf(' %02d:00:00', (int)$b['start_hour']);
          $future = ($b['status'] === 'confirmed' && $startsAt > $nowFull);
          $timeText = hour_label($b['start_hour']) . ' to ' . (((int)$b['end_hour'] === 24) ? '12:00 AM' : hour_label($b['end_hour']));
          ?>
          <tr>
            <td><strong><?php echo htmlspecialchars($b['reference']); ?></strong></td>
            <td><?php echo date_label($b['booking_date']); ?></td>
            <td><?php echo htmlspecialchars($timeText); ?></td>
            <td><?php echo htmlspecialchars($b['court_name']); ?></td>
            <td><?php echo htmlspecialchars($b['player']); ?><br><span class="small text-muted"><?php echo htmlspecialchars($b['email']); ?></span></td>
            <td><?php echo money($b['total_price']); ?></td>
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
                      <form method="POST" action="bookings.php">
                        <input type="hidden" name="action" value="cancel">
                        <input type="hidden" name="show" value="<?php echo $show; ?>">
                        <input type="hidden" name="id" value="<?php echo $bid; ?>">
                        <div class="modal-header">
                          <h5 class="modal-title">Cancel Booking?</h5>
                          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                          Are you sure you want to cancel <strong><?php echo htmlspecialchars($b['player']); ?></strong>'s booking for <strong><?php echo htmlspecialchars($b['court_name']); ?></strong>?
                        </div>
                        <div class="modal-footer">
                          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep Booking</button>
                          <button type="submit" class="btn btn-danger">Yes, Cancel Booking</button>
                        </div>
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
</div>

<?php include __DIR__ . '/../footer.php'; ?>
