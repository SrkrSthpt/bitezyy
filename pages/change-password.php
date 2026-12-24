<?php
$pageTitle = 'Change Password';
require_once __DIR__ . '/../includes/db.php';
if (!isAuthenticated()) redirect(loginUrl('/pages/change-password.php'));

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $current = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
  $new = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
  $confirm = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

  $result = dbQuery("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);
  $user = $result ? $result->fetch_assoc() : null;

  if (!csrfValid($_POST['csrf_token'] ?? '')) {
    $error = 'Your session expired. Please refresh the page and try again.';
  } elseif (!$user) {
    $error = 'User account not found.';
  } elseif ($current === '' || $new === '' || $confirm === '') {
    $error = 'Please fill in all fields.';
  } elseif (!password_verify($current, $user['password'])) {
    $error = 'Your current password is incorrect.';
  } elseif (strlen($new) < 6) {
    $error = 'New password must be at least 6 characters.';
  } elseif (strlen($new) > 72) {
    $error = 'New password must be 72 characters or fewer.';
  } elseif ($new !== $confirm) {
    $error = 'New passwords do not match.';
  } elseif ($new === $current) {
    $error = 'New password must be different from your current password.';
  } else {
    $hash = password_hash($new, PASSWORD_DEFAULT);
    dbQuery("UPDATE users SET password = ? WHERE id = ?", [$hash, $_SESSION['user_id']]);
    $success = 'Your password has been changed successfully.';
  }
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="form-container">
  <h2>Change Password</h2>
  <p class="subtitle">Update the password for <?php echo htmlspecialchars($_SESSION['user_name']); ?></p>

  <?php if ($success): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
  <?php endif; ?>

  <form method="POST" action="" data-validate>
    <?php echo csrfField(); ?>
    <div class="form-group">
      <label for="current_password">Current Password</label>
      <input type="password" id="current_password" name="current_password" required maxlength="72" placeholder="Enter your current password">
      <div class="error-text">Please enter your current password</div>
    </div>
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
      <i class="fas fa-key"></i> Update Password
    </button>
  </form>

  <div class="form-footer">
    <a href="<?php echo SITE_URL; ?>/pages/orders.php">Back to My Orders</a>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
