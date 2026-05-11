<?php
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax');
session_start();

require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/database.php';
require_once __DIR__ . '/../src/helpers.php';

if (!is_dir(INSTANCE_PATH)) {
    mkdir(INSTANCE_PATH, 0755, true);
}
if (!is_dir(UPLOAD_FOLDER)) {
    mkdir(UPLOAD_FOLDER, 0755, true);
}

initDB();

$GLOBALS['db'] = getDB();

$db = $GLOBALS['db'];
$current_user = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $db->prepare('SELECT id, username, created_at FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $current_user = $stmt->fetch(PDO::FETCH_ASSOC);
}
$GLOBALS['current_user'] = $current_user;

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

if ($uri === '/' && $method === 'GET') {
    require __DIR__ . '/../src/controllers/pdfs.php';
    pdfs_index();
} elseif ($uri === '/register' && in_array($method, ['GET', 'POST'], true)) {
    require __DIR__ . '/../src/controllers/auth.php';
    auth_register();
} elseif ($uri === '/login' && in_array($method, ['GET', 'POST'], true)) {
    require __DIR__ . '/../src/controllers/auth.php';
    auth_login();
} elseif ($uri === '/logout' && $method === 'POST') {
    require __DIR__ . '/../src/controllers/auth.php';
    auth_logout();
} elseif ($uri === '/upload' && in_array($method, ['GET', 'POST'], true)) {
    require __DIR__ . '/../src/controllers/pdfs.php';
    pdfs_upload();
} elseif ($uri === '/search' && $method === 'GET') {
    require __DIR__ . '/../src/controllers/pdfs.php';
    pdfs_search();
} elseif (preg_match('#^/pdfs/(\d+)/raw$#', $uri, $matches)) {
    require __DIR__ . '/../src/controllers/pdfs.php';
    pdfs_raw((int)$matches[1]);
} elseif ($uri === '/report' && in_array($method, ['GET', 'POST'], true)) {
    require __DIR__ . '/../src/controllers/report.php';
    report_index();
} else {
    http_response_code(404);
    $title = '404';
    ob_start();
    echo '<h1>404 Not Found</h1>';
    $content = ob_get_clean();
    require __DIR__ . '/../src/views/base.php';
}
