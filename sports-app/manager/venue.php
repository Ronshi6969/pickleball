<?php
require_once __DIR__ . '/auth.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'update';

    if ($action === 'delete_photo') {
        $oldPhoto = $venue['photo'] ?? '';
        sqlsrv_query($conn, "UPDATE venues SET photo = NULL WHERE id = ?", array($vid));
        if ($oldPhoto !== '' && strpos($oldPhoto, 'uploads/venues/') === 0 && file_exists('../' . $oldPhoto)) {
            @unlink('../' . $oldPhoto);
        }
        $_SESSION['flash_success'] = 'Branch photo deleted.';
        header("Location: venue.php");
        exit;
    }

    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $open = (int)($_POST['open'] ?? 6);
    $close = (int)($_POST['close'] ?? 22);

    if ($name === '' || $address === '' || $city === '') {
        $errors[] = 'Branch name, address and location are required.';
    }
    if ($open < 0 || $open > 23 || $close < 1 || $close > 24 || $close <= $open) {
        $errors[] = 'Closing time must be later than opening time.';
    }

    if ($action === 'create' && empty($errors)) {
        sqlsrv_query($conn, "INSERT INTO venues (manager_id, name, address, city, opening_hour, closing_hour) VALUES (?, ?, ?, ?, ?, ?)", array($uid, $name, $address, $city, $open, $close));
        $rowId = sqlsrv_fetch_array(sqlsrv_query($conn, "SELECT MAX(id) AS new_id FROM venues WHERE manager_id = ?", array($uid)), SQLSRV_FETCH_ASSOC);
        $_SESSION['manager_branch_id'] = (int)$rowId['new_id'];
        $_SESSION['flash_success'] = "New branch created ($city). Add courts for this branch next.";
        header("Location: courts.php");
        exit;
    }

    if ($action === 'update' && empty($errors)) {
        $photoPath = $venue['photo'];
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $destination = "../uploads/venues/";
            if (!is_dir($destination)) {
                mkdir($destination, 0775, true);
            }
            $filename = time() . "_" . basename($_FILES['photo']['name']);
            $targetfilepath = $destination . $filename;
            $allowfile = array('jpg', 'jpeg', 'png', 'gif');
            $filetype = pathinfo($targetfilepath, PATHINFO_EXTENSION);

            if (in_array(strtolower($filetype), $allowfile)) {
                $finalfolder = move_uploaded_file($_FILES['photo']['tmp_name'], $targetfilepath);
                if ($finalfolder) {
                    $photoPath = "uploads/venues/" . $filename;
                } else {
                    $errors[] = 'Could not save the uploaded branch photo.';
                }
            } else {
                $errors[] = 'Only JPG, JPEG, PNG or GIF images are allowed.';
            }
        }

        if (empty($errors)) {
            sqlsrv_query($conn, "UPDATE venues SET name=?, address=?, city=?, description=?, photo=?, opening_hour=?, closing_hour=? WHERE id=?", array($name, $address, $city, $desc, $photoPath, $open, $close, $vid));
            $_SESSION['flash_success'] = 'Branch details saved.';
            header("Location: venue.php");
            exit;
        }
    }
}

$branchImg = (!empty($venue['photo']) && file_exists('../' . $venue['photo'])) ? ('../' . $venue['photo']) : '../assets/img/branch-default.jpg';

$basePath = '../';
$pageTitle = 'Branch Details';
$activeNav = 'manager';
$mnav = 'venue';
include __DIR__ . '/../header.php';
include __DIR__ . '/nav.php';
?>

<div class="container py-4">
  <?php if (!empty($errors)): ?>
    <div class="alert alert-danger"><?php foreach ($errors as $er) { echo '<div>' . htmlspecialchars($er) . '</div>'; } ?></div>
  <?php endif; ?>

  <div class="form-box wide">
    <h1 class="h3 fw-bold mb-3">Branch Details &mdash; <?php echo htmlspecialchars($venue['city']); ?></h1>

    <!-- Photo Preview + Delete Photo Modal Trigger -->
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

    <form method="POST" action="venue.php" enctype="multipart/form-data">
      <input type="hidden" name="action" value="update">
      <table class="table-form mb-3">
        <tr>
          <th>Field</th>
          <th>Input</th>
        </tr>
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
          <td><textarea id="description" name="description" class="form-control" rows="3"><?php echo htmlspecialchars($venue['description'] ?? ''); ?></textarea></td>
        </tr>
        <tr>
          <td><label for="open">Opens At</label></td>
          <td>
            <select id="open" name="open" class="form-select">
              <?php for ($h = 0; $h <= 23; $h++): ?>
                <option value="<?php echo $h; ?>" <?php echo $h === (int)$venue['opening_hour'] ? 'selected' : ''; ?>><?php echo hour_label($h); ?></option>
              <?php endfor; ?>
            </select>
          </td>
        </tr>
        <tr>
          <td><label for="close">Closes At</label></td>
          <td>
            <select id="close" name="close" class="form-select">
              <?php for ($h = 1; $h <= 24; $h++): ?>
                <option value="<?php echo $h; ?>" <?php echo $h === (int)$venue['closing_hour'] ? 'selected' : ''; ?>><?php echo $h === 24 ? '12:00 AM (Midnight)' : hour_label($h); ?></option>
              <?php endfor; ?>
            </select>
          </td>
        </tr>
      </table>
      <button type="submit" class="btn btn-green w-100">Save Branch Details</button>
    </form>
  </div>

  <!-- Add New Branch Card -->
  <div class="form-box wide" id="add-branch">
    <h2 class="h4 fw-bold mb-3">Add a New Branch</h2>
    <form method="POST" action="venue.php">
      <input type="hidden" name="action" value="create">
      <table class="table-form mb-3">
        <tr>
          <th>Field</th>
          <th>Input</th>
        </tr>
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
                <option value="<?php echo $h; ?>" <?php echo $h === 6 ? 'selected' : ''; ?>><?php echo hour_label($h); ?></option>
              <?php endfor; ?>
            </select>
          </td>
        </tr>
        <tr>
          <td><label for="new-close">Closes At</label></td>
          <td>
            <select id="new-close" name="close" class="form-select">
              <?php for ($h = 1; $h <= 24; $h++): ?>
                <option value="<?php echo $h; ?>" <?php echo $h === 22 ? 'selected' : ''; ?>><?php echo $h === 24 ? '12:00 AM (Midnight)' : hour_label($h); ?></option>
              <?php endfor; ?>
            </select>
          </td>
        </tr>
      </table>
      <button type="submit" class="btn btn-outline-green w-100">Add New Branch</button>
    </form>
  </div>
</div>

<!-- Delete Branch Photo Confirmation Modal -->
<div class="modal fade" id="deletePhotoModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" action="venue.php">
        <input type="hidden" name="action" value="delete_photo">
        <div class="modal-header">
          <h5 class="modal-title">Delete Branch Photo?</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          Are you sure you want to delete this branch photo? It will return to the default Play Together photo.
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep Photo</button>
          <button type="submit" class="btn btn-danger">Yes, Delete Photo</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../footer.php'; ?>
