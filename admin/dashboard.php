<?php
// admin/dashboard.php

session_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Проверка авторизации
if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Получаем статистику
try {
    // Количество статей
    $articles_count = $pdo->query("SELECT COUNT(*) FROM articles")->fetchColumn();
    
    // Количество опубликованных статей
    $published_count = $pdo->query("SELECT COUNT(*) FROM articles WHERE status = 'published'")->fetchColumn();
    
    // Последние статьи
    $recent_articles = $pdo->query("SELECT * FROM articles ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    
    // Статистика по категориям
    $categories_stats = $pdo->query("SELECT category, COUNT(*) as count FROM articles WHERE category IS NOT NULL GROUP BY category")->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $articles_count = 0;
    $published_count = 0;
    $recent_articles = [];
    $categories_stats = [];
}

// Получаем настройки для отображения в шапке
$site_logo = get_setting($pdo, 'site_logo') ?: '/images/default-logo.png';
$site_title = get_setting($pdo, 'site_title') ?: 'AutoWorld';
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>Dashboard — <?= htmlspecialchars($site_title) ?></title>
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

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: var(--panel);
        padding: 25px;
        border-radius: 12px;
        box-shadow: 0 8px 40px rgba(0,0,0,0.6);
    }

    .stat-number {
        font-size: 2.5em;
        font-weight: 700;
        color: var(--accent);
        margin: 0;
    }

    .stat-label {
        color: var(--muted);
        margin: 5px 0 0 0;
        font-size: 14px;
    }

    .recent-articles {
        background: var(--panel);
        padding: 25px;
        border-radius: 12px;
        box-shadow: 0 8px 40px rgba(0,0,0,0.6);
        margin-bottom: 30px;
    }

    .articles-list {
        margin-top: 20px;
    }

    .article-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px 0;
        border-bottom: 1px solid rgba(255,255,255,0.1);
    }

    .article-item:last-child {
        border-bottom: none;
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
    }

    .quick-actions {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-top: 30px;
    }

    .action-card {
        background: var(--panel);
        padding: 20px;
        border-radius: 12px;
        text-align: center;
        text-decoration: none;
        color: var(--text);
        transition: transform 0.2s;
        box-shadow: 0 8px 40px rgba(0,0,0,0.6);
    }

    .action-card:hover {
        transform: translateY(-2px);
        color: var(--text);
    }

    .action-icon {
        font-size: 2em;
        margin-bottom: 10px;
    }

    .action-title {
        font-weight: 600;
        margin: 0;
    }
  </style>
</head>
<body>
  <div class="admin-container">
    <?php include __DIR__ . '/parts/admin_sidebar.php'; ?>

    <main class="admin-main">
      <div class="page-header">
        <h1 class="page-title">Dashboard</h1>
        <div>Welcome back!</div>
      </div>

      <!-- Статистика -->
      <div class="stats-grid">
        <div class="stat-card">
          <h2 class="stat-number"><?= $articles_count ?></h2>
          <p class="stat-label">Total Articles</p>
        </div>
        <div class="stat-card">
          <h2 class="stat-number"><?= $published_count ?></h2>
          <p class="stat-label">Published Articles</p>
        </div>
        <div class="stat-card">
          <h2 class="stat-number"><?= count($categories_stats) ?></h2>
          <p class="stat-label">Categories</p>
        </div>
      </div>

      <!-- Последние статьи -->
      <div class="recent-articles">
        <h2 style="margin: 0 0 20px 0; color: var(--text);">Recent Articles</h2>
        <div class="articles-list">
          <?php if (!empty($recent_articles)): ?>
            <?php foreach ($recent_articles as $article): ?>
              <div class="article-item">
                <div>
                  <a href="/admin/edit-article.php?id=<?= $article['id'] ?>" class="article-title">
                    <?= htmlspecialchars($article['title']) ?>
                  </a>
                  <div class="article-meta">
                    <?= htmlspecialchars($article['category'] ?? 'Uncategorized') ?> • 
                    <?= date('M d, Y', strtotime($article['created_at'])) ?> • 
                    <span style="color: <?= $article['status'] === 'published' ? '#4CAF50' : '#FF9800' ?>">
                      <?= ucfirst($article['status']) ?>
                    </span>
                  </div>
                </div>
                <div>
                  <a href="/article.php?id=<?= $article['id'] ?>" target="_blank" class="btn" style="padding: 8px 12px; font-size: 12px;">
                    View
                  </a>
                </div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <p style="color: var(--muted); text-align: center; padding: 40px;">No articles yet.</p>
          <?php endif; ?>
        </div>
      </div>

      <!-- Быстрые действия -->
      <div class="quick-actions">
        <a href="/admin/add-article.php" class="action-card">
          <div class="action-icon">📝</div>
          <h3 class="action-title">Add New Article</h3>
        </a>
        <a href="/admin/articles.php" class="action-card">
          <div class="action-icon">📚</div>
          <h3 class="action-title">Manage Articles</h3>
        </a>
        <a href="/admin/settings.php" class="action-card">
          <div class="action-icon">⚙️</div>
          <h3 class="action-title">Site Settings</h3>
        </a>
        <a href="/" target="_blank" class="action-card">
          <div class="action-icon">👁️</div>
          <h3 class="action-title">View Site</h3>
        </a>
      </div>
    </main>
  </div>
</body>
</html>