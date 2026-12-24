<?php
$pageTitle = 'Forgot Password';
require_once __DIR__ . '/../includes/db.php';
if (isAuthenticated()) redirect('/index.php');

$error = '';
$resetLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = sanitize($_POST['email'] ?? '');

  if (!csrfValid($_POST['csrf_token'] ?? '')) {
    $error = 'Your session expired. Please refresh the page and try again.';
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || exceedsLength($email, 100)) {
    $error = 'Please enter a valid email address.';
  } else {
    $result = dbQuery("SELECT * FROM users WHERE email = ?", [$email]);
    $user = $result ? $result->fetch_assoc() : null;

    if (!$user) {
      $error = 'No account was found with that email address.';
    } else {
      dbQuery("DELETE FROM password_resets WHERE expires_at < NOW()");
      $token = bin2hex(random_bytes(32));
      dbQuery("DELETE FROM password_resets WHERE user_id = ?", [$user['id']]);
      dbInsert("INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))",
        [$user['id'], $token]);
      $resetLink = SITE_URL . '/pages/reset-password.php?token=' . $token;
    }
  }
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="form-container">
  <h2>Forgot Password</h2>
  <p class="subtitle">Enter your account email to reset your password</p>

  <?php if ($error): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
  <?php endif; ?>

  <?php if ($resetLink): ?>
    <div class="alert alert-success">
      <i class="fas fa-check-circle"></i>
      <div>
        <strong>Reset link created.</strong><br>
        Email delivery is not configured in this demo, so use this link to set a new password.
        It expires in 30 minutes.
      </div>
    </div>
    <div class="reset-link-box">
      <a href="<?php echo htmlspecialchars($resetLink); ?>"><?php echo htmlspecialchars($resetLink); ?></a>
    </div>
  <?php endif; ?>

  <form method="POST" action="" data-validate>
    <?php echo csrfField(); ?>
    <div class="form-group">
      <label for="email">Email Address</label>
      <input type="email" id="email" name="email" required maxlength="100" placeholder="your@email.com" value="<?php echo htmlspecialchars(postValue('email')); ?>">
      <div class="error-text">Please enter a valid email</div>
    </div>
    <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">
      <i class="fas fa-paper-plane"></i> Send Reset Link
    </button>
  </form>

  <div class="form-footer">
    Remembered it? <a href="login.php">Back to Sign In</a>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
