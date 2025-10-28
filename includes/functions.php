<?php
// includes/functions.php

/**
 * Получить все настройки из БД
 */
function get_all_settings($pdo) {
    try {
        $stmt = $pdo->query("SELECT name, value FROM settings");
        $settings = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $settings[$row['name']] = $row['value'];
        }
        return $settings;
    } catch (Exception $e) {
        error_log("Error in get_all_settings: " . $e->getMessage());
        return [];
    }
}

/**
 * Получить конкретную настройку
 */
function get_setting($pdo, $name, $default = null) {
    try {
        $stmt = $pdo->prepare("SELECT value FROM settings WHERE name = ?");
        $stmt->execute([$name]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['value'] : $default;
    } catch (Exception $e) {
        error_log("Error in get_setting: " . $e->getMessage());
        return $default;
    }
}

/**
 * Обновить настройку
 */
function update_setting($pdo, $name, $value) {
    try {
        $stmt = $pdo->prepare("REPLACE INTO settings (name, value) VALUES (?, ?)");
        return $stmt->execute([$name, $value]);
    } catch (Exception $e) {
        error_log("Error in update_setting: " . $e->getMessage());
        return false;
    }
}

/**
 * Получить статьи
 */
function get_articles($pdo, $limit = 12, $offset = 0) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM articles WHERE status = 'published' ORDER BY created_at DESC LIMIT ? OFFSET ?");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->bindValue(2, $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error in get_articles: " . $e->getMessage());
        return [];
    }
}
/**
 * Получить статьи по категории
 */
function get_articles_by_category($pdo, $category, $limit = 12, $offset = 0) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM articles WHERE category = ? AND published = 1 ORDER BY created_at DESC LIMIT ? OFFSET ?");
        $stmt->bindValue(1, $category, PDO::PARAM_STR);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->bindValue(3, $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error in get_articles_by_category: " . $e->getMessage());
        return [];
    }
}

/**
 * Получить статью по ID
 */
function get_article($pdo, $id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM articles WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error in get_article: " . $e->getMessage());
        return null;
    }
}

/**
 * Получить категории
 */
function get_categories($pdo) {
    try {
        $stmt = $pdo->query("SELECT DISTINCT category FROM articles WHERE category IS NOT NULL AND category != ''");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {
        error_log("Error in get_categories: " . $e->getMessage());
        return [];
    }
}

/**
 * Создать сокращенный текст
 */
function auto_excerpt($text, $length = 140) {
    $text = strip_tags($text);
    if (mb_strlen($text) > $length) {
        $text = mb_substr($text, 0, $length);
        $lastSpace = mb_strrpos($text, ' ');
        if ($lastSpace !== false) {
            $text = mb_substr($text, 0, $lastSpace);
        }
        $text .= '...';
    }
    return $text;
}

/**
 * Экранирование вывода
 */
function esc($text) {
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Проверка авторизации
 */
function check_auth() {
    if (empty($_SESSION['user_id'])) {
        header('Location: /admin/index.php');
        exit;
    }
}

/**
 * Редирект с сообщением
 */
function redirect_with_message($url, $message, $type = 'success') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
    header("Location: $url");
    exit;
}

/**
 * Показать flash сообщение
 */
function show_flash_message() {
    if (!empty($_SESSION['flash_message'])) {
        $type = $_SESSION['flash_type'] ?? 'success';
        $message = $_SESSION['flash_message'];
        $class = $type === 'error' ? 'alert-error' : 'alert-success';
        
        echo "<div class=\"alert $class\">" . esc($message) . "</div>";
        
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
    }
}

/**
 * Генерация CSRF токена
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Проверка CSRF токена
 */
function verify_csrf_token($token) {
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

/**
 * Валидация email
 */
function is_valid_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Валидация URL
 */
function is_valid_url($url) {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

/**
 * Загрузка изображения
 */
function upload_image($file, $target_dir, $max_size = 5242880) { // 5MB default
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Ошибка загрузки файла'];
    }
    
    if ($file['size'] > $max_size) {
        return ['success' => false, 'error' => 'Файл слишком большой'];
    }
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    $allowed_types = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    if (!in_array($mime, $allowed_types)) {
        return ['success' => false, 'error' => 'Недопустимый тип файла'];
    }
    
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '.' . $ext;
    $target_path = $target_dir . '/' . $filename;
    
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    }
    
    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        return ['success' => true, 'filename' => $filename, 'path' => $target_path];
    } else {
        return ['success' => false, 'error' => 'Не удалось сохранить файл'];
    }
}

