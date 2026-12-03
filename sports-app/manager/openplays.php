<?php
require_once __DIR__ . '/auth.php';

$errors = [];
$today = date('Y-m-d');
$editId = (int)($_GET['edit'] ?? 0);
$rosterId = (int)($_GET['roster'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $opId = (int)($_POST['id'] ?? 0);

    if ($action === 'save') {
        $title = trim($_POST['title'] ?? '');
        $desc  = trim($_POST['description'] ?? '');
        $date  = trim($_POST['play_date'] ?? '');
        $start = trim($_POST['start_time'] ?? '');
        $end   = trim($_POST['end_time'] ?? '');
        $skill = $_POST['skill_level'] ?? 'all';
        $used  = (int)($_POST['courts_used'] ?? 1);
        $max   = (int)($_POST['max_slots'] ?? 20);
        $price = (float)($_POST['price'] ?? -1);

        if ($title === '' || strlen($title) > 120) { $errors[] = 'Enter a title (max 120 characters).'; }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { $errors[] = 'Choose a valid date.'; }
        elseif ($opId === 0 && $date < $today) { $errors[] = 'Date cannot be in the past.'; }
        if ($start === '' || $end === '' || $end <= $start) { $errors[] = 'End time must be later than start time.'; }
        if (!in_array($skill, ['all', 'beginner', 'intermediate', 'advanced'], true)) { $errors[] = 'Choose a valid skill level.'; }
        if ($used < 1 || $used > 50) { $errors[] = 'Courts used must be at least 1.'; }
        if ($max < 1 || $max > 500) { $errors[] = 'Total slots must be between 1 and 500.'; }
        if ($price < 0) { $errors[] = 'Enter price per slot (0 for free).'; }

        if ($opId > 0) {
            $resT = sqlsrv_query($conn, "SELECT COALESCE(SUM(slots), 0) AS taken FROM open_play_registrations WHERE open_play_id = ? AND status = 'joined'", array($opId));
            $rowT = sqlsrv_fetch_array($resT, SQLSRV_FETCH_ASSOC);
            if ($max < (int)$rowT['taken']) {
                $errors[] = "Total slots cannot be lower than the {$rowT['taken']} slots already taken.";
            }
        }

        if (empty($errors)) {
            if ($opId > 0) {
                $sqlU = "UPDATE open_plays SET title=?, description=?, play_date=?, start_time=?, end_time=?, skill_level=?, courts_used=?, max_slots=?, price=? WHERE id=? AND venue_id=?";
                sqlsrv_query($conn, $sqlU, array($title, $desc !== '' ? $desc : null, $date, $start, $end, $skill, $used, $max, $price, $opId, $vid));
                $_SESSION['flash_success'] = 'Open play updated.';
            } else {
                $sqlI = "INSERT INTO open_plays (title, description, play_date, start_time, end_time, sport_id, skill_level, courts_used, max_slots, price, venue_id) VALUES (?,?,?,?,?,?,?,?,?,?,?)";
                sqlsrv_query($conn, $sqlI, array($title, $desc !== '' ? $desc : null, $date, $start, $end, $pid, $skill, $used, $max, $price, $vid));
                $_SESSION['flash_success'] = 'Open play created.';
            }
            header("Location: openplays.php");
            exit;
        }
    } elseif ($action === 'delete') {
        sqlsrv_query($conn, "DELETE FROM open_plays WHERE id = ? AND venue_id = ?", array($opId, $vid));
        $_SESSION['flash_success'] = 'Open play deleted.';
        header("Location: openplays.php");
        exit;
    }
}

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
        while ($r = sqlsrv_fetch_array($resRos, SQLSRV_FETCH_ASSOC)) {
            $roster['rows'][] = $r;
        }
    }
}

$plays = [];
$sqlPlays = "SELECT o.*, COALESCE((SELECT SUM(r.slots) FROM open_play_registrations r WHERE r.open_play_id = o.id AND r.status = 'joined'), 0) AS taken
             FROM open_plays o
             WHERE o.venue_id = ? AND o.sport_id = ?
             ORDER BY o.play_date DESC, o.start_time";
$resPlays = sqlsrv_query($conn, $sqlPlays, array($vid, $pid));
while ($r = sqlsrv_fetch_array($resPlays, SQLSRV_FETCH_ASSOC)) {
    $plays[] = $r;
}

$basePath = '../';
$pageTitle = 'Open Plays';
$activeNav = 'manager';
$mnav = 'openplays';
include __DIR__ . '/../header.php';
include __DIR__ . '/nav.php';
?>

