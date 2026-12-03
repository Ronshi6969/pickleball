<?php
require_once __DIR__ . '/auth.php';

$today = date('Y-m-d');
$errors = [];

// Active branch courts
$courts = [];
$courtIds = [];
$resC = sqlsrv_query($conn, "SELECT id, name FROM courts WHERE venue_id = ? AND sport_id = ? ORDER BY name", array($vid, $pid));
while ($r = sqlsrv_fetch_array($resC, SQLSRV_FETCH_ASSOC)) {
    $courts[] = $r;
    $courtIds[] = (int)$r['id'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $courtPick = $_POST['court_id'] ?? '';
        $date = trim($_POST['block_date'] ?? '');
        $start = (int)($_POST['start_hour'] ?? -1);
        $end = (int)($_POST['end_hour'] ?? -1);
        $reason = trim($_POST['reason'] ?? '');

        $targets = ($courtPick === 'all') ? $courtIds : (in_array((int)$courtPick, $courtIds, true) ? [(int)$courtPick] : []);
        if (empty($targets)) { $errors[] = 'Choose a valid court.'; }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < $today) { $errors[] = 'Choose a date that is today or later.'; }
        if ($start < 0 || $end > 24 || $end <= $start) { $errors[] = 'End time must be later than start time.'; }

        if (empty($errors)) {
            foreach ($targets as $cid) {
                sqlsrv_query($conn, "INSERT INTO court_blocks (court_id, block_date, start_hour, end_hour, reason) VALUES (?, ?, ?, ?, ?)", array($cid, $date, $start, $end, $reason !== '' ? $reason : null));
            }
            $_SESSION['flash_success'] = 'Hours blocked. Players can no longer book them.';
            header("Location: blocks.php");
            exit;
        }
    } elseif ($action === 'delete') {
        $bid = (int)($_POST['id'] ?? 0);
        sqlsrv_query($conn, "DELETE cb FROM court_blocks AS cb JOIN courts AS c ON c.id = cb.court_id WHERE cb.id = ? AND c.venue_id = ?", array($bid, $vid));
        $_SESSION['flash_success'] = 'Block removed.';
        header("Location: blocks.php");
        exit;
    }
}

$blocks = [];
$sqlBl = "SELECT cb.id, cb.block_date, cb.start_hour, cb.end_hour, cb.reason, c.name AS court_name
          FROM court_blocks cb
          JOIN courts c ON c.id = cb.court_id
          WHERE c.venue_id = ? AND c.sport_id = ? AND cb.block_date >= ?
          ORDER BY cb.block_date, cb.start_hour, c.name";
$resBl = sqlsrv_query($conn, $sqlBl, array($vid, $pid, $today));
while ($r = sqlsrv_fetch_array($resBl, SQLSRV_FETCH_ASSOC)) {
    $blocks[] = $r;
}

$basePath = '../';
$pageTitle = 'Blocked Hours';
$activeNav = 'manager';
$mnav = 'blocks';
include __DIR__ . '/../header.php';
include __DIR__ . '/nav.php';
?>

<div class="container py-4">
  <h1 class="h3 fw-bold mb-3">Blocked Hours &mdash; <?php echo htmlspecialchars($venue['city']); ?></h1>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-danger"><?php foreach ($errors as $er) { echo '<div>' . htmlspecialchars($er) . '</div>'; } ?></div>
  <?php endif; ?>

  <?php if (empty($courts)): ?>
    <div class="alert alert-light border">Add a court first before blocking hours. <a href="courts.php">Add a court</a>.</div>
  <?php else: ?>
    <div class="card p-4 mb-4">
      <h2 class="h5 fw-bold text-success mb-3">Block Maintenance / Holiday Hours</h2>
      <form method="POST" action="blocks.php">
        <input type="hidden" name="action" value="add">
        <div class="row g-3 mb-3">
          <div class="col-12 col-md-6">
            <label for="court_id" class="form-label fw-semibold">Court</label>
            <select id="court_id" name="court_id" class="form-select">
              <option value="all">All courts</option>
              <?php foreach ($courts as $c): ?>
                <option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12 col-md-6">
            <label for="block_date" class="form-label fw-semibold">Date</label>
            <input type="date" id="block_date" name="block_date" class="form-control" min="<?php echo $today; ?>" value="<?php echo $today; ?>" required>
          </div>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-6 col-md-3">
            <label for="start_hour" class="form-label fw-semibold">From</label>
            <select id="start_hour" name="start_hour" class="form-select">
              <?php for ($h = 0; $h <= 23; $h++): ?>
                <option value="<?php echo $h; ?>" <?php echo $h === (int)$venue['opening_hour'] ? 'selected' : ''; ?>><?php echo hour_label($h); ?></option>
              <?php endfor; ?>
            </select>
          </div>
          <div class="col-6 col-md-3">
            <label for="end_hour" class="form-label fw-semibold">Until</label>
            <select id="end_hour" name="end_hour" class="form-select">
              <?php for ($h = 1; $h <= 24; $h++): ?>
                <option value="<?php echo $h; ?>" <?php echo $h === (int)$venue['closing_hour'] ? 'selected' : ''; ?>><?php echo $h === 24 ? '12:00 AM (Midnight)' : hour_label($h); ?></option>
              <?php endfor; ?>
            </select>
          </div>
          <div class="col-12 col-md-6">
            <label for="reason" class="form-label fw-semibold">Reason (optional)</label>
            <input type="text" id="reason" name="reason" class="form-control" maxlength="150" placeholder="Floor resurfacing">
          </div>
        </div>
        <button type="submit" class="btn btn-green">Block These Hours</button>
      </form>
    </div>

    <?php if (empty($blocks)): ?>
      <div class="alert alert-light border">No upcoming blocks. All hours are open for booking.</div>
    <?php else: ?>
      <div class="table-responsive bg-white rounded border">
        <table class="table-form">
          <tr>
            <th>Date</th>
            <th>Court</th>
            <th>Hours</th>
            <th>Reason</th>
            <th></th>
          </tr>
          <?php foreach ($blocks as $b): ?>
            <?php $bid = (int)$b['id']; ?>
            <tr>
              <td><?php echo date_label($b['block_date']); ?></td>
              <td><?php echo htmlspecialchars($b['court_name']); ?></td>
              <td><?php echo hour_label($b['start_hour']) . ' to ' . (((int)$b['end_hour'] === 24) ? '12:00 AM' : hour_label($b['end_hour'])); ?></td>
              <td><?php echo htmlspecialchars($b['reason'] ?: '-'); ?></td>
              <td>
                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rmBlock<?php echo $bid; ?>">Remove</button>

                <div class="modal fade" id="rmBlock<?php echo $bid; ?>" tabindex="-1" aria-hidden="true">
                  <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                      <form method="POST" action="blocks.php">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?php echo $bid; ?>">
                        <div class="modal-header">
                          <h5 class="modal-title">Remove Block?</h5>
                          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                          Remove this block on <strong><?php echo htmlspecialchars($b['court_name']); ?></strong>?
                        </div>
                        <div class="modal-footer">
                          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep Block</button>
                          <button type="submit" class="btn btn-danger">Yes, Remove</button>
                        </div>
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
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../footer.php'; ?>
