<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/upload.php';
require_once __DIR__ . '/cors.php';

$db = get_db();
$method = $_SERVER['REQUEST_METHOD'];

function about_row_to_json(array $row): array {
    $data = json_decode($row['data'], true) ?: [];
    $data['ceoImage'] = $row['ceo_image_filename'] !== '' ? UPLOAD_URL_BASE . '/' . $row['ceo_image_filename'] : null;
    return $data;
}

if ($method === 'GET') {
    $result = $db->query('SELECT * FROM about_content WHERE id = 1');
    $row = $result->fetch_assoc();
    echo json_encode($row ? about_row_to_json($row) : []);
    exit;
}

$userId = require_auth($db);

if ($method === 'POST' || $method === 'PUT') {
    // Arrives as multipart POST (so it can carry an optional photo) rather
    // than JSON PUT.
    $fields = $_POST['data'] ?? null;
    if ($fields === null) {
        http_response_code(400);
        echo json_encode(['error' => 'data is required']);
        exit;
    }
    $decoded = json_decode($fields, true);
    if (!is_array($decoded)) {
        http_response_code(400);
        echo json_encode(['error' => 'data must be valid JSON']);
        exit;
    }

    $stmt = $db->prepare('SELECT ceo_image_filename FROM about_content WHERE id = 1');
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $ceoImageFilename = $existing['ceo_image_filename'] ?? '';

    if (isset($_FILES['ceoImage']) && $_FILES['ceoImage']['error'] === UPLOAD_ERR_OK) {
        try {
            $newFilename = handle_image_upload('ceoImage', 1200, 1200);
        } catch (RuntimeException $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
            exit;
        }
        if ($ceoImageFilename !== '') {
            delete_image_file($ceoImageFilename);
        }
        $ceoImageFilename = $newFilename;
    }

    $json = json_encode($decoded);
    $stmt = $db->prepare('INSERT INTO about_content (id, data, ceo_image_filename) VALUES (1, ?, ?) ON DUPLICATE KEY UPDATE data = ?, ceo_image_filename = ?');
    $stmt->bind_param('ssss', $json, $ceoImageFilename, $json, $ceoImageFilename);
    $stmt->execute();

    echo json_encode(['ok' => true]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
