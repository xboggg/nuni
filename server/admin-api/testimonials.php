<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/cors.php';

$db = get_db();
$method = $_SERVER['REQUEST_METHOD'];

function testimonial_row_to_json(array $row): array {
    $name = $row['name'];
    $initials = implode('', array_map(fn($part) => mb_substr($part, 0, 1), explode(' ', trim($name))));
    return [
        'id' => (int)$row['id'],
        'name' => $name,
        'initials' => strtoupper($initials),
        'location' => $row['location'],
        'rating' => (int)$row['rating'],
        'text' => $row['review_text'],
        'product' => $row['product'],
        'sortOrder' => (int)$row['sort_order'],
        'isActive' => (bool)$row['is_active'],
    ];
}

if ($method === 'GET') {
    $isAdmin = try_auth($db) !== null;
    if ($isAdmin) {
        $result = $db->query('SELECT * FROM testimonials ORDER BY sort_order ASC, id ASC');
    } else {
        $result = $db->query('SELECT * FROM testimonials WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
    }
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = testimonial_row_to_json($row);
    }
    echo json_encode($rows);
    exit;
}

$userId = require_auth($db);

if ($method === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $name = trim($body['name'] ?? '');
    $text = trim($body['text'] ?? '');
    if ($name === '' || $text === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Name and review text are required']);
        exit;
    }

    $location = trim($body['location'] ?? '');
    $product = trim($body['product'] ?? '');
    $rating = max(1, min(5, (int)($body['rating'] ?? 5)));

    $maxOrder = $db->query('SELECT COALESCE(MAX(sort_order), 0) AS m FROM testimonials')->fetch_assoc()['m'];
    $sortOrder = (int)$maxOrder + 1;

    $stmt = $db->prepare('INSERT INTO testimonials (name, location, rating, review_text, product, sort_order) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('ssissi', $name, $location, $rating, $text, $product, $sortOrder);
    $stmt->execute();

    echo json_encode(['id' => $db->insert_id]);
    exit;
}

if ($method === 'PUT') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];

    if (isset($body['reorder']) && is_array($body['reorder'])) {
        $stmt = $db->prepare('UPDATE testimonials SET sort_order = ? WHERE id = ?');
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
    $params = [];
    $types = '';
    if (isset($body['name'])) { $fields[] = 'name = ?'; $params[] = $body['name']; $types .= 's'; }
    if (isset($body['location'])) { $fields[] = 'location = ?'; $params[] = $body['location']; $types .= 's'; }
    if (isset($body['rating'])) { $fields[] = 'rating = ?'; $params[] = max(1, min(5, (int)$body['rating'])); $types .= 'i'; }
    if (isset($body['text'])) { $fields[] = 'review_text = ?'; $params[] = $body['text']; $types .= 's'; }
    if (isset($body['product'])) { $fields[] = 'product = ?'; $params[] = $body['product']; $types .= 's'; }
    if (isset($body['isActive'])) { $fields[] = 'is_active = ?'; $params[] = $body['isActive'] ? 1 : 0; $types .= 'i'; }

    if (empty($fields)) {
        http_response_code(400);
        echo json_encode(['error' => 'Nothing to update']);
        exit;
    }

    $params[] = $id;
    $types .= 'i';
    $sql = 'UPDATE testimonials SET ' . implode(', ', $fields) . ' WHERE id = ?';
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

    $stmt = $db->prepare('DELETE FROM testimonials WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();

    echo json_encode(['ok' => true]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
