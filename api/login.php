<?php declare(strict_types=1);
ini_set('session.cookie_httponly', '1');
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../system/config.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['status' => 'error', 'message' => 'Invalid method']);
        exit;
    }

    $contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
    if (str_contains($contentType, 'application/json')) {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
    } else {
        $data = $_POST;
    }

    $email    = trim((string)($data['email'] ?? ''));
    $password = trim((string)($data['password'] ?? ''));

    if ($email === '' || $password === '') {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'E-Mail und Passwort erforderlich']);
        exit;
    }

    $stmt = $pdo->prepare('SELECT id, password FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row || !password_verify($password, $row['password'])) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Login fehlgeschlagen']);
        exit;
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$row['id'];
    $_SESSION['email']   = $email;

    echo json_encode(['status' => 'success']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Serverfehler']);
}
