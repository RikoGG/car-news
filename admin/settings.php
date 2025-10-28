<?php
// admin/settings.php

session_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Проверка авторизации
if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$errors = []; 
$success = null;
$settings = get_all_settings($pdo);

// CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        // Save site title
        $title = trim($_POST['site_title'] ?? '');
        update_setting($pdo, 'site_title', $title);

        // Logo upload or URL
        $logo_updated = false;
        if (!empty($_FILES['site_logo']['name']) && $_FILES['site_logo']['error'] === UPLOAD_ERR_OK) {
            $f = $_FILES['site_logo'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $f['tmp_name']); 
            finfo_close($finfo);
            if (!in_array($mime, ['image/png','image/jpeg','image/webp'])) {
                $errors[] = 'Logo must be PNG, JPEG, or WEBP';
            } else {
                $ext = pathinfo($f['name'], PATHINFO_EXTENSION);
                $name = 'logo_'.time().'.'.$ext;
                if (!is_dir(__DIR__.'/../images')) mkdir(__DIR__.'/../images',0755,true);
                if (move_uploaded_file($f['tmp_name'], __DIR__.'/../images/'.$name)) {
                    update_setting($pdo,'site_logo','/images/'.$name);
                    $logo_updated = true;
                } else {
                    $errors[] = 'Failed to upload logo.';
                }
            }
        } 
        
        if (!$logo_updated && !empty($_POST['site_logo_url'])) {
            $logo_url = trim($_POST['site_logo_url']);
            if (filter_var($logo_url, FILTER_VALIDATE_URL)) {
                update_setting($pdo,'site_logo', $logo_url);
            } else {
                $errors[] = 'Invalid logo URL.';
            }
        }

        // Header upload or URL
        $header_updated = false;
        if (!empty($_FILES['site_header']['name']) && $_FILES['site_header']['error'] === UPLOAD_ERR_OK) {
            $f = $_FILES['site_header'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $f['tmp_name']); 
            finfo_close($finfo);
            if (!in_array($mime, ['image/png','image/jpeg','image/webp'])) {
                $errors[] = 'Header must be PNG, JPEG, or WEBP';
            } else {
                $ext = pathinfo($f['name'], PATHINFO_EXTENSION);
                $name = 'header_'.time().'.'.$ext;
                if (!is_dir(__DIR__.'/../images')) mkdir(__DIR__.'/../images',0755,true);
                if (move_uploaded_file($f['tmp_name'], __DIR__.'/../images/'.$name)) {
                    update_setting($pdo,'site_header','/images/'.$name);
                    $header_updated = true;
                } else {
                    $errors[] = 'Failed to upload header image.';
                }
            }
        } 
        
        if (!$header_updated && !empty($_POST['site_header_url'])) {
            $header_url = trim($_POST['site_header_url']);
            if (filter_var($header_url, FILTER_VALIDATE_URL)) {
                update_setting($pdo,'site_header', $header_url);
            } else {
                $errors[] = 'Invalid header URL.';
            }
        }

        // socials
        foreach (['telegram','whatsapp','twitter','facebook'] as $s) {
            $enabled = isset($_POST[$s.'_enabled']) ? '1' : '0';
            update_setting($pdo, $s.'_enabled', $enabled);
            update_setting($pdo, 'social_'.$s.'_url', trim($_POST[$s.'_url'] ?? ''));
        }

        if (empty($errors)) {
            $success = 'Settings saved successfully!';
            $settings = get_all_settings($pdo);
        }
    }
}

