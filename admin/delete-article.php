<?php
// admin/delete-article.php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /admin/dashboard.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$csrf = $_POST['csrf_token'] ?? '';

if (!$id || !verify_csrf_token($csrf)) {
    header('Location: /admin/dashboard.php');
    exit;
}

delete_article($pdo, $id);
header('Location: /admin/dashboard.php');
exit;