<div class="container py-4">
  <h1 class="h3 fw-bold mb-3">Open Plays &mdash; <?php echo htmlspecialchars($venue['city']); ?></h1>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-danger"><?php foreach ($errors as $er) { echo '<div>' . htmlspecialchars($er) . '</div>'; } ?></div>
  <?php endif; ?>

  <div class="card p-4 mb-4">
    <h2 class="h5 fw-bold text-success mb-3"><?php echo $editing ? 'Edit Pickleball Open Play' : 'Create a Pickleball Open Play'; ?></h2>
    <form method="POST" action="openplays.php">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?php echo $editing ? (int)$editing['id'] : 0; ?>">

      <div class="mb-3">
        <label for="title" class="form-label fw-semibold">Title</label>
        <input type="text" id="title" name="title" class="form-control" maxlength="120" value="<?php echo htmlspecialchars($_POST['title'] ?? ($editing['title'] ?? '')); ?>" required>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-12 col-md-4">
          <label for="play_date" class="form-label fw-semibold">Date</label>
          <input type="date" id="play_date" name="play_date" class="form-control" min="<?php echo $editing ? '' : $today; ?>" value="<?php echo htmlspecialchars($_POST['play_date'] ?? ($editing['play_date'] ?? $today)); ?>" required>
        </div>
        <div class="col-6 col-md-4">
          <label for="start_time" class="form-label fw-semibold">Starts</label>
          <input type="time" id="start_time" name="start_time" class="form-control" value="<?php echo htmlspecialchars($_POST['start_time'] ?? ($editing ? substr($editing['start_time'], 0, 5) : '07:00')); ?>" required>
        </div>
        <div class="col-6 col-md-4">
          <label for="end_time" class="form-label fw-semibold">Ends</label>
          <input type="time" id="end_time" name="end_time" class="form-control" value="<?php echo htmlspecialchars($_POST['end_time'] ?? ($editing ? substr($editing['end_time'], 0, 5) : '10:00')); ?>" required>
        </div>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-12 col-md-3">
          <label for="skill_level" class="form-label fw-semibold">Skill Level</label>
          <?php $sk = $_POST['skill_level'] ?? ($editing['skill_level'] ?? 'all'); ?>
          <select id="skill_level" name="skill_level" class="form-select">
            <option value="all" <?php echo $sk === 'all' ? 'selected' : ''; ?>>All levels</option>
            <option value="beginner" <?php echo $sk === 'beginner' ? 'selected' : ''; ?>>Beginner</option>
            <option value="intermediate" <?php echo $sk === 'intermediate' ? 'selected' : ''; ?>>Intermediate</option>
            <option value="advanced" <?php echo $sk === 'advanced' ? 'selected' : ''; ?>>Advanced</option>
          </select>
        </div>
        <div class="col-4 col-md-3">
          <label for="courts_used" class="form-label fw-semibold">Courts Used</label>
          <input type="number" id="courts_used" name="courts_used" class="form-control" min="1" value="<?php echo htmlspecialchars($_POST['courts_used'] ?? ($editing['courts_used'] ?? 1)); ?>" required>
        </div>
        <div class="col-4 col-md-3">
          <label for="max_slots" class="form-label fw-semibold">Total Slots</label>
          <input type="number" id="max_slots" name="max_slots" class="form-control" min="1" value="<?php echo htmlspecialchars($_POST['max_slots'] ?? ($editing['max_slots'] ?? 20)); ?>" required>
        </div>
        <div class="col-4 col-md-3">
          <label for="price" class="form-label fw-semibold">Price per Slot (&#8369;)</label>
          <input type="number" id="price" name="price" class="form-control" min="0" step="0.01" value="<?php echo htmlspecialchars($_POST['price'] ?? ($editing['price'] ?? '')); ?>" required>
        </div>
      </div>

      <div class="mb-3">
        <label for="description" class="form-label fw-semibold">Description (optional)</label>
        <textarea id="description" name="description" class="form-control" rows="2"><?php echo htmlspecialchars($_POST['description'] ?? ($editing['description'] ?? '')); ?></textarea>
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
        <tr>
          <th>Date and Time</th>
          <th>Title</th>
          <th>Slots</th>
          <th>Price</th>
          <th>Actions</th>
        </tr>
        <?php foreach ($plays as $p): ?>
          <?php $opId = (int)$p['id']; $isPast = ($p['play_date'] < $today); ?>
          <tr>
            <td>
              <?php echo date_label($p['play_date']); ?><br>
              <span class="small text-muted"><?php echo time_label($p['start_time']) . ' to ' . time_label($p['end_time']); ?></span>
            </td>
            <td>
              <strong><?php echo htmlspecialchars($p['title']); ?></strong>
              <?php if ($isPast): ?><span class="badge bg-secondary ms-1">Past</span><?php endif; ?><br>
              <span class="small text-muted">Pickleball &middot; <?php echo htmlspecialchars($p['skill_level']); ?></span>
            </td>
            <td><?php echo (int)$p['taken']; ?> / <?php echo (int)$p['max_slots']; ?></td>
            <td><?php echo money($p['price']); ?></td>
            <td>
              <div class="d-flex gap-2 flex-wrap">
                <a href="openplays.php?roster=<?php echo $opId; ?>" class="btn btn-sm btn-outline-secondary">Players</a>
                <a href="openplays.php?edit=<?php echo $opId; ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#delPlay<?php echo $opId; ?>">Delete</button>
              </div>

              <!-- Delete Open Play Modal -->
              <div class="modal fade" id="delPlay<?php echo $opId; ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                  <div class="modal-content">
                    <form method="POST" action="openplays.php">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?php echo $opId; ?>">
                      <div class="modal-header">
                        <h5 class="modal-title">Delete Open Play?</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                      </div>
                      <div class="modal-body">
                        Delete <strong><?php echo htmlspecialchars($p['title']); ?></strong> and all its player registrations?
                      </div>
                      <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Yes, Delete</button>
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
</div>

<?php include __DIR__ . '/../footer.php'; ?>
