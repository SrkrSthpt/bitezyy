<?php
require_once __DIR__ . '/../includes/db.php';
header('Content-Type: application/json');

if (!isAuthenticated()) {
  echo json_encode(['success' => false, 'message' => 'Please login first', 'redirect' => SITE_URL . '/pages/login.php']);
  exit;
}

if (!csrfValid(csrfTokenFromRequest())) {
  http_response_code(403);
  echo json_encode(['success' => false, 'message' => 'Invalid security token. Please refresh the page and try again.']);
  exit;
}

$foodId = (int)($_POST['food_id'] ?? 0);
$quantity = min(MAX_ITEM_QUANTITY, max(1, (int)($_POST['quantity'] ?? 1)));

$result = dbQuery("SELECT * FROM foods WHERE id = ? AND is_available = 1", [$foodId]);
$food = $result ? $result->fetch_assoc() : null;

if (!$food) {
  echo json_encode(['success' => false, 'message' => 'Food item not available']);
  exit;
}

if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
$currentQuantity = (int)($_SESSION['cart'][$foodId] ?? 0);
$_SESSION['cart'][$foodId] = min(MAX_ITEM_QUANTITY, $currentQuantity + $quantity);

echo json_encode([
  'success' => true,
  'message' => $food['name'] . ' added to cart',
  'quantity' => $_SESSION['cart'][$foodId],
  'count' => cartCount()
]);
