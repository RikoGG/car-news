<?php
// admin/upload_image.php
// AJAX endpoint for uploading images from editor.
// Returns JSON: { path: "/images/xxx.jpg" } or { error: "msg" }

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Invalid method']);
    exit;
}

if (!is_logged_in()) {
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

$csrf = $_POST['csrf_token'] ?? ($_GET['csrf_token'] ?? '');
if (!verify_csrf_token($csrf)) {
    echo json_encode(['error' => 'Invalid CSRF token']);
    exit;
}

if (empty($_FILES['image'])) {
    echo json_encode(['error' => 'No file uploaded']);
    exit;
}

$res = save_uploaded_image($_FILES['image']);
if (isset($res['error'])) {
    echo json_encode(['error' => $res['error']]);
    exit;
}

echo json_encode(['path' => $res['path']]);
exit;
