<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/upload.php';
require_once __DIR__ . '/cors.php';

$db = get_db();
$method = $_SERVER['REQUEST_METHOD'];

function row_to_json(array $row): array {
    return [
        'id' => (int)$row['id'],
        'src' => UPLOAD_URL_BASE . '/' . $row['filename'],
        'alt' => $row['alt_text'],
        'category' => $row['category'],
        'sortOrder' => (int)$row['sort_order'],
    ];
}

if ($method === 'GET') {
    // Public: no auth required, only active images, ordered for display.
    $result = $db->query('SELECT * FROM gallery_images WHERE is_active = 1 ORDER BY sort_order ASC, id DESC');
    $images = [];
    while ($row = $result->fetch_assoc()) {
        $images[] = row_to_json($row);
    }
    echo json_encode($images);
    exit;
}

// Every other method requires a logged-in admin.
$userId = require_auth($db);

if ($method === 'POST') {
    $category = trim($_POST['category'] ?? '');
    $alt = trim($_POST['alt'] ?? '');
    if ($category === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Category is required']);
        exit;
    }
    try {
        $filename = handle_image_upload('image');
    } catch (RuntimeException $e) {
        http_response_code(400);
        echo json_encode(['error' => $e->getMessage()]);
        exit;
    }

    // Newest upload goes on top: assign a sort_order lower than the
    // current minimum, since the public GET orders ASC. Manual drag
    // reordering (PUT reorder) is unaffected - it renormalizes every
    // image's sort_order to its own 0-based index on each reorder.
    $minOrder = $db->query('SELECT COALESCE(MIN(sort_order), 0) AS m FROM gallery_images')->fetch_assoc()['m'];
    $sortOrder = (int)$minOrder - 1;

    $stmt = $db->prepare('INSERT INTO gallery_images (filename, alt_text, category, sort_order) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('sssi', $filename, $alt, $category, $sortOrder);
    $stmt->execute();

    echo json_encode(['id' => $db->insert_id, 'src' => UPLOAD_URL_BASE . '/' . $filename]);
    exit;
}

if ($method === 'PUT') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];

    // Reordering: body = { reorder: [id, id, id, ...] } in display order.
    // Checked before the single-item id requirement below, since a reorder
    // request has no top-level id field.
    if (isset($body['reorder']) && is_array($body['reorder'])) {
        $stmt = $db->prepare('UPDATE gallery_images SET sort_order = ? WHERE id = ?');
        foreach ($body['reorder'] as $index => $imgId) {
            $imgId = (int)$imgId;
            $stmt->bind_param('ii', $index, $imgId);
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
    $params = [];
    $types = '';
    if (isset($body['alt'])) { $fields[] = 'alt_text = ?'; $params[] = $body['alt']; $types .= 's'; }
    if (isset($body['category'])) { $fields[] = 'category = ?'; $params[] = $body['category']; $types .= 's'; }
    if (isset($body['isActive'])) { $fields[] = 'is_active = ?'; $params[] = $body['isActive'] ? 1 : 0; $types .= 'i'; }

    if (empty($fields)) {
        http_response_code(400);
        echo json_encode(['error' => 'Nothing to update']);
        exit;
    }

    $params[] = $id;
    $types .= 'i';
    $sql = 'UPDATE gallery_images SET ' . implode(', ', $fields) . ' WHERE id = ?';
    $stmt = $db->prepare($sql);
    $stmt->bind_param($types, ...$params);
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

    $stmt = $db->prepare('SELECT filename FROM gallery_images WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    $stmt = $db->prepare('DELETE FROM gallery_images WHERE id = ?');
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
