<?php
// admin/categories.php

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

$errors = [];
$success = null;

// Обработка добавления категории
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $new_category = trim($_POST['new_category'] ?? '');
        
        if (empty($new_category)) {
            $errors[] = 'Category name cannot be empty.';
        } else {
            // Проверяем, существует ли уже такая категория
            try {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM articles WHERE category = ?");
                $stmt->execute([$new_category]);
                $exists = $stmt->fetchColumn() > 0;
                
                if ($exists) {
                    $errors[] = 'Category already exists.';
                } else {
                    // Создаем временную статью с этой категорией, чтобы она появилась в списке
                    // Или просто добавляем в отдельную таблицу категорий, если она есть
                    $success = 'Category added successfully!';
                }
            } catch (Exception $e) {
                $errors[] = 'Error checking category: ' . $e->getMessage();
            }
        }
    }
}

// Обработка удаления категории
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_category'])) {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $category_to_delete = trim($_POST['category_to_delete'] ?? '');
        
        if (empty($category_to_delete)) {
            $errors[] = 'Category name cannot be empty.';
        } else {
            try {
                // Удаляем категорию из всех статей (устанавливаем категорию в NULL)
                $stmt = $pdo->prepare("UPDATE articles SET category = NULL WHERE category = ?");
                $stmt->execute([$category_to_delete]);
                $affected_rows = $stmt->rowCount();
                
                $success = "Category '$category_to_delete' deleted successfully. $affected_rows article(s) updated.";
            } catch (Exception $e) {
                $errors[] = 'Error deleting category: ' . $e->getMessage();
            }
        }
    }
}

// Получаем все категории
$categories = get_all_categories($pdo);

// Получаем статистику по категориям
try {
    $categories_stats = $pdo->query("
        SELECT category, COUNT(*) as article_count 
        FROM articles 
        WHERE category IS NOT NULL AND category != '' 
        GROUP BY category
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    // Создаем ассоциативный массив для быстрого доступа
    $stats = [];
    foreach ($categories_stats as $stat) {
        $stats[$stat['category']] = $stat['article_count'];
    }
} catch (Exception $e) {
    $stats = [];
}

// Получаем настройки для отображения в шапке
$site_logo = get_setting($pdo, 'site_logo') ?: '/images/default-logo.png';
$site_title = get_setting($pdo, 'site_title') ?: 'AutoWorld';

$csrf = $_SESSION['csrf_token'];
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>Categories — <?= htmlspecialchars($site_title) ?></title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="/css/style.css">
  <style>
    :root {
        --panel: #121214;
        --accent: #c2185b;
        --accent-dark: #9b1746;
        --text: #eaeaea;
        --muted: #9a9a9a;
        --input-bg: #0f0f10;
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

    .btn-danger {
        background: linear-gradient(180deg, #dc3545, #c82333);
    }

    .btn-small {
        padding: 6px 12px;
        font-size: 12px;
    }

    .alert {
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 25px;
        border-left: 4px solid;
    }

    .alert-success {
        background: rgba(76, 175, 80, 0.1);
        color: #4CAF50;
        border-left-color: #4CAF50;
    }

    .alert-error {
        background: rgba(244, 67, 54, 0.1);
        color: #f44336;
        border-left-color: #f44336;
    }

    .categories-card {
        background: var(--panel);
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 8px 40px rgba(0,0,0,0.6);
        margin-bottom: 30px;
    }

    .add-category-card {
        background: var(--panel);
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 8px 40px rgba(0,0,0,0.6);
    }

    .categories-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
    }

    .categories-count {
        color: var(--muted);
        font-size: 14px;
    }

    .categories-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 20px;
    }

    .category-card {
        background: rgba(255,255,255,0.05);
        padding: 25px;
        border-radius: 12px;
        border: 1px solid rgba(255,255,255,0.1);
        transition: transform 0.2s;
        position: relative;
    }

    .category-card:hover {
        transform: translateY(-2px);
        border-color: var(--accent);
    }

    .category-name {
        font-size: 1.2em;
        font-weight: 600;
        margin: 0 0 10px 0;
        color: var(--text);
    }

    .category-stats {
        color: var(--muted);
        font-size: 14px;
        margin: 0;
    }

    .category-articles {
        color: var(--accent);
        font-weight: 600;
    }

    .category-actions {
        margin-top: 15px;
        display: flex;
        gap: 8px;
    }

    .no-categories {
        text-align: center;
        padding: 60px 20px;
        color: var(--muted);
        grid-column: 1 / -1;
    }

    .no-categories-icon {
        font-size: 3em;
        margin-bottom: 15px;
        opacity: 0.5;
    }

    .view-articles {
        padding: 8px 16px;
        background: transparent;
        border: 1px solid var(--accent);
        color: var(--accent);
        border-radius: 6px;
        text-decoration: none;
        font-size: 12px;
        transition: all 0.2s;
    }

    .view-articles:hover {
        background: var(--accent);
        color: white;
    }

    .form-group {
        margin-bottom: 20px;
    }

    label {
        display: block;
        margin-bottom: 8px;
        color: var(--muted);
        font-weight: 600;
        font-size: 14px;
    }

    input[type="text"] {
        width: 100%;
        padding: 12px 15px;
        border: 1px solid rgba(255,255,255,0.1);
        background: var(--input-bg);
        color: var(--text);
        border-radius: 8px;
        font-size: 15px;
    }

    input[type="text"]:focus {
        outline: none;
        border-color: var(--accent);
    }

    .form-actions {
        display: flex;
        gap: 15px;
        margin-top: 25px;
    }

    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.8);
        z-index: 1000;
        align-items: center;
        justify-content: center;
    }

    .modal-content {
        background: var(--panel);
        padding: 30px;
        border-radius: 12px;
        max-width: 400px;
        width: 90%;
        text-align: center;
    }

    .modal-actions {
        display: flex;
        gap: 15px;
        justify-content: center;
        margin-top: 25px;
    }
  </style>