/**
 * Форматирование даты
 */
function format_date($date, $format = 'd.m.Y') {
    return date($format, strtotime($date));
}

/**
 * Получить популярные статьи
 */
function get_popular_articles($pdo, $limit = 5) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM articles WHERE published = 1 ORDER BY views DESC LIMIT ?");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error in get_popular_articles: " . $e->getMessage());
        return [];
    }
}

/**
 * Увеличить счетчик просмотров
 */
function increment_views($pdo, $article_id) {
    try {
        $stmt = $pdo->prepare("UPDATE articles SET views = views + 1 WHERE id = ?");
        return $stmt->execute([$article_id]);
    } catch (Exception $e) {
        error_log("Error in increment_views: " . $e->getMessage());
        return false;
    }
}

/**
 * Поиск статей
 */
function search_articles($pdo, $query, $limit = 12, $offset = 0) {
    try {
        $search_query = "%$query%";
        $stmt = $pdo->prepare("SELECT * FROM articles WHERE published = 1 AND (title LIKE ? OR content LIKE ? OR excerpt LIKE ?) ORDER BY created_at DESC LIMIT ? OFFSET ?");
        $stmt->bindValue(1, $search_query, PDO::PARAM_STR);
        $stmt->bindValue(2, $search_query, PDO::PARAM_STR);
        $stmt->bindValue(3, $search_query, PDO::PARAM_STR);
        $stmt->bindValue(4, $limit, PDO::PARAM_INT);
        $stmt->bindValue(5, $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error in search_articles: " . $e->getMessage());
        return [];
    }
}

/**
 * Получить связанные статьи
 */
function get_related_articles($pdo, $article_id, $category, $limit = 3) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM articles WHERE id != ? AND category = ? AND published = 1 ORDER BY created_at DESC LIMIT ?");
        $stmt->bindValue(1, $article_id, PDO::PARAM_INT);
        $stmt->bindValue(2, $category, PDO::PARAM_STR);
        $stmt->bindValue(3, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error in get_related_articles: " . $e->getMessage());
        return [];
    }
}

/**
 * Создать slug из строки
 */
function create_slug($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    
    if (empty($text)) {
        return 'n-a';
    }
    
    return $text;
}

/**
 * Проверка существования статьи
 */
function article_exists($pdo, $id) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM articles WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetchColumn() > 0;
    } catch (Exception $e) {
        error_log("Error in article_exists: " . $e->getMessage());
        return false;
    }
}

/**
 * Получить количество статей
 */
function get_articles_count($pdo, $category = null) {
    try {
        if ($category) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM articles WHERE category = ? AND published = 1");
            $stmt->execute([$category]);
        } else {
            $stmt = $pdo->query("SELECT COUNT(*) FROM articles WHERE published = 1");
        }
        return $stmt->fetchColumn();
    } catch (Exception $e) {
        error_log("Error in get_articles_count: " . $e->getMessage());
        return 0;
    }
}

/**
 * Получить все уникальные категории из статей + базовые + добавленные вручную
 */
function get_all_categories($pdo) {
    $base_categories = ['News', 'Reviews', 'Guides'];
    
    try {
        // Получаем категории из статей
        $stmt = $pdo->query("SELECT DISTINCT category FROM articles WHERE category IS NOT NULL AND category != '' ORDER BY category");
        $article_categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Объединяем категории из статей и базовые категории
        $all_categories = array_unique(array_merge($base_categories, $article_categories));
        
        // Убираем пустые значения и сортируем
        $all_categories = array_filter($all_categories);
        sort($all_categories);
        
        return $all_categories;
    } catch (Exception $e) {
        error_log("Error in get_all_categories: " . $e->getMessage());
        return $base_categories;
    }
}

/**
 * Логирование действий
 */
function log_action($pdo, $user_id, $action, $details = '') {
    try {
        $stmt = $pdo->prepare("INSERT INTO logs (user_id, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $user_id,
            $action,
            $details,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
        return true;
    } catch (Exception $e) {
        error_log("Error in log_action: " . $e->getMessage());
        return false;
    }
}
?>