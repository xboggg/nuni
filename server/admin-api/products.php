<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/upload.php';
require_once __DIR__ . '/cors.php';

$db = get_db();
$method = $_SERVER['REQUEST_METHOD'];

function product_row_to_json(array $row): array {
    return [
        'id' => $row['id'],
        'name' => $row['name'],
        'category' => $row['category'],
        'badge' => $row['badge'] !== '' ? $row['badge'] : null,
        'description' => $row['description'],
        'benefits' => json_decode($row['benefits'], true) ?: [],
        'usage' => $row['usage_text'],
        'ingredients' => json_decode($row['ingredients'], true) ?: [],
        'sizes' => json_decode($row['sizes'], true) ?: [],
        'prices' => json_decode($row['prices'], true) ?: [],
        'image' => $row['image_filename'] !== '' ? UPLOAD_URL_BASE . '/' . $row['image_filename'] : null,
        'sortOrder' => (int)$row['sort_order'],
        'isActive' => (bool)$row['is_active'],
    ];
}

function slugify(string $text): string {
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    return trim($slug, '-');
}

function unique_product_id(mysqli $db, string $name): string {
    $base = slugify($name);
    if ($base === '') $base = 'product';
    $id = $base;
    $i = 2;
    while (true) {
        $stmt = $db->prepare('SELECT id FROM products WHERE id = ?');
        $stmt->bind_param('s', $id);
        $stmt->execute();
        if (!$stmt->get_result()->fetch_assoc()) {
            return $id;
        }
        $id = $base . '-' . $i;
        $i++;
    }
}

if ($method === 'GET') {
    $isAdmin = try_auth($db) !== null;
    if ($isAdmin) {
        $result = $db->query('SELECT * FROM products ORDER BY sort_order ASC, id ASC');
    } else {
        $result = $db->query('SELECT * FROM products WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
    }
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = product_row_to_json($row);
    }
    echo json_encode($products);
    exit;
}

$userId = require_auth($db);

// Updates-with-photo arrive as POST with _method=PUT (multipart PUT isn't
// reliably supported), so that case must be checked before the plain POST
// (add) handler below, or every edit would be misrouted into creating a
// brand-new product instead of updating the existing one.
if ($method === 'POST' && ($_POST['_method'] ?? '') !== 'PUT') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    if ($name === '' || $description === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Name and description are required']);
        exit;
    }

    $category = trim($_POST['category'] ?? '');
    $badge = trim($_POST['badge'] ?? '');
    $usageText = trim($_POST['usage'] ?? '');
    $benefits = json_encode(json_decode($_POST['benefits'] ?? '[]', true) ?: []);
    $ingredients = json_encode(json_decode($_POST['ingredients'] ?? '[]', true) ?: []);
    $sizes = json_encode(json_decode($_POST['sizes'] ?? '[]', true) ?: []);
    $prices = json_encode(json_decode($_POST['prices'] ?? '{}', true) ?: []);

    $imageFilename = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        try {
            $imageFilename = handle_image_upload('image', 1200, 1200);
        } catch (RuntimeException $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
            exit;
        }
    }

    $id = unique_product_id($db, $name);
    $maxOrder = $db->query('SELECT COALESCE(MAX(sort_order), 0) AS m FROM products')->fetch_assoc()['m'];
    $sortOrder = (int)$maxOrder + 1;

    $stmt = $db->prepare('INSERT INTO products (id, name, category, badge, description, benefits, usage_text, ingredients, sizes, prices, image_filename, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('sssssssssssi', $id, $name, $category, $badge, $description, $benefits, $usageText, $ingredients, $sizes, $prices, $imageFilename, $sortOrder);
    $stmt->execute();

    echo json_encode(['id' => $id]);
    exit;
}

if ($method === 'POST' && ($_POST['_method'] ?? '') === 'PUT') {
    $id = trim($_POST['id'] ?? '');
    if ($id === '') {
        http_response_code(400);
        echo json_encode(['error' => 'id required']);
        exit;
    }

    $stmt = $db->prepare('SELECT image_filename FROM products WHERE id = ?');
    $stmt->bind_param('s', $id);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    if (!$existing) {
        http_response_code(404);
        echo json_encode(['error' => 'Not found']);
        exit;
    }

    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $badge = trim($_POST['badge'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $usageText = trim($_POST['usage'] ?? '');
    $benefits = json_encode(json_decode($_POST['benefits'] ?? '[]', true) ?: []);
    $ingredients = json_encode(json_decode($_POST['ingredients'] ?? '[]', true) ?: []);
    $sizes = json_encode(json_decode($_POST['sizes'] ?? '[]', true) ?: []);
    $prices = json_encode(json_decode($_POST['prices'] ?? '{}', true) ?: []);

    $imageFilename = $existing['image_filename'];
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        try {
            $newFilename = handle_image_upload('image', 1200, 1200);
        } catch (RuntimeException $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
            exit;
        }
        if ($imageFilename !== '') {
            delete_image_file($imageFilename);
        }
        $imageFilename = $newFilename;
    }

    $stmt = $db->prepare('UPDATE products SET name=?, category=?, badge=?, description=?, benefits=?, usage_text=?, ingredients=?, sizes=?, prices=?, image_filename=? WHERE id=?');
    $stmt->bind_param('sssssssssss', $name, $category, $badge, $description, $benefits, $usageText, $ingredients, $sizes, $prices, $imageFilename, $id);
    $stmt->execute();

    echo json_encode(['ok' => true]);
    exit;
}

if ($method === 'PUT') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];

    if (isset($body['reorder']) && is_array($body['reorder'])) {
        $stmt = $db->prepare('UPDATE products SET sort_order = ? WHERE id = ?');
        foreach ($body['reorder'] as $index => $pid) {
            $stmt->bind_param('is', $index, $pid);
            $stmt->execute();
        }
        echo json_encode(['ok' => true]);
        exit;
    }

    $id = trim($body['id'] ?? '');
    if ($id === '') {
        http_response_code(400);
        echo json_encode(['error' => 'id required']);
        exit;
    }

    if (isset($body['isActive'])) {
        $stmt = $db->prepare('UPDATE products SET is_active = ? WHERE id = ?');
        $isActive = $body['isActive'] ? 1 : 0;
        $stmt->bind_param('is', $isActive, $id);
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
    $id = trim($query['id'] ?? '');
    if ($id === '') {
        http_response_code(400);
        echo json_encode(['error' => 'id required']);
        exit;
    }

    $stmt = $db->prepare('SELECT image_filename FROM products WHERE id = ?');
    $stmt->bind_param('s', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    $stmt = $db->prepare('DELETE FROM products WHERE id = ?');
    $stmt->bind_param('s', $id);
    $stmt->execute();

    if ($row && $row['image_filename'] !== '') {
        delete_image_file($row['image_filename']);
    }

    echo json_encode(['ok' => true]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
