<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/cors.php';

$db = get_db();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $result = $db->query('SELECT setting_key, setting_value FROM settings');
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[$row['setting_key']] = $row['setting_value'];
    }
    echo json_encode([
        'hideAmbassadorPhotos' => ($rows['hide_ambassador_photos'] ?? '0') === '1',
        'contactWhatsapp' => $rows['contact_whatsapp'] ?? '',
        'contactEmail' => $rows['contact_email'] ?? '',
        'contactLocation' => $rows['contact_location'] ?? '',
        'legalLastUpdated' => $rows['legal_last_updated'] ?? '',
    ]);
    exit;
}

require_auth($db);

if ($method === 'PUT') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];

    $map = [
        'hideAmbassadorPhotos' => ['key' => 'hide_ambassador_photos', 'bool' => true],
        'contactWhatsapp' => ['key' => 'contact_whatsapp', 'bool' => false],
        'contactEmail' => ['key' => 'contact_email', 'bool' => false],
        'contactLocation' => ['key' => 'contact_location', 'bool' => false],
        'legalLastUpdated' => ['key' => 'legal_last_updated', 'bool' => false],
    ];

    $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");

    $updated = false;
    foreach ($map as $field => $cfg) {
        if (!isset($body[$field])) continue;
        $value = $cfg['bool'] ? ($body[$field] ? '1' : '0') : trim((string)$body[$field]);
        $stmt->bind_param('sss', $cfg['key'], $value, $value);
        $stmt->execute();
        $updated = true;
    }

    if (!$updated) {
        http_response_code(400);
        echo json_encode(['error' => 'No recognized fields to update']);
        exit;
    }

    echo json_encode(['ok' => true]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
