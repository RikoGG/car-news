<?php
// admin/articles.php

session_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Проверка авторизации
if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Получаем все статьи
try {
    $articles = $pdo->query("SELECT * FROM articles ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $articles = [];
}

// Получаем настройки для отображения в шапке
$site_logo = get_setting($pdo, 'site_logo') ?: '/images/default-logo.png';
$site_title = get_setting($pdo, 'site_title') ?: 'AutoWorld';

// Обработка удаления статьи
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = (int)$_POST['delete_id'];
    
    // CSRF защита
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM articles WHERE id = ?");
            $stmt->execute([$delete_id]);
            $success = 'Article deleted successfully.';
            
            // Обновляем список статей
            $articles = $pdo->query("SELECT * FROM articles ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $errors[] = 'Error deleting article: ' . $e->getMessage();
        }
    }
}

// CSRF токен
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>Manage Articles — <?= htmlspecialchars($site_title) ?></title>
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

    .btn-small {
        padding: 6px 12px;
        font-size: 12px;
    }

    .btn-danger {
        background: linear-gradient(180deg, #dc3545, #c82333);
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

    .articles-card {
        background: var(--panel);
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 8px 40px rgba(0,0,0,0.6);
    }

    .articles-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
    }

    .articles-count {
        color: var(--muted);
        font-size: 14px;
    }

    .articles-table {
        width: 100%;
        border-collapse: collapse;
    }

    .articles-table th {
        text-align: left;
        padding: 15px;
        border-bottom: 1px solid rgba(255,255,255,0.1);
        color: var(--muted);
        font-weight: 600;
        font-size: 14px;
    }

    .articles-table td {
        padding: 15px;
        border-bottom: 1px solid rgba(255,255,255,0.05);
    }

    .articles-table tr:hover {
        background: rgba(255,255,255,0.02);
    }

    .article-title {
        font-weight: 600;
        color: var(--text);
        text-decoration: none;
    }

    .article-title:hover {
        color: var(--accent);
    }

    .article-meta {
        color: var(--muted);
        font-size: 13px;
        margin-top: 5px;
    }

    .status-published {
        color: #4CAF50;
        font-weight: 600;
    }

    .status-draft {
        color: #FF9800;
        font-weight: 600;
    }

    .actions {
        display: flex;
        gap: 8px;
    }

    .no-articles {
        text-align: center;
        padding: 60px 20px;
        color: var(--muted);
    }

    .no-articles-icon {
        font-size: 3em;
        margin-bottom: 15px;
        opacity: 0.5;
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
        <h1 class="page-title">Manage Articles</h1>
        <a href="add-article.php" class="btn">➕ Add New Article</a>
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

      <div class="articles-card">
        <div class="articles-header">
          <h2 style="margin: 0; color: var(--text);">All Articles</h2>
          <div class="articles-count"><?= count($articles) ?> article(s)</div>
        </div>

        <?php if (!empty($articles)): ?>
          <table class="articles-table">
            <thead>
              <tr>
                <th>Title</th>
                <th>Category</th>
                <th>Status</th>
                <th>Date</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($articles as $article): ?>
                <tr>
                  <td>
                    <a href="/article.php?id=<?= $article['id'] ?>" target="_blank" class="article-title">
                      <?= htmlspecialchars($article['title']) ?>
                    </a>
                    <div class="article-meta">
                      <?= htmlspecialchars($article['excerpt'] ?: substr(strip_tags($article['content']), 0, 60) . '...') ?>
                    </div>
                  </td>
                  <td><?= htmlspecialchars($article['category'] ?? 'Uncategorized') ?></td>
                  <td>
                    <span class="status-<?= $article['status'] ?>">
                      <?= ucfirst($article['status']) ?>
                    </span>
                  </td>
                  <td><?= date('M d, Y', strtotime($article['created_at'])) ?></td>
                  <td>
                    <div class="actions">
                      <a href="edit-article.php?id=<?= $article['id'] ?>" class="btn btn-small">✏️ Edit</a>
                      <button class="btn btn-small btn-danger" onclick="showDeleteModal(<?= $article['id'] ?>, '<?= htmlspecialchars(addslashes($article['title'])) ?>')">🗑️ Delete</button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php else: ?>
          <div class="no-articles">
            <div class="no-articles-icon">📝</div>
            <h3>No Articles Yet</h3>
            <p>Get started by creating your first article!</p>
            <a href="add-article.php" class="btn" style="margin-top: 15px;">Create Your First Article</a>
          </div>
        <?php endif; ?>
      </div>
    </main>
  </div>

  <!-- Modal for delete confirmation -->
  <div id="deleteModal" class="modal">
    <div class="modal-content">
      <h3>Confirm Deletion</h3>
      <p>Are you sure you want to delete "<span id="deleteArticleTitle"></span>"?</p>
      <p style="color: var(--muted); font-size: 14px;">This action cannot be undone.</p>
      <div class="modal-actions">
        <form method="post" style="display: inline;">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
          <input type="hidden" name="delete_id" id="deleteArticleId">
          <button type="submit" class="btn btn-danger">Delete</button>
        </form>
        <button class="btn btn-secondary" onclick="hideDeleteModal()">Cancel</button>
      </div>
    </div>
  </div>

  <script>
    function showDeleteModal(id, title) {
      document.getElementById('deleteArticleId').value = id;
      document.getElementById('deleteArticleTitle').textContent = title;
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