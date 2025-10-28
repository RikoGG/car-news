<?php
// check_db.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/includes/config.php';

echo "<h2>Проверка структуры БД</h2>";

// Проверяем все таблицы
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
echo "<h3>Таблицы в БД:</h3>";
foreach ($tables as $table) {
    echo "- $table<br>";
}

// Проверяем структуру таблицы settings если она есть
if (in_array('settings', $tables)) {
    echo "<h3>Структура таблицы settings:</h3>";
    $columns = $pdo->query("DESCRIBE settings")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $col) {
        echo "{$col['Field']} - {$col['Type']}<br>";
    }
    
    echo "<h3>Данные в settings:</h3>";
    $settings = $pdo->query("SELECT * FROM settings")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($settings as $row) {
        echo print_r($row, true) . "<br>";
    }
}