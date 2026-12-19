<?php
require_once __DIR__ . '/config.php';

function require_auth(mysqli $db): int {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    $token = '';
    if (preg_match('/Bearer\s+(\S+)/', $authHeader, $m)) {
        $token = $m[1];
    }
    if ($token === '') {
        http_response_code(401);
        echo json_encode(['error' => 'Not authenticated']);
        exit;
    }
    $stmt = $db->prepare('SELECT user_id FROM admin_sessions WHERE token = ? AND expires_at > NOW()');
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    if (!$row) {
        http_response_code(401);
        echo json_encode(['error' => 'Session expired']);
        exit;
    }
    return (int)$row['user_id'];
}

function generate_token(): string {
    return bin2hex(random_bytes(32));
}

// Like require_auth, but returns null instead of exiting when there's no
// valid session, for endpoints that serve both public and admin callers.
function try_auth(mysqli $db): ?int {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    $token = '';
    if (preg_match('/Bearer\s+(\S+)/', $authHeader, $m)) {
        $token = $m[1];
    }
    if ($token === '') {
        return null;
    }
    $stmt = $db->prepare('SELECT user_id FROM admin_sessions WHERE token = ? AND expires_at > NOW()');
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row ? (int)$row['user_id'] : null;
}
