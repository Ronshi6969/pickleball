<?php
require_once 'connect.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'player') {
    header("Location: login.php?next=profile.php");
    exit;
}

$uid = (int)$_SESSION['user_id'];
$resUser = sqlsrv_query($conn, "SELECT id, name, email, avatar, skill_level FROM users WHERE id = ?", array($uid));
$user = sqlsrv_fetch_array($resUser, SQLSRV_FETCH_ASSOC);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'delete_avatar') {
        $oldAvatar = $user['avatar'] ?? '';
        sqlsrv_query($conn, "UPDATE users SET avatar = NULL WHERE id = ?", array($uid));
        if ($oldAvatar !== '' && strpos($oldAvatar, 'uploads/avatars/') === 0 && file_exists($oldAvatar)) {
            @unlink($oldAvatar);
        }
        $_SESSION['flash_success'] = 'Profile photo deleted.';
        header("Location: profile.php");
        exit;
    }

    $name  = trim($_POST['name'] ?? '');
    $skill = $_POST['skill'] ?? 'beginner';

    if ($name === '' || strlen($name) > 100) {
        $errors[] = 'Enter your name (max 100 characters).';
    }
    if (!in_array($skill, ['beginner', 'intermediate', 'advanced'], true)) {
        $errors[] = 'Choose a valid skill level.';
    }

    // Simple Lab 5 upload format
    $avatarPath = $user['avatar'];
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $destination = "uploads/avatars/";
        if (!is_dir($destination)) {
            mkdir($destination, 0775, true);
        }
        $filename = time() . "_" . basename($_FILES['avatar']['name']);
        $targetfilepath = $destination . $filename;
        $allowfile = array('jpg', 'jpeg', 'png', 'gif');
        $filetype = pathinfo($targetfilepath, PATHINFO_EXTENSION);

        if (in_array(strtolower($filetype), $allowfile)) {
            $finalfolder = move_uploaded_file($_FILES['avatar']['tmp_name'], $targetfilepath);
            if ($finalfolder) {
                $avatarPath = $targetfilepath;
            } else {
                $errors[] = 'Could not upload the photo.';
            }
        } else {
            $errors[] = 'Only JPG, JPEG, PNG or GIF images are allowed.';
        }
    }

    if (empty($errors)) {
        $sqlUpd = "UPDATE users SET name = ?, skill_level = ?, avatar = ? WHERE id = ?";
        sqlsrv_query($conn, $sqlUpd, array($name, $skill, $avatarPath, $uid));
        $_SESSION['name'] = $name;

        $pid = pickleball_id($conn);
        sqlsrv_query($conn, "DELETE FROM user_sports WHERE user_id = ?", array($uid));
        sqlsrv_query($conn, "INSERT INTO user_sports (user_id, sport_id) VALUES (?, ?)", array($uid, $pid));

        $_SESSION['flash_success'] = 'Profile saved.';
        header("Location: dashboard.php");
        exit;
    }
}

$pageTitle = 'Edit Profile';
$activeNav = 'profile';
include 'header.php';
?>

<div class="container py-4">
  <div class="form-box wide">
    <h1 class="h3 fw-bold text-center mb-3">Edit Profile</h1>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger">
        <?php foreach ($errors as $er) { echo '<div>' . htmlspecialchars($er) . '</div>'; } ?>
      </div>
    <?php endif; ?>

    <!-- Current Profile Photo Display -->
    <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3 p-3 border rounded bg-light mb-3">
      <?php if (!empty($user['avatar']) && file_exists($user['avatar'])): ?>
        <img src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="Profile photo" class="avatar-img">
      <?php else: ?>
        <div class="avatar-placeholder"><?php echo htmlspecialchars(strtoupper(substr($user['name'], 0, 1))); ?></div>
      <?php endif; ?>
      <div>
        <div class="fw-bold mb-1"><?php echo htmlspecialchars($user['name']); ?></div>
        <div class="small text-muted mb-2"><?php echo htmlspecialchars($user['email']); ?></div>
        <?php if (!empty($user['avatar']) && file_exists($user['avatar'])): ?>
          <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteAvatarModal">Delete Photo</button>
        <?php endif; ?>
      </div>
    </div>

    <form action="profile.php" method="POST" enctype="multipart/form-data">
      <table class="table-form mb-3">
        <tr>
          <th>Field</th>
          <th>Input</th>
        </tr>
        <tr>
          <td><label for="avatar">Upload Photo</label></td>
          <td><input type="file" class="form-control" id="avatar" name="avatar" accept=".jpg, .jpeg, .png, .gif"></td>
        </tr>
        <tr>
          <td><label for="name">Full Name*</label></td>
          <td><input type="text" class="form-control" id="name" name="name" maxlength="100" value="<?php echo htmlspecialchars($user['name']); ?>" required></td>
        </tr>
        <tr>
          <td><label for="skill">Skill Level</label></td>
          <td>
            <select class="form-select" id="skill" name="skill">
              <option value="beginner" <?php echo $user['skill_level'] === 'beginner' ? 'selected' : ''; ?>>Beginner</option>
              <option value="intermediate" <?php echo $user['skill_level'] === 'intermediate' ? 'selected' : ''; ?>>Intermediate</option>
              <option value="advanced" <?php echo $user['skill_level'] === 'advanced' ? 'selected' : ''; ?>>Advanced</option>
            </select>
          </td>
        </tr>
      </table>

      <button type="submit" class="btn btn-green w-100">Save Profile</button>
    </form>
  </div>
</div>

<!-- Delete Avatar Confirmation Modal -->
<div class="modal fade" id="deleteAvatarModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" action="profile.php">
        <input type="hidden" name="action" value="delete_avatar">
        <div class="modal-header">
          <h5 class="modal-title">Delete Profile Photo?</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          Are you sure you want to delete your profile photo?
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep Photo</button>
          <button type="submit" class="btn btn-danger">Yes, Delete Photo</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include 'footer.php'; ?>
