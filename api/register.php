<?php declare(strict_types=1);
ini_set('session.cookie_httponly', '1');
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../system/config.php'; // stellt $pdo bereit

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['status' => 'error', 'message' => 'Invalid method']);
        exit;
    }

    // Body einlesen (Form-POST oder JSON)
    $contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
    if (str_contains($contentType, 'application/json')) {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
    } else {
        $data = $_POST;
    }

    $email    = trim((string)($data['email'] ?? ''));
    $password = trim((string)($data['password'] ?? ''));
    $vorname  = trim((string)($data['vorname'] ?? ''));
    $nachname = trim((string)($data['nachname'] ?? ''));

    if ($email === '' || $password === '' || $vorname === '' || $nachname === '') {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Alle Felder sind erforderlich']);
        exit;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Ungültige E-Mail']);
        exit;
    }

    // E-Mail schon vorhanden?
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    if ($stmt->fetchColumn()) {
        http_response_code(409);
        echo json_encode(['status' => 'error', 'message' => 'E-Mail bereits vergeben']);
        exit;
    }

    // User + Profil anlegen
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $pdo->beginTransaction();

    $insUser = $pdo->prepare('INSERT INTO users (email, password) VALUES (:email, :pass)');
    $insUser->execute([':email' => $email, ':pass' => $hash]);
    $userId = (int)$pdo->lastInsertId();

    $insProfile = $pdo->prepare('INSERT INTO user_profiles (user_id, firstname, lastname)
                                 VALUES (:uid, :fn, :ln)');
    $insProfile->execute([':uid' => $userId, ':fn' => $vorname, ':ln' => $nachname]);

    $pdo->commit();

    // Optional: direkt einloggen
    $_SESSION['user_id'] = $userId;
    $_SESSION['email']   = $email;

    echo json_encode(['status' => 'success']);
} catch (Throwable $e) {
    if ($pdo?->inTransaction()) { $pdo->rollBack(); }
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Serverfehler']);
}
