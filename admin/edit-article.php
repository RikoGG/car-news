<?php
// admin/edit-article.php

session_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Проверка авторизации
if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// CSRF токен
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Получаем id статьи
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: articles.php');
    exit;
}

// Подготовим переменные
$errors = [];
$success = null;

// Получаем статью
try {
    $stmt = $pdo->prepare("SELECT * FROM articles WHERE id = ?");
    $stmt->execute([$id]);
    $article = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    die('DB error: ' . htmlspecialchars($e->getMessage()));
}

if (!$article) {
    http_response_code(404);
    echo "<!doctype html><html><head><meta charset='utf-8'><title>Not found</title></head><body style='background:#0b0b0c;color:#fff;font-family:system-ui,Arial,sans-serif;display:flex;align-items:center;justify-content:center;height:100vh;'><div style='text-align:center;max-width:600px'><h1 style='color:#fff'>Article not found</h1><p style='color:#bbb'>The article you're trying to edit does not exist.</p><p><a href='articles.php' style='color:#c2185b'>Back to articles</a></p></div></body></html>";
    exit;
}

// Получаем все категории
$existing_categories = get_all_categories($pdo);

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $content = $_POST['content'] ?? '';
        $excerpt = trim($_POST['excerpt'] ?? '');
        $status = in_array($_POST['status'] ?? '', ['published','draft']) ? $_POST['status'] : 'published';
        $image_url_input = trim($_POST['image_url'] ?? '');

        if ($title === '' || trim(strip_tags($content)) === '') {
            $errors[] = 'Title and content are required.';
        }
        if (empty($category)) {
            $errors[] = 'Category is required.';
        }

        // Обработка изображения - приоритет у загруженного файла, затем URL
        $image_url = $article['image_url'] ?? null;
        
        // Сначала проверяем загрузку файла
        if (isset($_FILES['image']) && !empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $f = $_FILES['image'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $f['tmp_name']);
            finfo_close($finfo);
            $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
            if (!in_array($mime, $allowed)) {
                $errors[] = 'Uploaded file must be an image (jpg, png, gif, webp).';
            } else {
                $ext = pathinfo($f['name'], PATHINFO_EXTENSION);
                $safeName = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                $uploadDir = __DIR__ . '/../uploads/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                $dest = $uploadDir . $safeName;
                if (!move_uploaded_file($f['tmp_name'], $dest)) {
                    $errors[] = 'Failed to move uploaded file.';
                } else {
                    $image_url = '/uploads/' . $safeName;
                }
            }
        }
        // Если файл не загружен, но указан URL
        elseif (!empty($image_url_input)) {
            if (filter_var($image_url_input, FILTER_VALIDATE_URL)) {
                $image_url = $image_url_input;
            } else {
                $errors[] = 'Invalid image URL.';
            }
        }

        // Если ошибок нет — обновляем
        if (empty($errors)) {
            try {
                $update = $pdo->prepare("UPDATE articles SET title=?, category=?, content=?, excerpt=?, image_url=?, status=?, updated_at=NOW() WHERE id=?");
                $update->execute([$title, $category, $content, $excerpt, $image_url, $status, $id]);
                $success = 'Article updated successfully.';
                // Обновим локальные данные
                $article['title'] = $title;
                $article['category'] = $category;
                $article['content'] = $content;
                $article['excerpt'] = $excerpt;
                $article['image_url'] = $image_url;
                $article['status'] = $status;
            } catch (Exception $e) {
                $errors[] = 'DB error: ' . $e->getMessage();
            }
        }
    }
}

// Получаем настройки для отображения в шапке
$site_logo = get_setting($pdo, 'site_logo') ?: '/images/default-logo.png';
$site_title = get_setting($pdo, 'site_title') ?: 'AutoWorld';