// Получаем настройки для отображения в шапке
$site_logo = get_setting($pdo, 'site_logo') ?: '/images/default-logo.png';
$site_title = get_setting($pdo, 'site_title') ?: 'AutoWorld';
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>Settings — <?= htmlspecialchars($site_title) ?></title>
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

    .settings-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 30px;
        max-width: 1000px;
    }

    .settings-card {
        background: var(--panel);
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 8px 40px rgba(0,0,0,0.6);
    }

    .card-header {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 25px;
        padding-bottom: 15px;
        border-bottom: 1px solid rgba(255,255,255,0.1);
    }

    .card-icon {
        font-size: 24px;
    }

    .card-title {
        margin: 0;
        color: var(--text);
        font-size: 20px;
        font-weight: 600;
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

    input[type="text"], 
    input[type="url"], 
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
    textarea:focus {
        outline: none;
        border-color: var(--accent);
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

    .social-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 20px;
    }

    .social-item {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 15px;
        background: rgba(255,255,255,0.05);
        border-radius: 8px;
        border: 1px solid rgba(255,255,255,0.1);
    }

    .social-checkbox {
        accent-color: var(--accent);
        width: 20px;
        height: 20px;
    }

    .social-label {
        min-width: 100px;
        color: var(--text);
        font-weight: 600;
    }

    .social-input {
        flex: 1;
    }

    .save-btn {
        margin-top: 20px;
        padding: 12px 24px;
        border-radius: 8px;
        border: 0;
        background: linear-gradient(180deg, var(--accent), var(--accent-dark));
        color: #fff;
        font-weight: 700;
        cursor: pointer;
        font-size: 16px;
        transition: opacity 0.2s;
    }

    .save-btn:hover {
        opacity: 0.9;
    }

    .option-note {
        color: var(--muted);
        font-size: 13px;
        margin-top: 8px;
        font-style: italic;
    }
  </style>
</head>
<body>
  <div class="admin-container">
    <?php include __DIR__ . '/parts/admin_sidebar.php'; ?>

    <main class="admin-main">
      <div class="page-header">
        <h1 class="page-title">Site Settings</h1>
        <a href="dashboard.php" class="btn btn-secondary">← Back to Dashboard</a>
      </div>

      <?php if ($success): ?>
          <div class="alert alert-success"><?= esc($success) ?></div>
      <?php endif; ?>
      
      <?php if (!empty($errors)): ?>
          <div class="alert alert-error">
              <?php foreach ($errors as $e) echo '<div>'.esc($e).'</div>'; ?>
          </div>
      <?php endif; ?>

      <div class="settings-grid">
        <!-- General Settings -->
        <div class="settings-card">
          <div class="card-header">
            <div class="card-icon">⚙️</div>
            <h2 class="card-title">General Settings</h2>
          </div>

          <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= esc($csrf) ?>">

            <div class="form-group">
              <label for="site_title">Site Title</label>
              <input type="text" id="site_title" name="site_title" value="<?= esc($settings['site_title'] ?? '') ?>" placeholder="Your website name">
            </div>

            <div class="form-group">
              <label>Site Logo</label>
              
              <?php if (!empty($settings['site_logo'])): ?>
              <div class="current-image">
                <div class="image-option-title">📷 Current Logo</div>
                <img src="<?= esc($settings['site_logo']) ?>" alt="Current site logo" onerror="this.style.display='none'">
                <div style="color: var(--muted); font-size: 13px; margin-top: 8px;">
                    Current logo: <?= esc($settings['site_logo']) ?>
                </div>
              </div>
              <?php endif; ?>

              <div class="image-options">
                  <div class="image-option">
                      <div class="image-option-title">📁 Upload Logo</div>
                      <div class="file-upload">
                          <input type="file" id="site_logo_file" name="site_logo" class="file-input" accept="image/*">
                          <label for="site_logo_file" class="file-label">
                              Choose Logo File
                          </label>
                          <div class="file-name" id="site_logo_file_name">No file chosen</div>
                      </div>
                      <div class="option-note">Preferred: 200×60px (PNG, JPG, WEBP)</div>
                  </div>
                  
                  <div class="image-option">
                      <div class="image-option-title">🔗 Use Logo URL</div>
                      <input type="url" id="site_logo_url" name="site_logo_url" 
                             value="<?= esc($settings['site_logo'] ?? '') ?>" 
                             placeholder="https://example.com/logo.png">
                      <div class="option-note">Paste direct image URL</div>
                  </div>
              </div>
            </div>

            <div class="form-group">
              <label>Header Image</label>
              
              <?php if (!empty($settings['site_header'])): ?>
              <div class="current-image">
                <div class="image-option-title">🏞️ Current Header</div>
                <img src="<?= esc($settings['site_header']) ?>" alt="Current header image" onerror="this.style.display='none'">
                <div style="color: var(--muted); font-size: 13px; margin-top: 8px;">
                    Current header: <?= esc($settings['site_header']) ?>
                </div>
              </div>
              <?php endif; ?>

              <div class="image-options">
                  <div class="image-option">
                      <div class="image-option-title">📁 Upload Header</div>
                      <div class="file-upload">
                          <input type="file" id="site_header_file" name="site_header" class="file-input" accept="image/*">
                          <label for="site_header_file" class="file-label">
                              Choose Header File
                          </label>
                          <div class="file-name" id="site_header_file_name">No file chosen</div>
                      </div>
                      <div class="option-note">Preferred: 1600×400px (PNG, JPG, WEBP)</div>
                  </div>
                  
                  <div class="image-option">
                      <div class="image-option-title">🔗 Use Header URL</div>
                      <input type="url" id="site_header_url" name="site_header_url" 
                             value="<?= esc($settings['site_header'] ?? '') ?>" 
                             placeholder="https://example.com/header.jpg">
                      <div class="option-note">Paste direct image URL</div>
                  </div>
              </div>
            </div>

            <div class="form-group">
              <h3 style="margin: 25px 0 15px 0; color: var(--text);">Social Media Links</h3>
              <div class="social-grid">
                <?php foreach (['telegram','whatsapp','twitter','facebook'] as $s): 
                  $enabled = ($settings[$s.'_enabled'] ?? '0') === '1';
                  $url = $settings['social_'.$s.'_url'] ?? '';
                ?>
                  <div class="social-item">
                    <input class="social-checkbox" type="checkbox" id="<?= $s ?>_enabled" name="<?= $s ?>_enabled" <?= $enabled ? 'checked' : '' ?>>
                    <label for="<?= $s ?>_enabled" class="social-label"><?= ucfirst($s) ?></label>
                    <input type="url" class="social-input" name="<?= $s ?>_url" value="<?= esc($url) ?>" placeholder="https://...">
                  </div>
                <?php endforeach; ?>
              </div>
            </div>

            <button class="save-btn" type="submit">💾 Save All Settings</button>
          </form>
        </div>
      </div>
    </main>
  </div>

  <script>
    // File input handlers for logo
    const logoFileInput = document.getElementById('site_logo_file');
    const logoFileName = document.getElementById('site_logo_file_name');
    
    logoFileInput.addEventListener('change', function() {
        if (this.files.length > 0) {
            logoFileName.textContent = this.files[0].name;
            logoFileName.style.color = 'var(--text)';
        } else {
            logoFileName.textContent = 'No file chosen';
            logoFileName.style.color = 'var(--muted)';
        }
    });

    // File input handlers for header
    const headerFileInput = document.getElementById('site_header_file');
    const headerFileName = document.getElementById('site_header_file_name');
    
    headerFileInput.addEventListener('change', function() {
        if (this.files.length > 0) {
            headerFileName.textContent = this.files[0].name;
            headerFileName.style.color = 'var(--text)';
        } else {
            headerFileName.textContent = 'No file chosen';
            headerFileName.style.color = 'var(--muted)';
        }
    });

    // Toggle URL inputs based on checkbox state
    document.querySelectorAll('.social-checkbox').forEach(function(checkbox) {
        const urlInput = checkbox.parentElement.querySelector('.social-input');
        
        function toggleUrlInput() {
            urlInput.disabled = !checkbox.checked;
            if (!checkbox.checked) {
                urlInput.value = '';
            }
        }
        
        checkbox.addEventListener('change', toggleUrlInput);
        toggleUrlInput(); // Initialize on page load
    });
  </script>
</body>
</html>