<?php
require_once __DIR__ . '/../includes/db.php';
if (!csrfValid($_GET['token'] ?? '')) redirect('/index.php');

$_SESSION = [];
if (ini_get('session.use_cookies')) {
  $params = session_get_cookie_params();
  setcookie(session_name(), '', [
    'expires'  => time() - 3600,
    'path'     => $params['path'],
    'domain'   => $params['domain'],
    'secure'   => $params['secure'],
    'httponly' => $params['httponly'],
    'samesite' => $params['samesite'] ?? 'Lax',
  ]);
}
session_destroy();
redirect('/index.php');
