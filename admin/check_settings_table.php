<?php
require_once __DIR__ . '/../includes/config.php';

echo "<h2>Проверка таблицы настроек</h2>";

try {
    // Проверяем существование таблицы
    $tableExists = $pdo->query("SHOW TABLES LIKE 'settings'")->rowCount() > 0;
    echo "Таблица settings существует: " . ($tableExists ? "ДА" : "НЕТ") . "<br>";
    
    if ($tableExists) {
        // Показываем структуру таблицы
        $stmt = $pdo->query("DESCRIBE settings");
        echo "<h3>Структура таблицы:</h3>";
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "{$row['Field']} - {$row['Type']}<br>";
        }
        
        // Показываем текущие настройки
        $stmt = $pdo->query("SELECT * FROM settings");
        $settings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<h3>Текущие настройки (" . count($settings) . "):</h3>";
        foreach ($settings as $setting) {
            echo "{$setting['name']} = {$setting['value']}<br>";
        }
    }
} catch (Exception $e) {
    echo "Ошибка: " . $e->getMessage();
}