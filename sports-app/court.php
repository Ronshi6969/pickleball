<?php
require_once 'connect.php';

$id = (int)($_GET['id'] ?? $_POST['court_id'] ?? 0);
$pid = pickleball_id($conn);

$sqlCourt = "SELECT c.id, c.name, c.hourly_rate, v.name AS venue_name, v.address, v.city, v.photo, v.description, v.opening_hour, v.closing_hour
             FROM courts c
             JOIN venues v ON v.id = c.venue_id
             WHERE c.id = ? AND c.is_active = 1 AND c.sport_id = ?";
$resCourt = sqlsrv_query($conn, $sqlCourt, array($id, $pid));
$court = sqlsrv_fetch_array($resCourt, SQLSRV_FETCH_ASSOC);

if (!$court) {
    $_SESSION['flash_error'] = 'Court not found.';
    header("Location: venues.php");
    exit;
}

$today = date('Y-m-d');
$date = $_GET['date'] ?? $_POST['date'] ?? $today;
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < $today) {
    $date = $today;
}

$openHour  = (int)$court['opening_hour'];
$closeHour = (int)$court['closing_hour'];
$nowHour   = (int)date('G');

// Build hourly status for selected date
function get_slots($conn, $courtId, $date, $openHour, $closeHour, $today, $nowHour) {
    $booked = [];
    $resB = sqlsrv_query($conn, "SELECT slot_hour FROM booking_slots WHERE court_id = ? AND slot_date = ?", array($courtId, $date));
    while ($r = sqlsrv_fetch_array($resB, SQLSRV_FETCH_ASSOC)) {
        $booked[] = (int)$r['slot_hour'];
    }

    $blocks = [];
    $resBl = sqlsrv_query($conn, "SELECT start_hour, end_hour FROM court_blocks WHERE court_id = ? AND block_date = ?", array($courtId, $date));
    while ($r = sqlsrv_fetch_array($resBl, SQLSRV_FETCH_ASSOC)) {
        $blocks[] = $r;
    }

    $list = [];
    for ($h = $openHour; $h < $closeHour; $h++) {
        $status = 'Open';
        if ($date < $today || ($date === $today && $h <= $nowHour)) {
            $status = 'Past';
        } elseif (in_array($h, $booked, true)) {
            $status = 'Booked';
        } else {
            foreach ($blocks as $bl) {
                if ($h >= (int)$bl['start_hour'] && $h < (int)$bl['end_hour']) {
                    $status = 'Blocked';
                    break;
                }
            }
        }
        $list[$h] = $status;
    }
    return $list;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'player') {
        $_SESSION['flash_error'] = 'Please log in as a player to book a court.';
        header("Location: login.php?next=" . urlencode("court.php?id=$id&date=$date"));
        exit;
    }

    $start = (int)($_POST['start_hour'] ?? -1);
    $end   = (int)($_POST['end_hour'] ?? -1);
    $slotsNow = get_slots($conn, $id, $date, $openHour, $closeHour, $today, $nowHour);

    if ($start >= $end || $start < $openHour || $end > $closeHour) {
        $error = 'End time must be later than start time and within opening hours.';
    } else {
        for ($h = $start; $h < $end; $h++) {
            if (($slotsNow[$h] ?? '') !== 'Open') {
                $error = hour_label($h) . ' is not available on ' . date_label($date) . '. Please pick open hours.';
                break;
            }
        }
    }

    if ($error === '') {
        $total = (float)$court['hourly_rate'] * ($end - $start);
        $ref = 'BK-' . strtoupper(substr(md5(uniqid((string)$_SESSION['user_id'], true)), 0, 8));
        $uid = (int)$_SESSION['user_id'];

        $sqlIns = "INSERT INTO bookings (reference, user_id, court_id, booking_date, start_hour, end_hour, total_price)
                   VALUES (?, ?, ?, ?, ?, ?, ?)";
        $resIns = sqlsrv_query($conn, $sqlIns, array($ref, $uid, $id, $date, $start, $end, $total));

        if ($resIns) {
            $resId = sqlsrv_query($conn, "SELECT MAX(id) AS last_id FROM bookings");
            $rowId = sqlsrv_fetch_array($resId, SQLSRV_FETCH_ASSOC);
            $bookingId = (int)$rowId['last_id'];

            $okSlots = true;
            for ($h = $start; $h < $end; $h++) {
                $rSlot = sqlsrv_query($conn, "INSERT INTO booking_slots (booking_id, court_id, slot_date, slot_hour) VALUES (?, ?, ?, ?)", array($bookingId, $id, $date, $h));
                if (!$rSlot) {
                    $okSlots = false;
                    break;
                }
            }

            if ($okSlots) {
                header("Location: booking_confirmation.php?ref=" . urlencode($ref));
                exit;
            } else {
                sqlsrv_query($conn, "DELETE FROM booking_slots WHERE booking_id = ?", array($bookingId));
                sqlsrv_query($conn, "DELETE FROM bookings WHERE id = ?", array($bookingId));
                $error = 'Someone just booked one of those hours. Please pick another time.';
            }
        } else {
            $error = 'Something went wrong while booking. Please try again.';
        }
    }
}

$slots = get_slots($conn, $id, $date, $openHour, $closeHour, $today, $nowHour);
$imgSrc = (!empty($court['photo']) && file_exists($court['photo'])) ? $court['photo'] : 'assets/img/branch-default.jpg';

$pageTitle = $court['name'];
$activeNav = 'courts';
include 'header.php';
?>

