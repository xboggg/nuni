<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/upload.php';
require_once __DIR__ . '/cors.php';

$db = get_db();
$method = $_SERVER['REQUEST_METHOD'];

function media_row_to_json(array $row): array {
    return [
        'id' => (int)$row['id'],
        'type' => $row['media_type'],
        'src' => UPLOAD_URL_BASE . '/' . $row['filename'],
        'thumbnail' => $row['thumbnail_filename'] !== '' ? UPLOAD_URL_BASE . '/' . $row['thumbnail_filename'] : null,
        'sortOrder' => (int)$row['sort_order'],
        'isActive' => (bool)$row['is_active'],
    ];
}

if ($method === 'GET') {
    $isAdmin = try_auth($db) !== null;
    if ($isAdmin) {
        $result = $db->query('SELECT * FROM testimonial_media ORDER BY sort_order ASC, id ASC');
    } else {
        $result = $db->query('SELECT * FROM testimonial_media WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
    }
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = media_row_to_json($row);
    }
    echo json_encode($rows);
    exit;
}

$userId = require_auth($db);

if ($method === 'POST') {
    $type = $_POST['type'] ?? '';
    if ($type !== 'image' && $type !== 'video') {
        http_response_code(400);
        echo json_encode(['error' => 'type must be image or video']);
        exit;
    }

    try {
        if ($type === 'image') {
            $filename = handle_image_upload('file', 1600, 1600);
            $thumbFilename = '';
        } else {
            $filename = handle_video_upload('file');
            $thumbFilename = '';
            if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
                $thumbFilename = handle_image_upload('thumbnail', 800, 800);
            }
        }
    } catch (RuntimeException $e) {
        http_response_code(400);
        echo json_encode(['error' => $e->getMessage()]);
        exit;
    }

    $maxOrder = $db->query('SELECT COALESCE(MAX(sort_order), 0) AS m FROM testimonial_media')->fetch_assoc()['m'];
    $sortOrder = (int)$maxOrder + 1;

    $stmt = $db->prepare('INSERT INTO testimonial_media (media_type, filename, thumbnail_filename, sort_order) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('sssi', $type, $filename, $thumbFilename, $sortOrder);
    $stmt->execute();

    echo json_encode(['id' => $db->insert_id]);
    exit;
}

if ($method === 'PUT') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];

    if (isset($body['reorder']) && is_array($body['reorder'])) {
        $stmt = $db->prepare('UPDATE testimonial_media SET sort_order = ? WHERE id = ?');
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
        $stmt = $db->prepare('UPDATE testimonial_media SET is_active = ? WHERE id = ?');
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

    $stmt = $db->prepare('SELECT filename, thumbnail_filename FROM testimonial_media WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    $stmt = $db->prepare('DELETE FROM testimonial_media WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();

    if ($row) {
        if ($row['filename'] !== '') delete_image_file($row['filename']);
        if ($row['thumbnail_filename'] !== '') delete_image_file($row['thumbnail_filename']);
    }

    echo json_encode(['ok' => true]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
