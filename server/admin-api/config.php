<?php
// Not web-accessible: nginx has an explicit deny on this filename.
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'ngcosmetics_admin');
define('DB_USER', 'ngcosmetics_admin');
// REDACTED for this public repo - the real value only exists in
// /var/www/ngcosmetics.com.gh/admin-api/config.php on srv 38.242.195.0.
// Never put the live password back here.
define('DB_PASS', 'REDACTED');

define('UPLOAD_DIR', '/var/www/ngcosmetics.com.gh/uploads');
define('UPLOAD_URL_BASE', '/uploads');

function get_db(): mysqli {
    $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($db->connect_errno) {
        http_response_code(500);
        echo json_encode(['error' => 'Database connection failed']);
        exit;
    }
    $db->set_charset('utf8mb4');
    return $db;
}
