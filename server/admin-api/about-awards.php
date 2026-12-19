<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/upload.php';
require_once __DIR__ . '/cors.php';

$db = get_db();
$method = $_SERVER['REQUEST_METHOD'];

function award_row_to_json(array $row): array {
    return [
        'id' => (int)$row['id'],
        'src' => UPLOAD_URL_BASE . '/' . $row['filename'],
        'sortOrder' => (int)$row['sort_order'],
        'isActive' => (bool)$row['is_active'],
    ];
}

if ($method === 'GET') {
    $isAdmin = try_auth($db) !== null;
    if ($isAdmin) {
        $result = $db->query('SELECT * FROM about_award_media ORDER BY sort_order ASC, id ASC');
    } else {
        $result = $db->query('SELECT * FROM about_award_media WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
    }
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = award_row_to_json($row);
    }
    echo json_encode($rows);
    exit;
}

$userId = require_auth($db);

if ($method === 'POST') {
    try {
        $filename = handle_image_upload('file', 1600, 1600);
    } catch (RuntimeException $e) {
        http_response_code(400);
        echo json_encode(['error' => $e->getMessage()]);
        exit;
    }

    $maxOrder = $db->query('SELECT COALESCE(MAX(sort_order), 0) AS m FROM about_award_media')->fetch_assoc()['m'];
    $sortOrder = (int)$maxOrder + 1;

    $stmt = $db->prepare('INSERT INTO about_award_media (filename, sort_order) VALUES (?, ?)');
    $stmt->bind_param('si', $filename, $sortOrder);
    $stmt->execute();

    echo json_encode(['id' => $db->insert_id]);
    exit;
}

if ($method === 'PUT') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];

    if (isset($body['reorder']) && is_array($body['reorder'])) {
        $stmt = $db->prepare('UPDATE about_award_media SET sort_order = ? WHERE id = ?');
        foreach ($body['reorder'] as $index => $id) {
            $id = (int)$id;
            $stmt->bind_param('ii', $index, $id);
            $stmt->execute();
        }
        echo json_encode(['ok' => true]);
        exit;
    }

    $id = (int)($body['id'] ?? 0);
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['error' => 'id required']);
        exit;
    }

    if (isset($body['isActive'])) {
        $stmt = $db->prepare('UPDATE about_award_media SET is_active = ? WHERE id = ?');
        $isActive = $body['isActive'] ? 1 : 0;
        $stmt->bind_param('ii', $isActive, $id);
        $stmt->execute();
        echo json_encode(['ok' => true]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['error' => 'Nothing to update']);
    exit;
}

if ($method === 'DELETE') {
    parse_str($_SERVER['QUERY_STRING'] ?? '', $query);
    $id = (int)($query['id'] ?? 0);
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['error' => 'id required']);
        exit;
    }

    $stmt = $db->prepare('SELECT filename FROM about_award_media WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    $stmt = $db->prepare('DELETE FROM about_award_media WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();

    if ($row && $row['filename'] !== '') {
        delete_image_file($row['filename']);
    }

    echo json_encode(['ok' => true]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
