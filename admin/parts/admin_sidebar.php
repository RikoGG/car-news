<?php
// admin/parts/admin_sidebar.php

// Получаем настройки для логотипа
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';

$site_logo = get_setting($pdo, 'site_logo') ?: '/images/default-logo.png';
$site_title = get_setting($pdo, 'site_title') ?: 'AutoWorld';
?>

<aside class="admin-sidebar">
    <div class="sidebar-header">
        <a href="/admin/dashboard.php" class="logo">
            <img src="<?= htmlspecialchars($site_logo) ?>" alt="<?= htmlspecialchars($site_title) ?> Logo" onerror="this.src='/images/default-logo.png'">
            <span class="site-name"><?= htmlspecialchars($site_title) ?></span>
        </a>
    </div>
    
    <nav class="sidebar-nav">
        <a href="/admin/dashboard.php" class="nav-item">
            📊 Dashboard
        </a>
        <a href="/admin/articles.php" class="nav-item">
            📝 Articles
        </a>
        <a href="/admin/categories.php" class="nav-item">
            📚 Categories
        </a>
        <a href="/admin/settings.php" class="nav-item">
            ⚙️ Settings
        </a>
        <a href="/admin/logout.php" class="nav-item logout">
            🚪 Logout
        </a>
    </nav>
</aside>

<style>
.admin-sidebar {
    width: 250px;
    background: #121214;
    border-right: 1px solid rgba(255,255,255,0.1);
    position: fixed;
    height: 100vh;
    left: 0;
    top: 0;
    overflow-y: auto;
    z-index: 1000;
}

.sidebar-header {
    padding: 25px 20px;
    border-bottom: 1px solid rgba(255,255,255,0.1);
}

.sidebar-header .logo {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    color: inherit;
}

.sidebar-header .logo img {
    width: 40px;
    height: 40px;
    object-fit: contain;
}

.sidebar-header .site-name {
    font-weight: 700;
    font-size: 18px;
    color: #eaeaea;
}

.sidebar-nav {
    padding: 20px 0;
}

.nav-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 20px;
    color: #9a9a9a;
    text-decoration: none;
    transition: all 0.2s;
    border-left: 3px solid transparent;
}

.nav-item:hover {
    background: rgba(255,255,255,0.05);
    color: #eaeaea;
}

.nav-item.active {
    background: rgba(194, 24, 91, 0.1);
    color: #c2185b;
    border-left-color: #c2185b;
}

.nav-item.logout {
    margin-top: 20px;
    border-top: 1px solid rgba(255,255,255,0.1);
    padding-top: 20px;
    color: #ff6b6b;
}

.nav-item.logout:hover {
    background: rgba(255, 107, 107, 0.1);
    color: #ff5252;
}

@media (max-width: 900px) {
    .admin-sidebar {
        transform: translateX(-100%);
        transition: transform 0.3s;
    }
    
    .admin-sidebar.mobile-open {
        transform: translateX(0);
    }
}
</style>