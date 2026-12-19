<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/upload.php';
require_once __DIR__ . '/cors.php';

$db = get_db();
$method = $_SERVER['REQUEST_METHOD'];

function hero_row_to_json(array $row, bool $includeInactive): array {
    return [
        'id' => (int)$row['id'],
        'src' => UPLOAD_URL_BASE . '/' . $row['filename'],
        'description' => $row['description'],
        'focalX' => (float)$row['focal_x'],
        'focalY' => (float)$row['focal_y'],
        'sortOrder' => (int)$row['sort_order'],
        'isActive' => (bool)$row['is_active'],
    ];
}

if ($method === 'GET') {
    $isAdmin = try_auth($db) !== null;
    if ($isAdmin) {
        $result = $db->query('SELECT * FROM hero_slides ORDER BY sort_order ASC, id ASC');
    } else {
        $result = $db->query('SELECT * FROM hero_slides WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
    }
    $slides = [];
    while ($row = $result->fetch_assoc()) {
        $slides[] = hero_row_to_json($row, $isAdmin);
    }
    echo json_encode($slides);
    exit;
}

$userId = require_auth($db);

if ($method === 'POST') {
    try {
        // Hero images are shown wide (bg-cover) — crop to the carousel's
        // native aspect ratio so slides never stretch/distort.
        $filename = handle_image_upload('image', 1920, 1280);
    } catch (RuntimeException $e) {
        http_response_code(400);
        echo json_encode(['error' => $e->getMessage()]);
        exit;
    }

    $maxOrder = $db->query('SELECT COALESCE(MAX(sort_order), 0) AS m FROM hero_slides')->fetch_assoc()['m'];
    $sortOrder = (int)$maxOrder + 1;

    $stmt = $db->prepare('INSERT INTO hero_slides (filename, sort_order) VALUES (?, ?)');
    $stmt->bind_param('si', $filename, $sortOrder);
    $stmt->execute();

    $id = $db->insert_id;
    $stmt = $db->prepare('SELECT * FROM hero_slides WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    echo json_encode(hero_row_to_json($row, true));
    exit;
}

if ($method === 'PUT') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];

    if (isset($body['reorder']) && is_array($body['reorder'])) {
        $stmt = $db->prepare('UPDATE hero_slides SET sort_order = ? WHERE id = ?');
        foreach ($body['reorder'] as $index => $slideId) {
            $slideId = (int)$slideId;
            $stmt->bind_param('ii', $index, $slideId);
            $stmt->execute();
        }
        echo json_encode(['ok' => true]);
        exit;
    }

    if (isset($body['id'])) {
        $id = (int)$body['id'];
        $fields = [];
        $types = '';
        $values = [];

        if (array_key_exists('description', $body)) {
            $fields[] = 'description = ?';
            $types .= 's';
            $values[] = (string)$body['description'];
        }
        if (array_key_exists('focalX', $body)) {
            $fields[] = 'focal_x = ?';
            $types .= 'd';
            $values[] = (float)$body['focalX'];
        }
        if (array_key_exists('focalY', $body)) {
            $fields[] = 'focal_y = ?';
            $types .= 'd';
            $values[] = (float)$body['focalY'];
        }
        if (array_key_exists('isActive', $body)) {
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

        $sql = 'UPDATE hero_slides SET ' . implode(', ', $fields) . ' WHERE id = ?';
        $stmt = $db->prepare($sql);
        $stmt->bind_param($types, ...$values);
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

    $stmt = $db->prepare('SELECT filename FROM hero_slides WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    $stmt = $db->prepare('DELETE FROM hero_slides WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();

    if ($row) {
        delete_image_file($row['filename']);
    }

    echo json_encode(['ok' => true]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
