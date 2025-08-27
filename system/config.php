<?php
// configmedi.php
$host = 'z36ijo.myd.infomaniak.com';
$db   = 'z36ijo_MediData';  // Change to your DB name
$user = 'z36ijo_MediData';   // Change to your DB user
$pass = 'ic30%4M?.OyB';       // Change to your DB pass if needed

try {
    $dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass);
    // Optional: Set error mode
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    echo "Database connection error: " . $e->getMessage();
    exit;
}
?>