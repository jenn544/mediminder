<?php
// api/profile.php
ini_set('session.cookie_httponly', 1);
if (!empty($_SERVER['HTTPS'])) {
  ini_set('session.cookie_secure', 1);
}
session_start();

require_once __DIR__ . '/_headers_api.php';
header('Content-Type: application/json');

require_once __DIR__ . '/../system/config.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$userId = (int)$_SESSION['user_id'];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $stmt = $pdo->prepare("SELECT name, email, birthdate FROM users WHERE id = :id");
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        echo json_encode(['status' => 'success', 'data' => $user]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];

        $name      = trim($data['name'] ?? '');
        $email     = trim($data['email'] ?? '');
        $password  = $data['password'] ?? '';
        $birthdate = trim($data['birthdate'] ?? '');

        if (!$name || !$email) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
            exit;
        }

        if ($password && strlen($password) >= 6) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("
                UPDATE users
                SET name = ?, email = ?, password = ?, birthdate = ?
                WHERE id = ?
            ");
            $stmt->execute([$name, $email, $hash, $birthdate, $userId]);
        } else {
            $stmt = $pdo->prepare("
                UPDATE users
                SET name = ?, email = ?, birthdate = ?
                WHERE id = ?
            ");
            $stmt->execute([$name, $email, $birthdate, $userId]);
        }

        echo json_encode(['status' => 'success']);
        exit;
    }

    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Server error']);
}
