<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/cors.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true);
$username = trim($body['username'] ?? '');
$password = $body['password'] ?? '';

if ($username === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Username and password required']);
    exit;
}

$db = get_db();
$stmt = $db->prepare('SELECT id, password_hash FROM admin_users WHERE username = ?');
$stmt->bind_param('s', $username);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user || !password_verify($password, $user['password_hash'])) {
    // Fixed delay to reduce timing-based username enumeration.
    usleep(300000);
    http_response_code(401);
    echo json_encode(['error' => 'Invalid username or password']);
    exit;
}

$token = generate_token();
$stmt = $db->prepare('INSERT INTO admin_sessions (token, user_id, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 7 DAY))');
$stmt->bind_param('si', $token, $user['id']);
$stmt->execute();

echo json_encode(['token' => $token]);