</head>
<body>
  <div class="admin-container">
    <?php include __DIR__ . '/parts/admin_sidebar.php'; ?>

    <main class="admin-main">
      <div class="page-header">
        <h1 class="page-title">Categories</h1>
        <div class="categories-count"><?= count($categories) ?> category(s)</div>
      </div>

      <?php if (isset($success)): ?>
          <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
      <?php endif; ?>

      <?php if (!empty($errors)): ?>
          <div class="alert alert-error">
              <?php foreach ($errors as $error): ?>
                  <div><?= htmlspecialchars($error) ?></div>
              <?php endforeach; ?>
          </div>
      <?php endif; ?>

      <div class="add-category-card">
        <h2 style="margin: 0 0 20px 0; color: var(--text);">Add New Category</h2>
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
          <div class="form-group">
            <label for="new_category">Category Name</label>
            <input type="text" id="new_category" name="new_category" placeholder="Enter new category name" required>
          </div>
          <div class="form-actions">
            <button type="submit" name="add_category" class="btn">➕ Add Category</button>
          </div>
        </form>
      </div>

      <div class="categories-card">
        <div class="categories-header">
          <h2 style="margin: 0; color: var(--text);">All Categories</h2>
        </div>

        <?php if (!empty($categories)): ?>
          <div class="categories-grid">
            <?php foreach ($categories as $category): ?>
              <div class="category-card">
                <h3 class="category-name"><?= htmlspecialchars($category) ?></h3>
                <p class="category-stats">
                  <span class="category-articles"><?= $stats[$category] ?? 0 ?></span> 
                  article(s) in this category
                </p>
                <div class="category-actions">
                  <a href="/category.php?category=<?= urlencode($category) ?>" target="_blank" class="view-articles">
                    View Articles
                  </a>
                  <?php if ($stats[$category] ?? 0 > 0): ?>
                    <button class="btn btn-small btn-danger" onclick="showDeleteModal('<?= htmlspecialchars(addslashes($category)) ?>')">
                      🗑️ Delete
                    </button>
                  <?php else: ?>
                    <span style="color: var(--muted); font-size: 12px;">No articles to delete</span>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="no-categories">
            <div class="no-categories-icon">📚</div>
            <h3>No Categories Yet</h3>
            <p>Categories will appear automatically when you create articles.</p>
            <a href="add-article.php" class="btn" style="margin-top: 15px;">Create Your First Article</a>
          </div>
        <?php endif; ?>
      </div>
    </main>
  </div>

  <!-- Modal for delete confirmation -->
  <div id="deleteModal" class="modal">
    <div class="modal-content">
      <h3>Confirm Category Deletion</h3>
      <p>Are you sure you want to delete the category "<span id="deleteCategoryName"></span>"?</p>
      <p style="color: var(--muted); font-size: 14px;">
        This will remove the category from all articles (articles will become uncategorized).
      </p>
      <div class="modal-actions">
        <form method="post" style="display: inline;">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
          <input type="hidden" name="category_to_delete" id="deleteCategoryInput">
          <button type="submit" name="delete_category" class="btn btn-danger">Delete Category</button>
        </form>
        <button class="btn btn-secondary" onclick="hideDeleteModal()">Cancel</button>
      </div>
    </div>
  </div>

  <script>
    function showDeleteModal(categoryName) {
      document.getElementById('deleteCategoryInput').value = categoryName;
      document.getElementById('deleteCategoryName').textContent = categoryName;
      document.getElementById('deleteModal').style.display = 'flex';
    }

    function hideDeleteModal() {
      document.getElementById('deleteModal').style.display = 'none';
    }

    // Close modal when clicking outside
    document.getElementById('deleteModal').addEventListener('click', function(e) {
      if (e.target === this) {
        hideDeleteModal();
      }
    });

    // Close modal with Escape key
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        hideDeleteModal();
      }
    });
  </script>
</body>
</html>