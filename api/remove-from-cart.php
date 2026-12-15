<?php
require_once __DIR__ . '/../includes/db.php';
header('Content-Type: application/json');

if (!isAuthenticated()) {
  echo json_encode(['success' => false, 'message' => 'Please login first']);
  exit;
}

$foodId = (int)($_POST['food_id'] ?? 0);
unset($_SESSION['cart'][$foodId]);

echo json_encode([
  'success' => true,
  'message' => 'Item removed from cart',
  'count' => cartCount()
]);
