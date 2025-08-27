<?php
// api/medikamentenprofil.php
ini_set('session.cookie_httponly', 1);
if (!empty($_SERVER['HTTPS'])) {
  ini_set('session.cookie_secure', 1);
}
session_start();

require_once __DIR__ . '/_headers_api.php';
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../system/config.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$userId = (int)$_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

/**
 * Read request body as array (JSON or x-www-form-urlencoded).
 */
function readInputBody(): array {
    $ct = strtolower($_SERVER['CONTENT_TYPE'] ?? '');

    // JSON
    if (str_contains($ct, 'application/json')) {
        $raw  = file_get_contents('php://input') ?: '';
        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
    }

    // PATCH with x-www-form-urlencoded in body
    $reqMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? '');
    if ($reqMethod === 'PATCH') {
        parse_str(file_get_contents('php://input') ?: '', $data);
        return is_array($data) ? $data : [];
    }

    // Regular POST (form-encoded)
    if ($reqMethod === 'POST') {
        return $_POST ?: [];
    }

    return [];
}

try {
    // ---------- GET: list meds ----------
    if ($method === 'GET') {
        $stmt = $pdo->prepare("
            SELECT
              m.id, m.name, m.dosage, m.frequency, m.time, m.weekday,
              GROUP_CONCAT(l.done_date ORDER BY l.done_date ASC) AS logs
            FROM medications m
            LEFT JOIN medication_logs l ON l.medication_id = m.id
            WHERE m.user_id = :uid
            GROUP BY m.id
            ORDER BY m.time IS NULL, m.time ASC, m.id ASC
        ");
        $stmt->execute([':uid' => $userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$r) {
            $r['weekday'] = ($r['weekday'] === null || $r['weekday'] === '') ? null : (int)$r['weekday'];
            $r['logs']    = $r['logs'] ? explode(',', $r['logs']) : [];
        }

        echo json_encode(['status' => 'success', 'data' => $rows]);
        exit;
    }

    // ---------- POST: create med ----------
    if ($method === 'POST') {
        $data      = readInputBody();
        $name      = trim((string)($data['name']      ?? ''));
        $dosage    = trim((string)($data['dosage']    ?? ''));
        $frequency = trim((string)($data['frequency'] ?? ''));
        $time      = trim((string)($data['time']      ?? ''));
        $weekday   = array_key_exists('weekday', $data) ? $data['weekday'] : null;
        $weekday   = ($weekday === '' || $weekday === null) ? null : (int)$weekday;

        if ($name === '' || $dosage === '' || $frequency === '') {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Alle Felder sind erforderlich']);
            exit;
        }

        $allowed = ['täglich','wöchentlich','monatlich'];
        if (!in_array($frequency, $allowed, true)) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Ungültige Frequenz']);
            exit;
        }

        // Weekly: weekday required; store a harmless time to satisfy NOT NULL schemas
        if ($frequency === 'wöchentlich') {
            if (!is_int($weekday) || $weekday < 0 || $weekday > 6) {
                http_response_code(400);
                echo json_encode(['status' => 'error', 'message' => 'Wochentag (0–6) erforderlich']);
                exit;
            }
            $timeForDb = '00:00:00';   // <— important change (instead of NULL)
        } else {
            // daily/monthly: time required; weekday must be NULL
            if ($time === '') {
                http_response_code(400);
                echo json_encode(['status' => 'error', 'message' => 'Uhrzeit erforderlich']);
                exit;
            }
            $weekday   = null;
            $timeForDb = $time;        // e.g. "14:30"
        }

        $stmt = $pdo->prepare("
            INSERT INTO medications (user_id, name, dosage, frequency, time, weekday)
            VALUES (:uid, :name, :dosage, :freq, :time, :weekday)
        ");

        // explicit binding for reliability
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':name', $name);
        $stmt->bindValue(':dosage', $dosage);
        $stmt->bindValue(':freq', $frequency);
        $stmt->bindValue(':time', $timeForDb); // always a string now
        if ($weekday === null) {
            $stmt->bindValue(':weekday', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(':weekday', $weekday, PDO::PARAM_INT);
        }

        $stmt->execute();

        echo json_encode(['status' => 'success']);
        exit;
    }

    // ---------- PATCH: toggle log ----------
    if ($method === 'PATCH') {
        $input  = readInputBody();
        $action = $input['action'] ?? '';
        $medId  = isset($input['id'])   ? (int)$input['id']   : 0;
        $date   = trim((string)($input['date'] ?? ''));

        if ($action === '' || !$medId || $date === '') {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Bad request']);
            exit;
        }

        if ($action === 'done') {
            $ins = $pdo->prepare("
                INSERT IGNORE INTO medication_logs (medication_id, done_date)
                VALUES (:mid, :dt)
            ");
            $ins->execute([':mid' => $medId, ':dt' => $date]);
        } elseif ($action === 'undo') {
            $del = $pdo->prepare("
                DELETE FROM medication_logs
                WHERE medication_id = :mid AND done_date = :dt
            ");
            $del->execute([':mid' => $medId, ':dt' => $date]);
        } else {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Unknown action']);
            exit;
        }

        echo json_encode(['status' => 'success']);
        exit;
    }

    // ---------- DELETE: remove med ----------
    if ($method === 'DELETE') {
        $medId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if (!$medId) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Missing id']);
            exit;
        }
        $stmt = $pdo->prepare("
            DELETE FROM medications
            WHERE id = :mid AND user_id = :uid
        ");
        $stmt->execute([':mid' => $medId, ':uid' => $userId]);

        echo json_encode(['status' => 'success']);
        exit;
    }

    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Server error']);
    // For debugging only (remove/comment out in production):
    // echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}
