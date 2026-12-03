<?php
$base = isset($basePath) ? $basePath : '';
$activeNav = isset($activeNav) ? $activeNav : '';
$loggedIn = isset($_SESSION['user_id']);
$userRole = $_SESSION['role'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | ' : ''; ?>Play Together Pickleball</title>
  <link rel="icon" type="image/png" href="<?php echo $base; ?>assets/img/logo-mark.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">
  <link rel="stylesheet" href="<?php echo $base; ?>style.css">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-green">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="<?php echo $base; ?>index.php">
      <img src="<?php echo $base; ?>assets/img/logo-mark.png" alt="Logo" width="32" height="32" class="rounded bg-white p-1">
      <span>Play Together Pickleball</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
        <li class="nav-item">
          <a class="nav-link <?php echo $activeNav === 'home' ? 'active fw-bold' : ''; ?>" href="<?php echo $base; ?>index.php">Home</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php echo $activeNav === 'courts' ? 'active fw-bold' : ''; ?>" href="<?php echo $base; ?>venues.php">Courts</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php echo $activeNav === 'open' ? 'active fw-bold' : ''; ?>" href="<?php echo $base; ?>openplays.php">Open Play</a>
        </li>
        <?php if ($loggedIn && $userRole === 'manager'): ?>
          <li class="nav-item">
            <a class="nav-link <?php echo $activeNav === 'manager' ? 'active fw-bold' : ''; ?>" href="<?php echo $base; ?>manager/index.php">Manager</a>
          </li>
        <?php elseif ($loggedIn): ?>
          <li class="nav-item">
            <a class="nav-link <?php echo $activeNav === 'dash' ? 'active fw-bold' : ''; ?>" href="<?php echo $base; ?>dashboard.php">My Plays</a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?php echo $activeNav === 'profile' ? 'active fw-bold' : ''; ?>" href="<?php echo $base; ?>profile.php">Profile</a>
          </li>
        <?php endif; ?>

        <?php if ($loggedIn): ?>
          <li class="nav-item">
            <a class="btn btn-light btn-sm fw-semibold text-success ms-lg-1" href="<?php echo $base; ?>venues.php">Book a Court</a>
          </li>
          <li class="nav-item">
            <button type="button" class="btn btn-outline-light btn-sm ms-lg-1" data-bs-toggle="modal" data-bs-target="#logoutModal">Log out</button>
          </li>
        <?php else: ?>
          <li class="nav-item">
            <a class="nav-link <?php echo $activeNav === 'login' ? 'active fw-bold' : ''; ?>" href="<?php echo $base; ?>login.php">Log in</a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?php echo $activeNav === 'register' ? 'active fw-bold' : ''; ?>" href="<?php echo $base; ?>register.php">Register</a>
          </li>
          <li class="nav-item">
            <a class="btn btn-light btn-sm fw-semibold text-success ms-lg-1" href="<?php echo $base; ?>venues.php">Book a Court</a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<?php if ($loggedIn): ?>
<!-- Logout Confirmation Modal -->
<div class="modal fade" id="logoutModal" tabindex="-1" aria-labelledby="logoutModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="logoutModalLabel">Confirm Log Out</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        Are you sure you want to log out?
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <a href="<?php echo $base; ?>logout.php" class="btn btn-danger">Yes, Log Out</a>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<main>
<?php
if (!empty($_SESSION['flash_success'])) {
    echo '<div class="container mt-3"><div class="alert alert-success">' . htmlspecialchars($_SESSION['flash_success']) . '</div></div>';
    unset($_SESSION['flash_success']);
}
if (!empty($_SESSION['flash_error'])) {
    echo '<div class="container mt-3"><div class="alert alert-danger">' . htmlspecialchars($_SESSION['flash_error']) . '</div></div>';
    unset($_SESSION['flash_error']);
}
?>
