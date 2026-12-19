<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/upload.php';
require_once __DIR__ . '/cors.php';

$db = get_db();
$method = $_SERVER['REQUEST_METHOD'];

function community_video_row_to_json(array $row): array {
    return [
        'id' => (int)$row['id'],
        'src' => UPLOAD_URL_BASE . '/' . $row['filename'],
        'title' => $row['title'],
        'sortOrder' => (int)$row['sort_order'],
        'isActive' => (bool)$row['is_active'],
    ];
}

if ($method === 'GET') {
    $isAdmin = try_auth($db) !== null;
    if ($isAdmin) {
        $result = $db->query('SELECT * FROM community_videos ORDER BY sort_order ASC, id ASC');
    } else {
        $result = $db->query('SELECT * FROM community_videos WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
    }
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = community_video_row_to_json($row);
    }
    echo json_encode($rows);
    exit;
}

$userId = require_auth($db);

if ($method === 'POST') {
    $title = trim($_POST['title'] ?? '');

    try {
        $filename = handle_video_upload('file');
    } catch (RuntimeException $e) {
        http_response_code(400);
        echo json_encode(['error' => $e->getMessage()]);
        exit;
    }

    $maxOrder = $db->query('SELECT COALESCE(MAX(sort_order), 0) AS m FROM community_videos')->fetch_assoc()['m'];
    $sortOrder = (int)$maxOrder + 1;

    $stmt = $db->prepare('INSERT INTO community_videos (filename, title, sort_order) VALUES (?, ?, ?)');
    $stmt->bind_param('ssi', $filename, $title, $sortOrder);
    $stmt->execute();

    echo json_encode(['id' => $db->insert_id]);
    exit;
}

if ($method === 'PUT') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];

    if (isset($body['reorder']) && is_array($body['reorder'])) {
        $stmt = $db->prepare('UPDATE community_videos SET sort_order = ? WHERE id = ?');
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

    $fields = [];
    $types = '';
    $values = [];

    if (isset($body['title'])) {
        $fields[] = 'title = ?';
        $types .= 's';
        $values[] = trim($body['title']);
    }
    if (isset($body['isActive'])) {
        $fields[] = 'is_active = ?';
        $types .= 'i';
        $values[] = $body['isActive'] ? 1 : 0;
    }

    if (empty($fields)) {
        http_response_code(400);
        echo json_encode(['error' => 'Nothing to update']);
        exit;
    }

    $types .= 'i';
    $values[] = $id;

    $stmt = $db->prepare('UPDATE community_videos SET ' . implode(', ', $fields) . ' WHERE id = ?');
    $stmt->bind_param($types, ...$values);
    $stmt->execute();

    echo json_encode(['ok' => true]);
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

    $stmt = $db->prepare('SELECT filename FROM community_videos WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    $stmt = $db->prepare('DELETE FROM community_videos WHERE id = ?');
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
