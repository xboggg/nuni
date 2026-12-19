<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/upload.php';
require_once __DIR__ . '/cors.php';

$db = get_db();
$method = $_SERVER['REQUEST_METHOD'];

function partner_row_to_json(array $row): array {
    return [
        'id' => $row['id'],
        'name' => $row['name'],
        'phone' => array_values(array_filter([$row['phone_1'], $row['phone_2']], fn($p) => $p !== '')),
        'momoPhone' => $row['momo_phone'] !== '' ? $row['momo_phone'] : null,
        'locations' => $row['locations'] !== '' ? explode('|', $row['locations']) : [],
        'region' => $row['region'],
        'roles' => $row['roles'] !== '' ? explode(',', $row['roles']) : [],
        'image' => $row['image_filename'] !== '' ? UPLOAD_URL_BASE . '/' . $row['image_filename'] : null,
    ];
}

if ($method === 'GET') {
    // Logged-in admin requests see real photos always; public (unauthenticated)
    // requests respect the hide_ambassador_photos setting, so old product
    // photos can be pulled from the live site without deleting them.
    $isAdmin = try_auth($db) !== null;
    $hideAmbassadorPhotos = false;
    if (!$isAdmin) {
        $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = 'hide_ambassador_photos'");
        $stmt->execute();
        $settingRow = $stmt->get_result()->fetch_assoc();
        $hideAmbassadorPhotos = $settingRow && $settingRow['setting_value'] === '1';
    }

    $result = $db->query('SELECT * FROM partners WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
    $partners = [];
    while ($row = $result->fetch_assoc()) {
        $partner = partner_row_to_json($row);
        if ($hideAmbassadorPhotos && (in_array('ambassador', $partner['roles']) || in_array('pa', $partner['roles']))) {
            $partner['image'] = null;
        }
        $partners[] = $partner;
    }
    echo json_encode($partners);
    exit;
}

$userId = require_auth($db);

function next_partner_id(mysqli $db): string {
    $result = $db->query("SELECT id FROM partners WHERE id LIKE 'p%'");
    $max = 0;
    while ($row = $result->fetch_assoc()) {
        $num = (int)substr($row['id'], 1);
        if ($num > $max) $max = $num;
    }
    return 'p' . ($max + 1);
}

// Updates-with-photo arrive as POST with _method=PUT (multipart PUT isn't
// reliably supported), so that case must be checked before the plain POST
// (add) handler below, or every edit would be misrouted into creating a
// brand-new partner instead of updating the existing one.
if ($method === 'POST' && ($_POST['_method'] ?? '') !== 'PUT') {
    $name = trim($_POST['name'] ?? '');
    $region = trim($_POST['region'] ?? '');
    if ($name === '' || $region === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Name and region are required']);
        exit;
    }

    $phones = json_decode($_POST['phone'] ?? '[]', true) ?: [];
    $phone1 = $phones[0] ?? '';
    $phone2 = $phones[1] ?? '';
    $momoPhone = trim($_POST['momoPhone'] ?? '');
    $locations = json_decode($_POST['locations'] ?? '[]', true) ?: [];
    $roles = json_decode($_POST['roles'] ?? '[]', true) ?: [];

    $imageFilename = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        try {
            $imageFilename = handle_image_upload('image', 800, 800);
        } catch (RuntimeException $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
            exit;
        }
    }

    $id = next_partner_id($db);
    $maxOrder = $db->query('SELECT COALESCE(MAX(sort_order), 0) AS m FROM partners')->fetch_assoc()['m'];
    $sortOrder = (int)$maxOrder + 1;
    $locationsStr = implode('|', $locations);
    $rolesStr = implode(',', $roles);

    $stmt = $db->prepare('INSERT INTO partners (id, name, phone_1, phone_2, momo_phone, locations, region, roles, image_filename, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('sssssssssi', $id, $name, $phone1, $phone2, $momoPhone, $locationsStr, $region, $rolesStr, $imageFilename, $sortOrder);
    $stmt->execute();

    echo json_encode(['id' => $id]);
    exit;
}

// Browsers/PHP can't send multipart via PUT easily from fetch without extra
// work, so updates-with-photo use POST with _method=PUT; pure field updates
// (no new photo) use a real PUT with JSON body.
if ($method === 'POST' && ($_POST['_method'] ?? '') === 'PUT') {
    $id = trim($_POST['id'] ?? '');
    if ($id === '') {
        http_response_code(400);
        echo json_encode(['error' => 'id required']);
        exit;
    }

    $stmt = $db->prepare('SELECT image_filename FROM partners WHERE id = ?');
    $stmt->bind_param('s', $id);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    if (!$existing) {
        http_response_code(404);
        echo json_encode(['error' => 'Not found']);
        exit;
    }

    $name = trim($_POST['name'] ?? '');
    $region = trim($_POST['region'] ?? '');
    $phones = json_decode($_POST['phone'] ?? '[]', true) ?: [];
    $phone1 = $phones[0] ?? '';
    $phone2 = $phones[1] ?? '';
    $momoPhone = trim($_POST['momoPhone'] ?? '');
    $locations = json_decode($_POST['locations'] ?? '[]', true) ?: [];
    $roles = json_decode($_POST['roles'] ?? '[]', true) ?: [];
    $locationsStr = implode('|', $locations);
    $rolesStr = implode(',', $roles);

    $imageFilename = $existing['image_filename'];
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        try {
            $newFilename = handle_image_upload('image', 800, 800);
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

    $stmt = $db->prepare('UPDATE partners SET name=?, phone_1=?, phone_2=?, momo_phone=?, locations=?, region=?, roles=?, image_filename=? WHERE id=?');
    $stmt->bind_param('sssssssss', $name, $phone1, $phone2, $momoPhone, $locationsStr, $region, $rolesStr, $imageFilename, $id);
    $stmt->execute();

    echo json_encode(['ok' => true]);
    exit;
}

if ($method === 'PUT') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];

    if (isset($body['reorder']) && is_array($body['reorder'])) {
        $stmt = $db->prepare('UPDATE partners SET sort_order = ? WHERE id = ?');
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

    $fields = [];
    $params = [];
    $types = '';
    if (isset($body['name'])) { $fields[] = 'name = ?'; $params[] = $body['name']; $types .= 's'; }
    if (isset($body['region'])) { $fields[] = 'region = ?'; $params[] = $body['region']; $types .= 's'; }
    if (isset($body['phone']) && is_array($body['phone'])) {
        $fields[] = 'phone_1 = ?'; $params[] = $body['phone'][0] ?? ''; $types .= 's';
        $fields[] = 'phone_2 = ?'; $params[] = $body['phone'][1] ?? ''; $types .= 's';
    }
    if (isset($body['momoPhone'])) { $fields[] = 'momo_phone = ?'; $params[] = $body['momoPhone'] ?? ''; $types .= 's'; }
    if (isset($body['locations']) && is_array($body['locations'])) { $fields[] = 'locations = ?'; $params[] = implode('|', $body['locations']); $types .= 's'; }
    if (isset($body['roles']) && is_array($body['roles'])) { $fields[] = 'roles = ?'; $params[] = implode(',', $body['roles']); $types .= 's'; }
    if (isset($body['isActive'])) { $fields[] = 'is_active = ?'; $params[] = $body['isActive'] ? 1 : 0; $types .= 'i'; }

    if (empty($fields)) {
        http_response_code(400);
        echo json_encode(['error' => 'Nothing to update']);
        exit;
    }

    $params[] = $id;
    $types .= 's';
    $sql = 'UPDATE partners SET ' . implode(', ', $fields) . ' WHERE id = ?';
    $stmt = $db->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();

    echo json_encode(['ok' => true]);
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

    $stmt = $db->prepare('SELECT image_filename FROM partners WHERE id = ?');
    $stmt->bind_param('s', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    $stmt = $db->prepare('DELETE FROM partners WHERE id = ?');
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
