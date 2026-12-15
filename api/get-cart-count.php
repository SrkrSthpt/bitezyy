<?php
require_once __DIR__ . '/../includes/db.php';
header('Content-Type: application/json');

echo json_encode(['count' => isAuthenticated() ? cartCount() : 0]);
