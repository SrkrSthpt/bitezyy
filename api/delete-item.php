<?php
require_once __DIR__ . '/../includes/db.php';
header('Content-Type: application/json');

if (!isAdmin()) {
  echo json_encode(['success' => false, 'message' => 'Unauthorized']);
  exit;
}

if (!csrfValid(csrfTokenFromRequest())) {
  http_response_code(403);
  echo json_encode(['success' => false, 'message' => 'Invalid security token. Please refresh the page and try again.']);
  exit;
}

$id = (int)($_POST['id'] ?? 0);
$type = sanitize($_POST['type'] ?? '');

if ($id <= 0) {
  echo json_encode(['success' => false, 'message' => 'Invalid item']);
  exit;
}

switch ($type) {
  case 'food':
    dbQuery("DELETE FROM foods WHERE id = ?", [$id]);
    break;

  case 'category':
    $used = dbQuery("SELECT COUNT(*) AS c FROM foods WHERE category_id = ?", [$id]);
    if ($used && (int)$used->fetch_assoc()['c'] > 0) {
      echo json_encode(['success' => false, 'message' => 'Move or delete the foods in this category first']);
      exit;
    }
    dbQuery("DELETE FROM categories WHERE id = ?", [$id]);
    break;

  case 'restaurant':
    $used = dbQuery("SELECT COUNT(*) AS c FROM foods WHERE restaurant_id = ?", [$id]);
    if ($used && (int)$used->fetch_assoc()['c'] > 0) {
      echo json_encode(['success' => false, 'message' => 'Move or delete the foods in this restaurant first']);
      exit;
    }
    dbQuery("DELETE FROM restaurants WHERE id = ?", [$id]);
    break;

  default:
    echo json_encode(['success' => false, 'message' => 'Unknown item type']);
    exit;
}

echo json_encode(['success' => true, 'message' => ucfirst($type) . ' deleted']);