<div class="container py-5">
  <div class="row g-4">
    <!-- Court Info -->
    <div class="col-12 col-lg-5">
      <div class="card">
        <img src="<?php echo htmlspecialchars($imgSrc); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($court['venue_name']); ?>">
        <div class="card-body">
          <span class="badge bg-success mb-2"><?php echo htmlspecialchars($court['city']); ?></span>
          <span class="badge bg-secondary mb-2">Pickleball</span>
          <h1 class="h3 fw-bold mt-1"><?php echo htmlspecialchars($court['name']); ?></h1>
          <p class="mb-1"><strong><?php echo htmlspecialchars($court['venue_name']); ?></strong></p>
          <p class="small text-muted mb-2"><?php echo htmlspecialchars($court['address']); ?></p>
          <p class="h5 fw-bold text-success mb-2"><?php echo money($court['hourly_rate']); ?> <span class="small fw-normal text-muted">per hour</span></p>
          <?php if (!empty($court['description'])): ?>
            <p class="small text-secondary"><?php echo htmlspecialchars($court['description']); ?></p>
          <?php endif; ?>
          <p class="small text-muted mb-0">
            Branch Hours: <?php echo hour_label($openHour); ?> to <?php echo ($closeHour === 24) ? '12:00 AM' : hour_label($closeHour); ?>
          </p>
        </div>
      </div>
    </div>

    <!-- Date Picker, Hourly Availability Table, and Booking Form -->
    <div class="col-12 col-lg-7">
      <div class="card p-4">
        <h2 class="h4 fw-bold text-success mb-3">Pick a Date and Time</h2>

        <?php if ($error !== ''): ?>
          <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Date Picker Form -->
        <form method="GET" action="court.php" class="row g-2 align-items-end mb-4">
          <input type="hidden" name="id" value="<?php echo (int)$court['id']; ?>">
          <div class="col-12 col-sm-7">
            <label for="book-date" class="form-label fw-semibold">Select Date</label>
            <input type="date" id="book-date" name="date" class="form-control" min="<?php echo $today; ?>" value="<?php echo htmlspecialchars($date); ?>" onchange="this.form.submit()">
          </div>
          <div class="col-auto">
            <button type="submit" class="btn btn-outline-green">Check Availability</button>
          </div>
        </form>

        <!-- Hourly Schedule Table -->
        <h6 class="fw-bold mb-2">Hourly Schedule for <?php echo date_label($date); ?></h6>
        <div class="table-responsive mb-4">
          <table class="table-form">
            <tr>
              <th>Time Slot</th>
              <th>Rate</th>
              <th>Status</th>
            </tr>
            <?php foreach ($slots as $h => $status): ?>
              <tr>
                <td><?php echo hour_label($h) . ' - ' . (($h + 1 === 24) ? '12:00 AM' : hour_label($h + 1)); ?></td>
                <td><?php echo money($court['hourly_rate']); ?></td>
                <td>
                  <?php if ($status === 'Open'): ?>
                    <span class="badge bg-success">Open</span>
                  <?php elseif ($status === 'Booked'): ?>
                    <span class="badge bg-danger">Booked</span>
                  <?php elseif ($status === 'Blocked'): ?>
                    <span class="badge bg-warning text-dark">Blocked</span>
                  <?php else: ?>
                    <span class="badge bg-secondary">Past</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </table>
        </div>

        <!-- Booking Form -->
        <?php $hasOpen = in_array('Open', $slots, true); $firstOpen = $hasOpen ? array_search('Open', $slots, true) : $openHour; ?>
        <?php if (!isset($_SESSION['user_id'])): ?>
          <a href="login.php?next=<?php echo urlencode("court.php?id=$id&date=$date"); ?>" class="btn btn-green w-100">Log in to Book This Court</a>
        <?php elseif (($_SESSION['role'] ?? '') !== 'player'): ?>
          <div class="alert alert-light border mb-0">Admin accounts cannot book player rentals here. Use Rentals in the Manager panel.</div>
        <?php elseif (!$hasOpen): ?>
          <div class="alert alert-light border mb-0">No open slots left for this date. Please select another date above.</div>
        <?php else: ?>
          <form method="POST" action="court.php?id=<?php echo (int)$court['id']; ?>&date=<?php echo urlencode($date); ?>">
            <input type="hidden" name="court_id" value="<?php echo (int)$court['id']; ?>">
            <input type="hidden" name="date" value="<?php echo htmlspecialchars($date); ?>">
            <div class="row g-3 mb-3">
              <div class="col-12 col-sm-6">
                <label for="start_hour" class="form-label fw-semibold">Start Time</label>
                <select name="start_hour" id="start_hour" class="form-select">
                  <?php for ($h = $openHour; $h < $closeHour; $h++): ?>
                    <?php if (($slots[$h] ?? '') === 'Open'): ?>
                      <option value="<?php echo $h; ?>" <?php echo $h === $firstOpen ? 'selected' : ''; ?>><?php echo hour_label($h); ?></option>
                    <?php endif; ?>
                  <?php endfor; ?>
                </select>
              </div>
              <div class="col-12 col-sm-6">
                <label for="end_hour" class="form-label fw-semibold">End Time</label>
                <select name="end_hour" id="end_hour" class="form-select">
                  <?php for ($h = $firstOpen + 1; $h <= $closeHour; $h++): ?>
                    <option value="<?php echo $h; ?>" <?php echo $h === ($firstOpen + 1) ? 'selected' : ''; ?>><?php echo ($h === 24) ? '12:00 AM (Midnight)' : hour_label($h); ?></option>
                  <?php endfor; ?>
                </select>
              </div>
            </div>
            <button type="submit" class="btn btn-green w-100">Confirm Booking</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php include 'footer.php'; ?>
