<?php
$pageTitle = 'Reset Password';
require_once __DIR__ . '/../includes/db.php';
if (isAuthenticated()) redirect('/index.php');

$tokenRaw = $_POST['token'] ?? $_GET['token'] ?? '';
$token = is_string($tokenRaw) ? trim($tokenRaw) : '';
$reset = null;

if ($token !== '') {
  $result = dbQuery("SELECT pr.*, u.name FROM password_resets pr JOIN users u ON pr.user_id = u.id WHERE pr.token = ? AND pr.expires_at > NOW()", [$token]);
  $reset = $result ? $result->fetch_assoc() : null;
}

$error = '';
$done = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $new = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
  $confirm = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

  if (!csrfValid($_POST['csrf_token'] ?? '')) {
    $error = 'Your session expired. Please refresh the page and try again.';
  } elseif (!$reset) {
    $error = 'This reset link is invalid or has expired.';
  } elseif ($new === '' || $confirm === '') {
    $error = 'Please fill in both password fields.';
  } elseif (strlen($new) < 6) {
    $error = 'Password must be at least 6 characters.';
  } elseif (strlen($new) > 72) {
    $error = 'Password must be 72 characters or fewer.';
  } elseif ($new !== $confirm) {
    $error = 'Passwords do not match.';
  } else {
    $hash = password_hash($new, PASSWORD_DEFAULT);
    dbQuery("UPDATE users SET password = ? WHERE id = ?", [$hash, $reset['user_id']]);
    dbQuery("DELETE FROM password_resets WHERE user_id = ?", [$reset['user_id']]);
    $done = true;
  }
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="form-container">
  <h2>Reset Password</h2>

  <?php if ($done): ?>
    <div class="alert alert-success">
      <i class="fas fa-check-circle"></i> Your password has been reset successfully. You can now sign in with your new password.
    </div>
    <a href="login.php" class="btn btn-primary" style="width:100%;justify-content:center;">
      <i class="fas fa-sign-in-alt"></i> Sign In
    </a>
  <?php elseif (!$reset): ?>
    <div class="alert alert-danger">
      <i class="fas fa-exclamation-circle"></i> This reset link is invalid or has expired. Reset links are valid for 30 minutes.
    </div>
    <a href="forgot-password.php" class="btn btn-primary" style="width:100%;justify-content:center;">
      <i class="fas fa-redo"></i> Request a New Link
    </a>
  <?php else: ?>
    <p class="subtitle">Choose a new password for <?php echo htmlspecialchars($reset['name']); ?></p>

    <?php if ($error): ?>
      <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST" action="" data-validate>
      <?php echo csrfField(); ?>
      <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
      <div class="form-group">
        <label for="new_password">New Password</label>
        <input type="password" id="new_password" name="new_password" required maxlength="72" placeholder="At least 6 characters">
        <div class="error-text">Password must be at least 6 characters</div>
      </div>
      <div class="form-group">
        <label for="confirm_password">Confirm New Password</label>
        <input type="password" id="confirm_password" name="confirm_password" required maxlength="72" placeholder="Repeat your new password">
        <div class="error-text">Passwords must match</div>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">
        <i class="fas fa-key"></i> Reset Password
      </button>
    </form>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
