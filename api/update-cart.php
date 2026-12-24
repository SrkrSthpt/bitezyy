<?php
require_once __DIR__ . '/../includes/db.php';
header('Content-Type: application/json');

if (!isAuthenticated()) {
  echo json_encode(['success' => false, 'message' => 'Please login first']);
  exit;
}

if (!csrfValid(csrfTokenFromRequest())) {
  http_response_code(403);
  echo json_encode(['success' => false, 'message' => 'Invalid security token. Please refresh the page and try again.']);
  exit;
}

$foodId = (int)($_POST['food_id'] ?? 0);
$quantity = (int)($_POST['quantity'] ?? 0);

$result = dbQuery("SELECT * FROM foods WHERE id = ? AND is_available = 1", [$foodId]);
$food = $result ? $result->fetch_assoc() : null;

if (!$food) {
  echo json_encode(['success' => false, 'message' => 'Food item not found or unavailable']);
  exit;
}

if ($quantity < 1) {
  unset($_SESSION['cart'][$foodId]);
  $quantity = 0;
} else {
  $quantity = min(MAX_ITEM_QUANTITY, $quantity);
  $_SESSION['cart'][$foodId] = $quantity;
}

echo json_encode([
  'success' => true,
  'item_total' => number_format($food['price'] * $quantity, 2, '.', ''),
  'quantity' => $quantity,
  'count' => cartCount()
]);
