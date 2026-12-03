<?php
require_once __DIR__ . '/auth.php';

$errors = [];
$editId = (int)($_GET['edit'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $cid = (int)($_POST['id'] ?? 0);

    if ($action === 'save') {
        $cname = trim($_POST['name'] ?? '');
        $rate = (float)($_POST['hourly_rate'] ?? 0);

        if ($cname === '' || strlen($cname) > 80) {
            $errors[] = 'Enter a court name (max 80 characters).';
        }
        if ($rate <= 0 || $rate > 100000) {
            $errors[] = 'Hourly rate must be greater than 0.';
        }

        if (empty($errors)) {
            if ($cid > 0) {
                sqlsrv_query($conn, "UPDATE courts SET name = ?, hourly_rate = ? WHERE id = ? AND venue_id = ?", array($cname, $rate, $cid, $vid));
                $_SESSION['flash_success'] = 'Court updated.';
            } else {
                sqlsrv_query($conn, "INSERT INTO courts (venue_id, sport_id, name, hourly_rate) VALUES (?, ?, ?, ?)", array($vid, $pid, $cname, $rate));
                $_SESSION['flash_success'] = 'Court added.';
            }
            header("Location: courts.php");
            exit;
        }
    } elseif ($action === 'toggle') {
        sqlsrv_query($conn, "UPDATE courts SET is_active = 1 - is_active WHERE id = ? AND venue_id = ?", array($cid, $vid));
        $_SESSION['flash_success'] = 'Court visibility updated.';
        header("Location: courts.php");
        exit;
    } elseif ($action === 'delete') {
        $del = sqlsrv_query($conn, "DELETE FROM courts WHERE id = ? AND venue_id = ?", array($cid, $vid));
        if ($del) {
            $_SESSION['flash_success'] = 'Court deleted.';
        } else {
            $_SESSION['flash_error'] = 'This court already has booking history and cannot be deleted. Hide it instead.';
        }
        header("Location: courts.php");
        exit;
    }
}

$editing = null;
if ($editId > 0) {
    $resEd = sqlsrv_query($conn, "SELECT * FROM courts WHERE id = ? AND venue_id = ? AND sport_id = ?", array($editId, $vid, $pid));
    $editing = sqlsrv_fetch_array($resEd, SQLSRV_FETCH_ASSOC);
}

$courts = [];
$resList = sqlsrv_query($conn, "SELECT * FROM courts WHERE venue_id = ? AND sport_id = ? ORDER BY name", array($vid, $pid));
while ($r = sqlsrv_fetch_array($resList, SQLSRV_FETCH_ASSOC)) {
    $courts[] = $r;
}

$basePath = '../';
$pageTitle = 'Courts & Rates';
$activeNav = 'manager';
$mnav = 'courts';
include __DIR__ . '/../header.php';
include __DIR__ . '/nav.php';
?>

<div class="container py-4">
  <h1 class="h3 fw-bold mb-3">Courts &amp; Rates &mdash; <?php echo htmlspecialchars($venue['city']); ?></h1>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-danger"><?php foreach ($errors as $er) { echo '<div>' . htmlspecialchars($er) . '</div>'; } ?></div>
  <?php endif; ?>

  <div class="card p-4 mb-4">
    <h2 class="h5 fw-bold text-success mb-3"><?php echo $editing ? 'Edit Pickleball Court' : 'Add a Pickleball Court'; ?></h2>
    <form method="POST" action="courts.php" class="row g-3 align-items-end">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?php echo $editing ? (int)$editing['id'] : 0; ?>">
      <div class="col-12 col-md-5">
        <label for="name" class="form-label fw-semibold">Court Name</label>
        <input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars($_POST['name'] ?? ($editing['name'] ?? '')); ?>" placeholder="e.g. Court 1" required>
      </div>
      <div class="col-12 col-md-4">
        <label for="hourly_rate" class="form-label fw-semibold">Rate per Hour (&#8369;)</label>
        <input type="number" id="hourly_rate" name="hourly_rate" class="form-control" min="1" step="0.01" value="<?php echo htmlspecialchars($_POST['hourly_rate'] ?? ($editing['hourly_rate'] ?? '')); ?>" required>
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
        <tr>
          <th>Court</th>
          <th>Rate</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
        <?php foreach ($courts as $c): ?>
          <?php $cid = (int)$c['id']; ?>
          <tr>
            <td><?php echo htmlspecialchars($c['name']); ?> <span class="badge bg-success ms-1">Pickleball</span></td>
            <td><?php echo money($c['hourly_rate']); ?>/hr</td>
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
                <form method="POST" action="courts.php" class="d-inline">
                  <input type="hidden" name="action" value="toggle">
                  <input type="hidden" name="id" value="<?php echo $cid; ?>">
                  <button type="submit" class="btn btn-sm btn-outline-secondary"><?php echo (int)$c['is_active'] === 1 ? 'Hide' : 'Show'; ?></button>
                </form>
                <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#delCourt<?php echo $cid; ?>">Delete</button>
              </div>

              <!-- Delete Court Modal -->
              <div class="modal fade" id="delCourt<?php echo $cid; ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                  <div class="modal-content">
                    <form method="POST" action="courts.php">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?php echo $cid; ?>">
                      <div class="modal-header">
                        <h5 class="modal-title">Delete Court?</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                      </div>
                      <div class="modal-body">
                        Are you sure you want to delete <strong><?php echo htmlspecialchars($c['name']); ?></strong>?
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
