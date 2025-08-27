<?php declare(strict_types=1);

ini_set('session.cookie_httponly', '1');
session_start();

// Session-Variablen löschen
$_SESSION = [];

// Session-Cookie gezielt verwerfen
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Session zerstören
session_destroy();

// Sichere JSON-Header
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');

// Optional: CORS nicht nötig bei Same-Origin; falls Proxy/CDN:
header_remove('Pragma');  // alter Header vermeiden
header_remove('Expires');

echo json_encode(['status' => 'success']);
