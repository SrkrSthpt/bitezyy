<?php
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

error_reporting(E_ALL);
ini_set('display_errors', 0);

function sanitize($input) {
  return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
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

function cartCount() {
  $count = 0;
  foreach ($_SESSION['cart'] ?? [] as $qty) {
    $count += (int)$qty;
  }
  return $count;
}

function cartItems() {
  $items = [];
  foreach ($_SESSION['cart'] ?? [] as $foodId => $qty) {
    $result = dbQuery("SELECT f.*, r.name AS restaurant_name FROM foods f JOIN restaurants r ON f.restaurant_id = r.id WHERE f.id = ?", [(int)$foodId]);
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