$csrf = $_SESSION['csrf_token'];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Edit Article — <?= htmlspecialchars($site_title) ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="/css/style.css">
  <style>
    :root {
        --panel: #121214;
        --accent: #c2185b;
        --accent-dark: #9b1746;
        --text: #eaeaea;
        --muted: #9a9a9a;
        --input-bg: #0f0f10;
        --success-bg: #1a2f1a;
        --success-text: #90ee90;
        --error-bg: #2b131a;
        --error-text: #ffb8b8;
    }

    body {
        margin: 0;
        background: linear-gradient(180deg, #070708, #050506);
        color: var(--text);
        font-family: system-ui, Arial, sans-serif;
    }

    .admin-container {
        display: flex;
        min-height: 100vh;
    }

    .admin-main {
        margin-left: 250px;
        padding: 30px;
        flex: 1;
        transition: margin-left 0.18s;
    }

    @media (max-width: 900px) {
        .admin-main {
            margin-left: 0;
            padding: 20px;
        }
    }

    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 1px solid rgba(255,255,255,0.1);
    }

    .page-title {
        margin: 0;
        color: var(--text);
        font-size: 28px;
        font-weight: 700;
    }

    .btn {
        background: linear-gradient(180deg, var(--accent), var(--accent-dark));
        color: white;
        border: none;
        padding: 12px 24px;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: opacity 0.2s;
    }

    .btn:hover {
        opacity: 0.9;
    }

    .btn-secondary {
        background: transparent;
        border: 1px solid rgba(255,255,255,0.1);
        color: var(--muted);
    }

    .alert {
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 25px;
        border-left: 4px solid;
    }

    .alert-success {
        background: var(--success-bg);
        color: var(--success-text);
        border-left-color: #4CAF50;
    }

    .alert-error {
        background: var(--error-bg);
        color: var(--error-text);
        border-left-color: #f44336;
    }

    .form-card {
        background: var(--panel);
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 8px 40px rgba(0,0,0,0.6);
        max-width: 900px;
    }

    .form-group {
        margin-bottom: 25px;
    }

    label {
        display: block;
        margin-bottom: 8px;
        color: var(--muted);
        font-weight: 600;
        font-size: 14px;
    }

    .required::after {
        content: " *";
        color: var(--accent);
    }

    input[type="text"],
    input[type="url"],
    select,
    textarea {
        width: 100%;
        padding: 12px 15px;
        border: 1px solid rgba(255,255,255,0.1);
        background: var(--input-bg);
        color: var(--text);
        border-radius: 8px;
        font-size: 15px;
        transition: border-color 0.2s;
    }

    input[type="text"]:focus,
    input[type="url"]:focus,
    select:focus,
    textarea:focus {
        outline: none;
        border-color: var(--accent);
    }

    textarea {
        min-height: 200px;
        resize: vertical;
        font-family: inherit;
    }

    .image-options {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 20px;
    }

    @media (max-width: 768px) {
        .image-options {
            grid-template-columns: 1fr;
        }
    }

    .image-option {
        background: rgba(255,255,255,0.05);
        padding: 20px;
        border-radius: 8px;
        border: 1px solid rgba(255,255,255,0.1);
    }

    .image-option-title {
        font-size: 16px;
        font-weight: 600;
        margin-bottom: 15px;
        color: var(--text);
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .file-upload {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .file-input {
        display: none;
    }

    .file-label {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 12px 20px;
        background: linear-gradient(180deg, var(--accent), var(--accent-dark));
        color: white;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 600;
        transition: opacity 0.2s;
        max-width: fit-content;
    }

    .file-label:hover {
        opacity: 0.9;
    }

    .file-name {
        color: var(--muted);
        font-size: 14px;
        margin-top: 5px;
    }

    .current-image {
        margin-bottom: 20px;
        padding: 20px;
        background: rgba(255,255,255,0.05);
        border-radius: 8px;
        border: 1px solid rgba(255,255,255,0.1);
    }

    .current-image img {
        max-width: 100%;
        max-height: 200px;
        border-radius: 8px;
        margin-top: 10px;
    }

    .form-actions {
        display: flex;
        gap: 15px;
        margin-top: 30px;
        padding-top: 20px;
        border-top: 1px solid rgba(255,255,255,0.1);
    }

    .char-count {
        text-align: right;
        color: var(--muted);
        font-size: 12px;
        margin-top: 5px;
    }

    .option-note {
        color: var(--muted);
        font-size: 13px;
        margin-top: 8px;
        font-style: italic;
    }
  </style>
  <!-- TinyMCE -->
  <script src="https://cdn.tiny.cloud/1/no-api-key/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
</head>
<body>
  <div class="admin-container">
    <?php include __DIR__ . '/parts/admin_sidebar.php'; ?>

    <main class="admin-main">
      <div class="page-header">
        <h1 class="page-title">Edit Article</h1>
        <a href="articles.php" class="btn btn-secondary">← Back to Articles</a>
      </div>

      <div class="form-card">
        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $e) echo '<div>'.htmlspecialchars($e).'</div>'; ?>
            </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" id="articleForm">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

          <div class="form-group">
            <label for="title" class="required">Title</label>
            <input id="title" name="title" type="text" value="<?= htmlspecialchars($article['title'] ?? '') ?>" required>
            <div class="char-count" id="titleCount"><?= strlen($article['title'] ?? '') ?>/120 characters</div>
          </div>

          <div class="form-group">
            <label for="category" class="required">Category</label>
            <select id="category" name="category" required>
                <option value="">Select a category</option>
                <?php foreach ($existing_categories as $cat): ?>
                    <option value="<?= htmlspecialchars($cat) ?>" <?= (($article['category'] ?? '') == $cat) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat) ?>
                    </option>
                <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="excerpt">Excerpt</label>
            <textarea id="excerpt" name="excerpt"><?= htmlspecialchars($article['excerpt'] ?? '') ?></textarea>
          </div>

          <div class="form-group">
            <label>Featured Image</label>
            
            <?php if (!empty($article['image_url'])): ?>
            <div class="current-image">
                <div class="image-option-title">📷 Current Image</div>
                <img src="<?= htmlspecialchars($article['image_url']) ?>" alt="Current article image" onerror="this.style.display='none'">
                <div style="color: var(--muted); font-size: 13px; margin-top: 8px;">
                    Current image: <?= htmlspecialchars($article['image_url']) ?>
                </div>
            </div>
            <?php endif; ?>

            <div class="image-options">
                <div class="image-option">
                    <div class="image-option-title">📁 Upload New Image</div>
                    <div class="file-upload">
                        <input type="file" id="image" name="image" class="file-input" accept="image/*">
                        <label for="image" class="file-label">
                            Choose Image File
                        </label>
                        <div class="file-name" id="fileName">No file chosen</div>
                    </div>
                    <div class="option-note">Recommended: 1200×630px (JPG, PNG, GIF, WEBP)</div>
                </div>
                
                <div class="image-option">
                    <div class="image-option-title">🔗 Use Image URL</div>
                    <input type="url" id="image_url" name="image_url" 
                           value="<?= htmlspecialchars($article['image_url'] ?? '') ?>" 
                           placeholder="https://example.com/image.jpg">
                    <div class="option-note">Paste direct image URL from the web</div>
                </div>
            </div>
            <div style="color: var(--muted); font-size: 13px; margin-top: 10px;">
                <strong>Note:</strong> File upload has priority over URL. If both are provided, the uploaded file will be used.
            </div>
          </div>

          <div class="form-group">
            <label for="content" class="required">Content</label>
            <textarea id="content" name="content"><?= htmlspecialchars($article['content'] ?? '') ?></textarea>
          </div>

          <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status">
              <option value="published" <?= ($article['status'] ?? '') === 'published' ? 'selected' : '' ?>>🟢 Published</option>
              <option value="draft" <?= ($article['status'] ?? '') === 'draft' ? 'selected' : '' ?>>🟡 Draft</option>
            </select>
          </div>

          <div class="form-actions">
            <button type="submit" class="btn">💾 Save Changes</button>
            <a href="articles.php" class="btn btn-secondary">Cancel</a>
          </div>
        </form>
      </div>
    </main>
  </div>

  <script>
    // Инициализация TinyMCE
    tinymce.init({
      selector: '#content',
      height: 400,
      menubar: false,
      plugins: [
        'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview', 'anchor',
        'searchreplace', 'visualblocks', 'code', 'fullscreen', 'insertdatetime', 'media', 
        'table', 'help', 'wordcount'
      ],
      toolbar: 'undo redo | blocks | bold italic underline | alignleft aligncenter alignright | bullist numlist | link image media | code help',
      content_style: `
        body { 
            background-color: #0f0f10; 
            color: #eaeaea; 
            font-family: system-ui, Arial, sans-serif; 
            font-size: 15px;
            line-height: 1.6;
        }
        p { margin: 0 0 1em 0; }
        h1, h2, h3, h4, h5, h6 { color: #eaeaea; margin: 1em 0 0.5em 0; }
        a { color: #c2185b; }
        img { max-width: 100%; height: auto; }
      `,
      skin: 'oxide-dark',
      content_css: 'dark'
    });

    // Отслеживание длины заголовка
    const titleInput = document.getElementById('title');
    const titleCount = document.getElementById('titleCount'];
    
    titleInput.addEventListener('input', function() {
        const length = this.value.length;
        titleCount.textContent = `${length}/120 characters`;
        
        if (length > 120) {
            titleCount.style.color = '#ff4444';
        } else if (length > 100) {
            titleCount.style.color = '#ff9800';
        } else {
            titleCount.style.color = 'var(--muted)';
        }
    });

    // Отображение имени файла
    const fileInput = document.getElementById('image');
    const fileName = document.getElementById('fileName');
    
    fileInput.addEventListener('change', function() {
        if (this.files.length > 0) {
            fileName.textContent = this.files[0].name;
            fileName.style.color = 'var(--text)';
        } else {
            fileName.textContent = 'No file chosen';
            fileName.style.color = 'var(--muted)';
        }
    });

    // Валидация формы
    document.getElementById('articleForm').addEventListener('submit', function(e) {
        const title = document.getElementById('title').value.trim();
        const category = document.getElementById('category').value.trim();
        const content = tinymce.get('content').getContent().trim();
        
        if (!title) {
            e.preventDefault();
            alert('Please enter a title for the article.');
            document.getElementById('title').focus();
            return;
        }
        
        if (!category) {
            e.preventDefault();
            alert('Please select a category.');
            document.getElementById('category').focus();
            return;
        }
        
        if (!content) {
            e.preventDefault();
            alert('Please enter article content.');
            return;
        }
    });
  </script>
</body>
</html>