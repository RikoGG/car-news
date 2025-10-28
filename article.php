<?php
// article.php — страница отдельной статьи (вёрстка и header/footer совпадают с index.php)
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

// Получаем id статьи из GET
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    // простая 404-страница
    http_response_code(404);
    $site_logo = get_setting($pdo, 'site_logo') ?: '/images/default-logo.png';
    $site_title = get_setting($pdo, 'site_title') ?: 'AutoWorld';
    ?>
    <!doctype html>
    <html lang="ru">
    <head>
      <meta charset="utf-8">
      <title>Not found — <?= esc($site_title) ?></title>
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <link rel="stylesheet" href="/css/style.css">
    </head>
    <body>
      <header class="site-header">
        <div class="container">
          <div class="logo"><a href="/"><img src="<?= esc($site_logo) ?>" alt="<?= esc($site_title) ?> logo"><div class="title"><?= esc($site_title) ?></div></a></div>
        </div>
      </header>
      <main class="container" style="padding:48px 0;text-align:center;">
        <h1 style="margin-bottom:12px;color:var(--text)">404 — Article not found</h1>
        <p style="color:var(--muted)">The requested article does not exist.</p>
        <p style="margin-top:18px"><a class="tab-btn" href="/">Back to Home</a></p>
      </main>
      <footer class="site-footer"><div class="footer-inner"><div class="footer-left"><a href="/"><img src="<?= esc($site_logo) ?>" alt="logo-small"></a></div><div class="footer-center"><nav class="footer-nav"><a href="/">Home</a><a href="/category.php?category=News">News</a><a href="/category.php?category=Reviews">Reviews</a><a href="/article.php?id=about">About</a><a href="/contact.php">Contact</a></nav></div><div class="footer-right"></div></div></footer>
      <script src="/js/script.js"></script>
    </body>
    </html>
    <?php
    exit;
}

// Получаем статью
$article = get_article($pdo, $id);
if (!$article) {
    http_response_code(404);
    $site_logo = get_setting($pdo, 'site_logo') ?: '/images/default-logo.png';
    $site_title = get_setting($pdo, 'site_title') ?: 'AutoWorld';
    ?>
    <!doctype html>
    <html lang="ru">
    <head>
      <meta charset="utf-8">
      <title>Not found — <?= esc($site_title) ?></title>
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <link rel="stylesheet" href="/css/style.css">
    </head>
    <body>
      <header class="site-header">
        <div class="container">
          <div class="logo"><a href="/"><img src="<?= esc($site_logo) ?>" alt="<?= esc($site_title) ?> logo"><div class="title"><?= esc($site_title) ?></div></a></div>
        </div>
      </header>
      <main class="container" style="padding:48px 0;text-align:center;">
        <h1 style="margin-bottom:12px;color:var(--text)">404 — Article not found</h1>
        <p style="color:var(--muted)">The requested article does not exist.</p>
        <p style="margin-top:18px"><a class="tab-btn" href="/">Back to Home</a></p>
      </main>
      <footer class="site-footer"><div class="footer-inner"><div class="footer-left"><a href="/"><img src="<?= esc($site_logo) ?>" alt="logo-small"></a></div><div class="footer-center"><nav class="footer-nav"><a href="/">Home</a><a href="/category.php?category=News">News</a><a href="/category.php?category=Reviews">Reviews</a><a href="/article.php?id=about">About</a><a href="/contact.php">Contact</a></nav></div><div class="footer-right"></div></div></footer>
      <script src="/js/script.js"></script>
    </body>
    </html>
    <?php
    exit;
}

// Загружаем общие настройки (логотип, header, название, соцсети)
$site_logo = get_setting($pdo, 'site_logo') ?: '/images/default-logo.png';
$site_header = get_setting($pdo, 'site_header') ?: '/images/default-header.jpg';
$site_title = get_setting($pdo, 'site_title') ?: 'AutoWorld';
$settings = get_all_settings($pdo);

// Для безопасности: предполагаем, что контент статьи хранится с допустимым HTML.
// Если нужно — можно санитизировать перед выводом.
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title><?= esc($article['title']) ?> — <?= esc($site_title) ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="/css/style.css">
  <style>
    /* небольшие гарантии: логотип без обводки */
    .logo img{ background:transparent !important; box-shadow:none !important; border:0 !important; }
  </style>
