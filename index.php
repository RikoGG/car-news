<?php
// index.php — главная страница AutoWorld
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

// Data
try {
    $articles = get_articles($pdo, 12, 0);
    $categories = get_categories($pdo);
    
    // Settings
    $settings = get_all_settings($pdo);
    $site_logo = $settings['site_logo'] ?? '/images/default-logo.png';
    $site_header = $settings['site_header'] ?? '/images/default-header.jpg';
    $site_title = $settings['site_title'] ?? 'AutoWorld';
    
} catch (Exception $e) {
    error_log("Index page error: " . $e->getMessage());
    // Значения по умолчанию при ошибке
    $articles = [];
    $categories = [];
    $site_logo = '/images/default-logo.png';
    $site_header = '/images/default-header.jpg';
    $site_title = 'AutoWorld';
    $settings = [];
}
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title><?= esc($site_title) ?> — Car News</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="/css/style.css">
  <style>
    /* Minor inline fallback to ensure header image overlay doesn't create border around logo */
    .logo img{ background:transparent !important; box-shadow:none !important; border:0 !important; }
  </style>
</head>
<body>
  <header class="site-header" style="background-image: url('<?= esc($site_header) ?>'); background-size:cover; background-position:center;">
    <div class="container">
      <div class="logo">
        <a href="/" title="<?= esc($site_title) ?>">
          <img src="<?= esc($site_logo) ?>" alt="<?= esc($site_title) ?> logo" onerror="this.src='/images/default-logo.png'" />
          <div class="title"><?= esc($site_title) ?></div>
        </a>
      </div>

      <nav class="main-nav" aria-label="Main navigation">
        <a class="tab-btn" href="/">Home</a>
        <a class="tab-btn" href="/category.php?category=News">News</a>
        <a class="tab-btn" href="/category.php?category=Reviews">Reviews</a>
        <a class="tab-btn" href="/article.php?id=about">About</a>
        <a class="tab-btn" href="/contact.php">Contact</a>
      </nav>
    </div>
  </header>

  <main class="container main-area">
    <!-- Category filter: monochrome links -->
    <section class="filters" style="margin-bottom:18px;">
      <div class="categories">
        <span style="color:var(--muted);margin-right:10px">Categories:</span>
        <a href="/">All</a>
        <a href="/category.php?category=Guides">Guides</a>
        <a href="/category.php?category=News">News</a>
        <a href="/category.php?category=Reviews">Reviews</a>
      </div>
    </section>

    <!-- Articles grid -->
    <section class="grid" aria-live="polite">
      <?php if (!empty($articles)): ?>
        <?php foreach ($articles as $article): ?>
          <article class="card">
            <a href="/article.php?id=<?= (int)$article['id'] ?>" style="color:inherit;text-decoration:none;display:block;height:100%;">
              <div class="card-image" style="background-image: url('<?= esc($article['image_url'] ?: '/images/placeholder.png') ?>')"></div>
              <div class="card-body">
                <h3><?= esc($article['title']) ?></h3>
                <div class="meta"><?= esc($article['category']) ?> • <?= date('M d, Y', strtotime($article['created_at'])) ?></div>
                <p><?= esc($article['excerpt'] ?: (function_exists('auto_excerpt') ? auto_excerpt($article['content'], 140) : substr($article['content'], 0, 140))) ?></p>
              </div>
            </a>
          </article>
        <?php endforeach; ?>
      <?php else: ?>
        <div style="color:var(--muted);padding:40px;text-align:center;width:100%;">No articles yet. Add one in the admin panel.</div>
      <?php endif; ?>
    </section>
  </main>

  <footer class="site-footer" role="contentinfo">
    <div class="footer-inner">
      <!-- Left: icon at top -->
      <div class="footer-left">
        <a href="/"><img src="<?= esc($site_logo) ?>" alt="logo-small" onerror="this.src='/images/default-logo.png'"></a>
      </div>

      <!-- Center: navigation horizontally -->
      <div class="footer-center">
        <nav class="footer-nav" aria-label="Footer navigation">
          <a href="/">Home</a>
          <a href="/category.php?category=News">News</a>
          <a href="/category.php?category=Reviews">Reviews</a>
          <a href="/article.php?id=about">About</a>
          <a href="/contact.php">Contact</a>
        </nav>
      </div>

      <!-- Right: social icons -->
      <div class="footer-right">
        <?php
          $socials = [
            'telegram' => [
              'key' => 'social_telegram_url',
              'enabled' => 'telegram_enabled',
              'svg' => '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M22 3L2 10.5 7 13l3-1 6 4 4-14z"/></svg>'
            ],
            'whatsapp' => [
              'key' => 'social_whatsapp_url', 
              'enabled' => 'whatsapp_enabled',
              'svg' => '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M20 14.5c-.3 1.2-1.6 2.9-3.3 4.1-1.8 1.3-3.4 1.6-4.8 1.6-.8 0-1.6-.1-2.3-.6-1.6-.9-3.9-2.9-5.7-5.1C2 11.9 1.9 8.6 3.6 6.9 5.3 5.2 8.9 4.5 12.3 5c1.3.2 2.2.6 2.9 1.1.5.4 1 .9 1.5 1.5.5.7 1 1.4 1.6 2.2.3.4.4.8.4 1.3 0 .8-.4 1.7-1 2.6z"/></svg>'
            ],
            'twitter' => [
              'key' => 'social_twitter_url',
              'enabled' => 'twitter_enabled', 
              'svg' => '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M22 5.9c-.6.3-1.3.5-2 .6.7-.4 1.2-1 1.4-1.8-.6.4-1.3.7-2.1.9C18.6 4.8 17.8 4.4 17 4c-.8-.4-1.7-.6-2.6-.6-1.8 0-3.2.9-4 2.3-.8.2-1.6.3-2.4.1-.5 1.5.2 3 1.7 3.6-.5 0-.9-.1-1.4-.3v.1c0 1.6 1.1 2.9 2.6 3.3-.5.1-1 .2-1.5.1.4 1.5 1.9 2.6 3.6 2.6C15.5 18.9 13.8 19.7 11.9 19.7c-.8 0-1.6-.1-2.3-.4 1.6 1 3.4 1.6 5.4 1.6 6.4 0 9.8-5.3 9.8-9.8v-.4c.7-.5 1.2-1.2 1.6-2z"/></svg>'
            ],
            'facebook' => [
              'key' => 'social_facebook_url',
              'enabled' => 'facebook_enabled',
              'svg' => '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M22 12.1C22 6.7 17.5 2.2 12.1 2.2S2.2 6.7 2.2 12.1c0 4.9 3.5 8.9 8 9.8v-6.9H8.1v-2.9h2.1V9.3c0-2.1 1.3-3.3 3.2-3.3.9 0 1.8.1 1.8.1v2h-1c-1 0-1.3.6-1.3 1.2v1.6h2.3l-.4 2.9h-1.9V22c4.5-.9 8-4.9 8-9.9z"/></svg>'
            ],
          ];
          
          foreach ($socials as $name => $s) {
            // Проверяем включена ли социальная сеть и есть ли URL
            $enabled = isset($settings[$s['enabled']]) && $settings[$s['enabled']] === '1';
            $url = $settings[$s['key']] ?? '';
            
            if ($enabled && !empty($url)) {
              echo '<a class="social-icon" href="'.esc($url).'" target="_blank" rel="noopener noreferrer" title="'.ucfirst($name).'">'.$s['svg'].'</a>';
            }
          }
        ?>
      </div>
    </div>
  </footer>

  <script src="/js/script.js"></script>
</body>
</html>