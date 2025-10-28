<?php
// includes/config.php
// Database configuration — измените значения под ваш хостинг
$db_host = '46.30.40.99';
$db_name = 'vh6214291_carnews';
$db_user = 'vh6214291_carnews';
$db_pass = 'carnews';
$dsn = "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (PDOException $e) {
    // На проде — логируйте в файл, не показывайте пользователю полный текст ошибки
    die('Database connection failed: ' . htmlspecialchars($e->getMessage()));
}

// Общее поведение времени
date_default_timezone_set('UTC');
