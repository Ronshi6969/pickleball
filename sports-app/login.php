<?php
require_once 'connect.php';

if (isset($_SESSION['user_id'])) {
    if (($_SESSION['role'] ?? '') === 'manager') {
        header("Location: manager/index.php");
    } else {
        header("Location: dashboard.php");
    }
    exit;
}

$error = '';
$email = '';
$loginRole = 'player';
$next = $_GET['next'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    $loginRole = $_POST['login_role'] ?? 'player';

    $sql = "SELECT id, name, email, password_hash, role FROM users WHERE email = ?";
    $result = sqlsrv_query($conn, $sql, array($email));
    $row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);

    if ($row && (password_verify($pass, $row['password_hash']) || $pass === $row['password_hash'])) {
        if ($loginRole !== '' && $row['role'] !== $loginRole) {
            $label = ($row['role'] === 'manager') ? 'Admin' : 'Player';
            $error = "This account is registered as $label. Please choose $label above to log in.";
        } else {
            $_SESSION['user_id'] = (int)$row['id'];
            $_SESSION['name'] = $row['name'];
            $_SESSION['role'] = $row['role'];

            if ($next !== '' && strpos($next, 'http') === false && strpos($next, "\n") === false) {
                header("Location: " . $next);
                exit;
            }
            if ($row['role'] === 'manager') {
                header("Location: manager/index.php");
            } else {
                header("Location: dashboard.php");
            }
            exit;
        }
    } else {
        $error = "Email or password is incorrect.";
    }
}

$pageTitle = 'Log in';
$activeNav = 'login';
include 'header.php';
?>

<div class="container py-4">
  <div class="form-box">
    <h1 class="h3 fw-bold text-center mb-4">Log in</h1>

    <?php if ($error !== ''): ?>
      <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form action="login.php<?php echo $next !== '' ? '?next=' . urlencode($next) : ''; ?>" method="POST">
      <div class="mb-3">
        <label class="form-label fw-semibold d-block">Log in as</label>
        <div class="radios">
          <label><input type="radio" name="login_role" value="player" <?php echo $loginRole !== 'manager' ? 'checked' : ''; ?>> Player (Book &amp; open play)</label>
          <label><input type="radio" name="login_role" value="manager" <?php echo $loginRole === 'manager' ? 'checked' : ''; ?>> Admin (Manage branches &amp; courts)</label>
        </div>
      </div>

      <div class="mb-3">
        <label for="email" class="form-label">Email Address</label>
        <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" placeholder="you@example.com" required>
      </div>

      <div class="mb-3">
        <label for="password" class="form-label">Password</label>
        <input type="password" class="form-control" id="password" name="password" required>
        <div class="form-check mt-2">
          <input class="form-check-input" type="checkbox" id="showPass" onclick="document.getElementById('password').type = this.checked ? 'text' : 'password';">
          <label class="form-check-label small" for="showPass">Show password</label>
        </div>
      </div>

      <button type="submit" class="btn btn-green w-100">Log in</button>

      <p class="small text-center text-muted mt-3 mb-0">
        New here? <a href="register.php" class="text-success fw-semibold">Register as a player</a>.
      </p>
    </form>
  </div>
</div>

<?php include 'footer.php'; ?>
