<?php
$pageTitle = 'Sign Up';
require_once __DIR__ . '/../includes/db.php';

$redirectTo = safeRedirectPath($_POST['redirect'] ?? $_GET['redirect'] ?? '');
if (isAuthenticated()) redirect($redirectTo !== '' ? $redirectTo : '/index.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = sanitize($_POST['name'] ?? '');
  $email = sanitize($_POST['email'] ?? '');
  $phone = sanitize($_POST['phone'] ?? '');
  $address = sanitize($_POST['address'] ?? '');
  $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
  $confirm = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

  if (!csrfValid($_POST['csrf_token'] ?? '')) {
    $error = 'Your session expired. Please refresh the page and try again.';
  } elseif (empty($name) || empty($email) || empty($password)) {
    $error = 'Please fill in all required fields.';
  } elseif (exceedsLength($name, 100)) {
    $error = 'Full name must be 100 characters or fewer.';
  } elseif (exceedsLength($email, 100)) {
    $error = 'Email address must be 100 characters or fewer.';
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = 'Please enter a valid email address.';
  } elseif (exceedsLength($phone, 20)) {
    $error = 'Phone number must be 20 characters or fewer.';
  } elseif (exceedsLength($address, 500)) {
    $error = 'Delivery address must be 500 characters or fewer.';
  } elseif (strlen($password) < 6) {
    $error = 'Password must be at least 6 characters.';
  } elseif (strlen($password) > 72) {
    $error = 'Password must be 72 characters or fewer.';
  } elseif ($password !== $confirm) {
    $error = 'Passwords do not match.';
  } else {
    $existing = dbQuery("SELECT id FROM users WHERE email = ?", [$email]);
    if ($existing && $existing->num_rows > 0) {
      $error = 'An account with this email already exists.';
    } else {
      $hash = password_hash($password, PASSWORD_DEFAULT);
      $userId = dbInsert("INSERT INTO users (name, email, password, phone, address) VALUES (?, ?, ?, ?, ?)",
        [$name, $email, $hash, $phone, $address]);

      session_regenerate_id(true);
      unset($_SESSION['csrf_token']);
      $_SESSION['user_id'] = $userId;
      $_SESSION['user_name'] = $name;
      $_SESSION['email'] = $email;
      $_SESSION['role'] = 'customer';
      redirect($redirectTo !== '' ? $redirectTo : '/index.php');
    }
  }
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="form-container">
  <h2>Create Account</h2>
  <p class="subtitle">Sign up to order delicious food</p>

  <?php if ($error): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
  <?php endif; ?>

  <form method="POST" action="" data-validate>
    <?php echo csrfField(); ?>
    <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirectTo, ENT_QUOTES, 'UTF-8'); ?>">
    <div class="form-group">
      <label for="name">Full Name</label>
      <input type="text" id="name" name="name" required maxlength="100" placeholder="Your name" value="<?php echo htmlspecialchars(postValue('name')); ?>">
      <div class="error-text">Please enter your name</div>
    </div>
    <div class="form-group">
      <label for="email">Email Address</label>
      <input type="email" id="email" name="email" required maxlength="100" placeholder="your@email.com" value="<?php echo htmlspecialchars(postValue('email')); ?>">
      <div class="error-text">Please enter a valid email</div>
    </div>
    <div class="form-group">
      <label for="phone">Phone (optional)</label>
      <input type="text" id="phone" name="phone" maxlength="20" placeholder="98XXXXXXXX" value="<?php echo htmlspecialchars(postValue('phone')); ?>">
    </div>
    <div class="form-group">
      <label for="address">Delivery Address (optional)</label>
      <input type="text" id="address" name="address" maxlength="500" placeholder="Street, area, city" value="<?php echo htmlspecialchars(postValue('address')); ?>">
    </div>
    <div class="form-group">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" required maxlength="72" placeholder="At least 6 characters">
      <div class="error-text">Password must be at least 6 characters</div>
    </div>
    <div class="form-group">
      <label for="confirm_password">Confirm Password</label>
      <input type="password" id="confirm_password" name="confirm_password" required maxlength="72" placeholder="Repeat your password">
      <div class="error-text">Passwords must match</div>
    </div>
    <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">
      <i class="fas fa-user-plus"></i> Create Account
    </button>
  </form>

  <div class="form-footer">
    Already have an account? <a href="login.php<?php echo $redirectTo !== '' ? '?redirect=' . urlencode($redirectTo) : ''; ?>">Sign In</a>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
