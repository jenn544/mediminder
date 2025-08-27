<?php
// protect.php – Session-Guard für geschützte Views
ini_set('session.cookie_httponly', 1);
session_start();

if (empty($_SESSION['user_id'])) {
  // Optional: ursprüngliche Ziel-URL anhängen, damit wir nach Login zurück können
  $target = urlencode($_SERVER['REQUEST_URI'] ?? '/dashboard.php');
  header('Location: /login.html?next=' . $target);
  exit;
}
