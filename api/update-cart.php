<?php
require_once __DIR__ . '/../includes/db.php';
header('Content-Type: application/json');

if (!isAuthenticated()) {
  echo json_encode(['success' => false, 'message' => 'Please login first']);
  exit;
}

$foodId = (int)($_POST['food_id'] ?? 0);
$quantity = (int)($_POST['quantity'] ?? 0);

$result = dbQuery("SELECT * FROM foods WHERE id = ?", [$foodId]);
$food = $result ? $result->fetch_assoc() : null;

if (!$food) {
  echo json_encode(['success' => false, 'message' => 'Food item not found']);
  exit;
}

if ($quantity < 1) {
  unset($_SESSION['cart'][$foodId]);
} else {
  $_SESSION['cart'][$foodId] = $quantity;
}

echo json_encode([
  'success' => true,
  'item_total' => number_format($food['price'] * max(0, $quantity), 2, '.', ''),
  'count' => cartCount()
]);
