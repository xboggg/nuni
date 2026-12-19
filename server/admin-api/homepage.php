<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/upload.php';
require_once __DIR__ . '/cors.php';

$db = get_db();
$method = $_SERVER['REQUEST_METHOD'];

const VALID_SECTIONS = ['hero', 'about', 'videoCarousel', 'stats', 'howItWorks', 'ingredients', 'partners'];
const INGREDIENT_IMAGE_FIELDS = ['shea' => 'sheaImage', 'cocoa' => 'cocoaImage', 'charcoal' => 'charcoalImage'];

if ($method === 'GET') {
    $section = $_GET['section'] ?? null;

    if ($section !== null) {
        if (!in_array($section, VALID_SECTIONS, true)) {
            http_response_code(400);
            echo json_encode(['error' => 'Unknown section']);
            exit;
        }
        $stmt = $db->prepare('SELECT data FROM homepage_content WHERE section_key = ?');
        $stmt->bind_param('s', $section);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        echo json_encode($row ? json_decode($row['data'], true) : new stdClass());
        exit;
    }

    // No ?section= given: return every section in one response, keyed by section_key.
    $result = $db->query('SELECT section_key, data FROM homepage_content');
    $all = [];
    while ($row = $result->fetch_assoc()) {
        $all[$row['section_key']] = json_decode($row['data'], true);
    }
    echo json_encode($all);
    exit;
}

$userId = require_auth($db);

if ($method === 'POST' || $method === 'PUT') {
    // Arrives as multipart POST (so ingredients/partners can carry optional
    // photos) rather than JSON PUT, same convention as about.php.
    $section = $_POST['section'] ?? null;
    if ($section === null || !in_array($section, VALID_SECTIONS, true)) {
        http_response_code(400);
        echo json_encode(['error' => 'A valid section is required']);
        exit;
    }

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

    if ($section === 'ingredients') {
        $stmt = $db->prepare('SELECT data FROM homepage_content WHERE section_key = ?');
        $stmt->bind_param('s', $section);
        $stmt->execute();
        $existingRow = $stmt->get_result()->fetch_assoc();
        $existing = $existingRow ? json_decode($existingRow['data'], true) : [];
        $images = $existing['images'] ?? ['shea' => '', 'cocoa' => '', 'charcoal' => ''];

        foreach (INGREDIENT_IMAGE_FIELDS as $ingredientKey => $fieldName) {
            if (isset($_FILES[$fieldName]) && $_FILES[$fieldName]['error'] === UPLOAD_ERR_OK) {
                try {
                    $newFilename = handle_image_upload($fieldName, 1600, 1600);
                } catch (RuntimeException $e) {
                    http_response_code(400);
                    echo json_encode(['error' => $e->getMessage()]);
                    exit;
                }
                $oldFilename = $images[$ingredientKey] ?? '';
                if ($oldFilename !== '') {
                    delete_image_file($oldFilename);
                }
                $images[$ingredientKey] = $newFilename;
            }
        }
        $decoded['images'] = $images;
    }

    if ($section === 'partners') {
        $stmt = $db->prepare('SELECT data FROM homepage_content WHERE section_key = ?');
        $stmt->bind_param('s', $section);
        $stmt->execute();
        $existingRow = $stmt->get_result()->fetch_assoc();
        $existing = $existingRow ? json_decode($existingRow['data'], true) : [];
        $imageFilename = $existing['imageFilename'] ?? '';

        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            try {
                $newFilename = handle_image_upload('image', 1600, 1600);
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
        $decoded['imageFilename'] = $imageFilename;
    }

    $json = json_encode($decoded);
    $stmt = $db->prepare('INSERT INTO homepage_content (section_key, data) VALUES (?, ?) ON DUPLICATE KEY UPDATE data = ?');
    $stmt->bind_param('sss', $section, $json, $json);
    $stmt->execute();

    echo json_encode(['ok' => true]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
