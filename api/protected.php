<?php
ini_set('session.cookie_httponly', 1);
session_start();

require_once __DIR__ . '/_headers.php';

header('Content-Type: application/json'); 
declare(strict_types=1);

ini_set('session.cookie_httponly', '1');
if (!empty($_SERVER['HTTPS'])) { ini_set('session.cookie_secure', '1'); }
session_start();
header('Content-Type: application/json; charset=utf-8');

echo json_encode([
  'status' => 'ok',
  'logged_in' => isset($_SESSION['user_id']),
  'user_id' => $_SESSION['user_id'] ?? null,
  'email' => $_SESSION['email'] ?? null
]);
