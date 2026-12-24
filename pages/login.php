<?php
$pageTitle = 'Login';
require_once __DIR__ . '/../includes/db.php';

$redirectTo = safeRedirectPath($_POST['redirect'] ?? $_GET['redirect'] ?? '');
if (isAuthenticated()) redirect($redirectTo !== '' ? $redirectTo : '/index.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = sanitize($_POST['email'] ?? '');
  $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

  if (!csrfValid($_POST['csrf_token'] ?? '')) {
    $error = 'Your session expired. Please refresh the page and try again.';
  } elseif (!empty($email) && !empty($password)) {
    $result = dbQuery("SELECT * FROM users WHERE email = ?", [$email]);
    if ($result && $user = $result->fetch_assoc()) {
      if (password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        unset($_SESSION['csrf_token']);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        redirect($redirectTo !== '' ? $redirectTo : ($user['role'] === 'admin' ? '/admin/index.php' : '/index.php'));
      }
    }
    $error = 'Invalid email or password.';
  } else {
    $error = 'Please fill in all fields.';
  }
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="form-container">
  <h2>Welcome Back</h2>
  <p class="subtitle">Sign in to continue ordering</p>

  <?php if ($error): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
  <?php endif; ?>

  <form method="POST" action="" data-validate>
    <?php echo csrfField(); ?>
    <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirectTo, ENT_QUOTES, 'UTF-8'); ?>">
    <div class="form-group">
      <label for="email">Email Address</label>
      <input type="email" id="email" name="email" required maxlength="100" placeholder="your@email.com">
      <div class="error-text">Please enter a valid email</div>
    </div>
    <div class="form-group">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" required maxlength="72" placeholder="Enter your password">
      <div class="error-text">Password must be at least 6 characters</div>
    </div>
    <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">
      <i class="fas fa-sign-in-alt"></i> Sign In
    </button>
  </form>

  <div class="form-footer">
    Don't have an account? <a href="signup.php<?php echo $redirectTo !== '' ? '?redirect=' . urlencode($redirectTo) : ''; ?>">Sign Up</a>
  </div>
  <div class="form-footer" style="padding-top:0;">
    <a href="forgot-password.php">Forgot your password?</a>
  </div>
  <div class="demo-login">
    <p><strong>Demo accounts</strong> (password: <code>password</code>)</p>
    <p>Customer: customer@bitezyy.com</p>
    <p>Admin: admin@bitezyy.com</p>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
