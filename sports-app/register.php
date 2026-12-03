<?php
require_once 'connect.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$errors = [];
$name = '';
$email = '';
$skill = 'beginner';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';
    $skill = $_POST['skill'] ?? 'beginner';

    if ($name === '' || strlen($name) > 100) {
        $errors[] = 'Full name is required (max 100 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    if (strlen($pass) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($pass !== $pass2) {
        $errors[] = 'Passwords do not match.';
    }
    if (!in_array($skill, ['beginner', 'intermediate', 'advanced'], true)) {
        $errors[] = 'Choose a valid skill level.';
    }

    if (empty($errors)) {
        $check = sqlsrv_query($conn, "SELECT id FROM users WHERE email = ?", array($email));
        if (sqlsrv_fetch_array($check, SQLSRV_FETCH_ASSOC)) {
            $errors[] = 'That email is already registered.';
        }
    }

    if (empty($errors)) {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $sqlInsert = "INSERT INTO users (name, email, password_hash, role, skill_level) VALUES (?, ?, ?, 'player', ?)";
        $resInsert = sqlsrv_query($conn, $sqlInsert, array($name, $email, $hash, $skill));

        if ($resInsert) {
            $sqlId = "SELECT MAX(id) AS new_id FROM users";
            $resId = sqlsrv_query($conn, $sqlId);
            $idRow = sqlsrv_fetch_array($resId, SQLSRV_FETCH_ASSOC);
            $uid = (int)$idRow['new_id'];

            $pid = pickleball_id($conn);
            sqlsrv_query($conn, "INSERT INTO user_sports (user_id, sport_id) VALUES (?, ?)", array($uid, $pid));

            $_SESSION['user_id'] = $uid;
            $_SESSION['name'] = $name;
            $_SESSION['role'] = 'player';
            $_SESSION['flash_success'] = "Account created successfully. Welcome, $name!";
            header("Location: dashboard.php");
            exit;
        } else {
            $errors[] = 'Could not create your account. Please try again.';
        }
    }
}

$pageTitle = 'Register';
$activeNav = 'register';
include 'header.php';
?>

<div class="container py-4">
  <div class="form-box wide">
    <h1 class="h3 fw-bold text-center mb-3">Create Player Account</h1>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger">
        <?php foreach ($errors as $er) { echo '<div>' . htmlspecialchars($er) . '</div>'; } ?>
      </div>
    <?php endif; ?>

    <form action="register.php" method="POST">
      <table class="table-form mb-3">
        <tr>
          <th>Field</th>
          <th>Input</th>
        </tr>
        <tr class="section"><td colspan="2">1.) Account Information</td></tr>
        <tr>
          <td><label for="name">Full Name*</label></td>
          <td><input type="text" class="form-control" id="name" name="name" maxlength="100" value="<?php echo htmlspecialchars($name); ?>" required></td>
        </tr>
        <tr>
          <td><label for="email">Email Address*</label></td>
          <td><input type="email" class="form-control" id="email" name="email" placeholder="you@example.com" value="<?php echo htmlspecialchars($email); ?>" required></td>
        </tr>
        <tr>
          <td><label for="password">Password* (min. 8 chars)</label></td>
          <td><input type="password" class="form-control" id="password" name="password" minlength="8" required></td>
        </tr>
        <tr>
          <td><label for="password2">Confirm Password*</label></td>
          <td>
            <input type="password" class="form-control" id="password2" name="password2" minlength="8" required>
            <div class="form-check mt-2">
              <input class="form-check-input" type="checkbox" id="showRegPass" onclick="var type = this.checked ? 'text' : 'password'; document.getElementById('password').type = type; document.getElementById('password2').type = type;">
              <label class="form-check-label small" for="showRegPass">Show password</label>
            </div>
          </td>
        </tr>
        <tr class="section"><td colspan="2">2.) Pickleball Preferences</td></tr>
        <tr>
          <td><label for="skill">Skill Level</label></td>
          <td>
            <select class="form-select" id="skill" name="skill">
              <option value="beginner" <?php echo $skill === 'beginner' ? 'selected' : ''; ?>>Beginner</option>
              <option value="intermediate" <?php echo $skill === 'intermediate' ? 'selected' : ''; ?>>Intermediate</option>
              <option value="advanced" <?php echo $skill === 'advanced' ? 'selected' : ''; ?>>Advanced</option>
            </select>
          </td>
        </tr>
      </table>

      <button type="submit" class="btn btn-green w-100">Create Account</button>

      <p class="small text-center text-muted mt-3 mb-0">
        Already have an account? <a href="login.php" class="text-success fw-semibold">Log in</a>
      </p>
    </form>
  </div>
</div>

<?php include 'footer.php'; ?>