</head>
<body>
  <!-- Header (тот же, что и на index.php) -->
  <header class="site-header" style="background-image: url('<?= esc($site_header) ?>'); background-size:cover; background-position:center;">
    <div class="container">
      <div class="logo">
        <a href="/" title="<?= esc($site_title) ?>">
          <img src="<?= esc($site_logo) ?>" alt="<?= esc($site_title) ?> logo" />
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

  <!-- Main article content -->
  <main class="container main-area" style="padding-top:28px;">
    <article style="max-width:900px;margin:0 auto;">
      <header style="margin-bottom:18px;">
        <h1 style="margin:0 0 8px 0; font-size:28px;"><?= esc($article['title']) ?></h1>
        <div class="meta" style="color:var(--muted); margin-bottom:12px;">
          <?= esc($article['category']) ?> • <?= date('M d, Y', strtotime($article['created_at'])) ?> • by <?= esc($article['author'] ?? 'Admin') ?>
        </div>
      </header>

      <?php if (!empty($article['image_url'])): ?>
        <div style="width:100%;margin-bottom:18px;">
          <img src="<?= esc($article['image_url']) ?>" alt="<?= esc($article['title']) ?>" style="width:100%;height:auto;border-radius:8px;display:block;">
        </div>
      <?php endif; ?>

      <div class="article-content" style="color:#e6e6e6;line-height:1.65;">
        <?php
          // Если контент содержит HTML — выводим как есть (предполагается доверенный источник - админ).
          // Если вы хотите экранировать HTML, замените echo $article['content'] на echo esc($article['content'])
          echo $article['content'];
        ?>
      </div>
    </article>
  </main>

  <!-- Footer (тот же, что и на index.php) -->
  <footer class="site-footer" role="contentinfo">
    <div class="footer-inner">
      <div class="footer-left">
        <a href="/"><img src="<?= esc($site_logo) ?>" alt="logo-small"></a>
      </div>

      <div class="footer-center">
        <nav class="footer-nav" aria-label="Footer navigation">
          <a href="/">Home</a>
          <a href="/category.php?category=News">News</a>
          <a href="/category.php?category=Reviews">Reviews</a>
          <a href="/article.php?id=about">About</a>
          <a href="/contact.php">Contact</a>
        </nav>
      </div>

      <div class="footer-right">
        <?php
          $socials = [
            'telegram' => ['key'=>'social_telegram_url','enabled'=>'telegram_enabled','svg'=>'<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M22 3L2 10.5 7 13l3-1 6 4 4-14z"/></svg>'],
            'whatsapp' => ['key'=>'social_whatsapp_url','enabled'=>'whatsapp_enabled','svg'=>'<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M20 14.5c-.3 1.2-1.6 2.9-3.3 4.1-1.8 1.3-3.4 1.6-4.8 1.6-.8 0-1.6-.1-2.3-.6-1.6-.9-3.9-2.9-5.7-5.1C2 11.9 1.9 8.6 3.6 6.9 5.3 5.2 8.9 4.5 12.3 5c1.3.2 2.2.6 2.9 1.1.5.4 1 .9 1.5 1.5.5.7 1 1.4 1.6 2.2.3.4.4.8.4 1.3 0 .8-.4 1.7-1 2.6z"/></svg>'],
            'twitter' => ['key'=>'social_twitter_url','enabled'=>'twitter_enabled','svg'=>'<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M22 5.9c-.6.3-1.3.5-2 .6.7-.4 1.2-1 1.4-1.8-.6.4-1.3.7-2.1.9C18.6 4.8 17.8 4.4 17 4c-.8-.4-1.7-.6-2.6-.6-1.8 0-3.2.9-4 2.3-.8.2-1.6.3-2.4.1-.5 1.5.2 3 1.7 3.6-.5 0-.9-.1-1.4-.3v.1c0 1.6 1.1 2.9 2.6 3.3-.5.1-1 .2-1.5.1.4 1.5 1.9 2.6 3.6 2.6C15.5 18.9 13.8 19.7 11.9 19.7c-.8 0-1.6-.1-2.3-.4 1.6 1 3.4 1.6 5.4 1.6 6.4 0 9.8-5.3 9.8-9.8v-.4c.7-.5 1.2-1.2 1.6-2z"/></svg>'],
            'facebook' => ['key'=>'social_facebook_url','enabled'=>'facebook_enabled','svg'=>'<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M22 12.1C22 6.7 17.5 2.2 12.1 2.2S2.2 6.7 2.2 12.1c0 4.9 3.5 8.9 8 9.8v-6.9H8.1v-2.9h2.1V9.3c0-2.1 1.3-3.3 3.2-3.3.9 0 1.8.1 1.8.1v2h-1c-1 0-1.3.6-1.3 1.2v1.6h2.3l-.4 2.9h-1.9V22c4.5-.9 8-4.9 8-9.9z"/></svg>'],
          ];
          foreach ($socials as $name => $s) {
            $enabled = ($settings[$name . '_enabled'] ?? '0') === '1' || ($settings["{$name}_enabled"] ?? '0') === '1';
            $url = $settings[$s['key']] ?? '';
            if ($enabled && $url) {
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
