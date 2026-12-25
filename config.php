<?php
// Keep PHP dates aligned with Nepal time (MySQL on the local XAMPP install
// uses the system timezone, which is Asia/Kathmandu).
date_default_timezone_set('Asia/Kathmandu');
session_start();

function loadEnv($path) {
  if (!file_exists($path)) return;
  $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
  foreach ($lines as $line) {
    $line = trim($line);
    if ($line === '' || $line[0] === '#') continue;
    if (strpos($line, '=') === false) continue;
    list($key, $value) = explode('=', $line, 2);
    $key = trim($key);
    $value = trim($value, " \t\"'");
    if ($key === '') continue;
    putenv("$key=$value");
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
  }
}

loadEnv(__DIR__ . '/.env');

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_USER', getenv('DB_USERNAME') ?: (getenv('DB_USER') ?: 'root'));
define('DB_PASS', getenv('DB_PASSWORD') ?: (getenv('DB_PASS') ?: ''));
define('DB_NAME', getenv('DB_DATABASE') ?: (getenv('DB_NAME') ?: 'bitezyy'));

define('SITE_NAME', getenv('APP_NAME') ?: 'Bitezyy');
define('SITE_URL', getenv('APP_URL') ?: 'http://localhost/bitezyy');

define('CURRENCY', rtrim(getenv('APP_CURRENCY_SYMBOL') ?: 'Rs.') . ' ');
define('DELIVERY_FEE', (float)(getenv('DELIVERY_FEE') ?: 99));
define('MAX_ITEM_QUANTITY', 99);

error_reporting(E_ALL);
ini_set('display_errors', 0);

function sanitize($input) {
  return is_scalar($input) ? trim((string)$input) : '';
}

function exceedsLength($value, $max) {
  $value = (string)$value;
  $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
  return $length > $max;
}

function postValue($key) {
  $value = $_POST[$key] ?? '';
  return is_scalar($value) ? (string)$value : '';
}

function likePattern($input) {
  return '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], (string)$input) . '%';
}

function csrfToken() {
  if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  }
  return $_SESSION['csrf_token'];
}

function csrfField() {
  return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrfTokenFromRequest() {
  return $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
}

function csrfValid($token) {
  return is_string($token) && $token !== '' && hash_equals(csrfToken(), $token);
}

function isAuthenticated() {
  return isset($_SESSION['user_id']);
}

function isAdmin() {
  return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function redirect($path) {
  header('Location: ' . SITE_URL . $path);
  exit();
}

/**
 * Accept only same-site relative paths (e.g. "/pages/cart.php?x=1").
 * Used for the ?redirect= parameter so login/signup can return users
 * to the page they were on before.
 */
function safeRedirectPath($path) {
  if (!is_string($path) || $path === '') return '';
  if ($path[0] !== '/' || str_starts_with($path, '//')) return '';
  if (str_contains($path, '\\') || preg_match('/[\x00-\x1F\x7F]/', $path)) return '';
  return $path;
}

function loginUrl($returnPath = '') {
  $returnPath = safeRedirectPath($returnPath);
  return '/pages/login.php' . ($returnPath !== '' ? '?redirect=' . urlencode($returnPath) : '');
}

/**
 * Gate for admin-only pages.
 * Guests are sent to login (and brought back afterwards); logged-in customers
 * are sent home instead of looping between the login page and the admin page.
 */
function requireAdmin($returnPath = '/index.php') {
  if (!isAuthenticated()) {
    redirect(loginUrl($returnPath));
  }
  if (!isAdmin()) {
    redirect('/index.php');
  }
}

/**
 * Turn a stored asset path (e.g. "assets/images/foods/jhol-momo.jpg") into a
 * full URL. Absolute http(s) URLs keep working for items entered by an admin.
 */
function assetUrl($path) {
  if (preg_match('#^(https?:)?//#i', $path)) return $path;
  return SITE_URL . '/' . ltrim($path, '/');
}

function foodImageUrl($imageUrl) {
  return assetUrl(!empty($imageUrl) ? $imageUrl : 'assets/images/default-food.jpg');
}

function restaurantImageUrl($imageUrl) {
  return assetUrl(!empty($imageUrl) ? $imageUrl : 'assets/images/default-restaurant.jpg');
}

function cartCount() {
  $cart = $_SESSION['cart'] ?? [];
  if (empty($cart)) return 0;

  $ids = array_map('intval', array_keys($cart));
  $placeholders = implode(',', array_fill(0, count($ids), '?'));
  $result = dbQuery("SELECT id FROM foods WHERE is_available = 1 AND id IN ($placeholders)", $ids);

  $count = 0;
  if ($result) {
    while ($row = $result->fetch_assoc()) {
      $count += (int)($cart[(int)$row['id']] ?? 0);
    }
  }
  return $count;
}

function cartItems() {
  $items = [];
  foreach ($_SESSION['cart'] ?? [] as $foodId => $qty) {
    $result = dbQuery("SELECT f.*, r.name AS restaurant_name FROM foods f JOIN restaurants r ON f.restaurant_id = r.id WHERE f.id = ? AND f.is_available = 1", [(int)$foodId]);
    if ($result && $food = $result->fetch_assoc()) {
      $food['quantity'] = (int)$qty;
      $food['subtotal'] = $food['price'] * $qty;
      $items[] = $food;
    }
  }
  return $items;
}

function orderStatusSteps() {
  return [
    'pending'         => ['label' => 'Pending', 'icon' => 'fa-clock'],
    'preparing'       => ['label' => 'Preparing', 'icon' => 'fa-fire'],
    'out_for_delivery'=> ['label' => 'On the Way', 'icon' => 'fa-motorcycle'],
    'delivered'       => ['label' => 'Delivered', 'icon' => 'fa-check-circle']
  ];
}

function orderStatusTransitions() {
  return [
    'pending'          => ['pending', 'preparing', 'cancelled'],
    'preparing'        => ['preparing', 'out_for_delivery', 'cancelled'],
    'out_for_delivery' => ['out_for_delivery', 'delivered', 'cancelled'],
    'delivered'        => ['delivered'],
    'cancelled'        => ['cancelled'],
  ];
}

function statusBadge($status) {
  $map = [
    'pending' => 'primary',
    'preparing' => 'secondary',
    'out_for_delivery' => 'info',
    'delivered' => 'success',
    'cancelled' => 'danger'
  ];
  $class = $map[$status] ?? 'secondary';
  return '<span class="badge badge-' . $class . '">' . htmlspecialchars(ucwords(str_replace('_', ' ', $status))) . '</span>';
}
