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

if (!isset($_SESSION['user_id']) || (isset($_SESSION['role']) ? $_SESSION['role'] : '') !== 'player') {
    header("Location: login.html");
    exit;
}

$uid = (int)$_SESSION['user_id'];
$resUser = sqlsrv_query($conn, "SELECT id, name, email, avatar, skill_level FROM users WHERE id = ?", array($uid));
$user = sqlsrv_fetch_array($resUser, SQLSRV_FETCH_ASSOC);

$flashOk = (isset($_SESSION['flash_success']) ? $_SESSION['flash_success'] : '');
$flashErr = (isset($_SESSION['flash_error']) ? $_SESSION['flash_error'] : '');
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Profile | Play Together Pickleball</title>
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
        <li class="nav-item"><a class="nav-link" href="openplays.php">Open Play</a></li>
        <li class="nav-item"><a class="nav-link" href="dashboard.php">My Plays</a></li>
        <li class="nav-item"><a class="nav-link active fw-bold" href="profile.php">Profile</a></li>
        <li class="nav-item"><a class="btn btn-light btn-sm fw-semibold text-success ms-lg-1" href="venues.php">Book a Court</a></li>
        <li class="nav-item"><button type="button" class="btn btn-outline-light btn-sm ms-lg-1" data-bs-toggle="modal" data-bs-target="#logoutModal">Log out</button></li>
      </ul>
    </div>
  </div>
</nav>

<main class="container py-4">
  <?php if ($flashOk !== ''): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($flashOk); ?></div>
  <?php endif; ?>
  <?php if ($flashErr !== ''): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($flashErr); ?></div>
  <?php endif; ?>

  <div class="form-box wide">
    <h1 class="h3 fw-bold text-center mb-3">Edit Profile</h1>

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

    <form action="profile_process.php" method="POST" enctype="multipart/form-data">
      <table class="table-form mb-3">
        <tr><th>Field</th><th>Input</th></tr>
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
</main>

<!-- Delete Avatar Modal -->
<div class="modal fade" id="deleteAvatarModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" action="profile_process.php">
        <input type="hidden" name="action" value="delete_avatar">
        <div class="modal-header"><h5 class="modal-title">Delete Profile Photo?</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body">Are you sure you want to delete your profile photo?</div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep Photo</button><button type="submit" class="btn btn-danger">Yes, Delete Photo</button></div>
      </form>
    </div>
  </div>
</div>

<!-- Logout Modal -->
<div class="modal fade" id="logoutModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Confirm Log Out</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body">Are you sure you want to log out?</div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><a href="logout.php" class="btn btn-danger">Yes, Log Out</a></div>
    </div>
  </div>
</div>

<footer class="py-4 bg-white border-top mt-auto">
  <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
    <div><strong class="text-success">Play Together Pickleball Club</strong><div class="small text-muted">Open Daily &middot; 6:00 AM - 11:00 PM</div></div>
    <div class="small text-muted">Cavite Branches: Silang &middot; Dasmarinas &middot; Imus &middot; Bacoor &middot; Trece</div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous"></script>
</body>
</html>
