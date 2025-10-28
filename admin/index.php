<?php
// admin/index.php  (login page)

session_start();

// Если уже авторизован - редирект на dashboard
if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

// подключаем конфиг и auth helpers
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

// Settings
$site_logo = get_setting($pdo, 'site_logo') ?: '/images/default-logo.png';
$site_header = get_setting($pdo, 'site_header') ?: '/images/default-header.jpg';
$site_title = get_setting($pdo, 'site_title') ?: 'AutoWorld';
$settings = get_all_settings($pdo);

// Попытка автологина по remember cookie
if (function_exists('auth_auto_login')) {
    try {
        if (auth_auto_login($pdo) && !empty($_SESSION['user_id'])) {
            header('Location: dashboard.php');
            exit;
        }
    } catch (Throwable $e) {
        // не фаталить; можно логировать если есть функция логирования
        if (function_exists('app_log')) app_log('auth_auto_login error: ' . $e->getMessage());
    }
}

// Rate limit (простая реализация в сессии)
$MAX_ATTEMPTS = 8;
$WINDOW_SECONDS = 300; // 5 минут
if (!isset($_SESSION['login_attempts'])) $_SESSION['login_attempts'] = ['count' => 0, 'first_at' => time()];
if (time() - $_SESSION['login_attempts']['first_at'] > $WINDOW_SECONDS) {
    $_SESSION['login_attempts'] = ['count' => 0, 'first_at' => time()];
}

$errors = [];
$info = '';

// CSRF token
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
$csrf = $_SESSION['csrf_token'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // basic rate-limit
    if ($_SESSION['login_attempts']['count'] >= $MAX_ATTEMPTS) {
        $errors[] = 'Too many attempts. Please wait a few minutes and try again.';
    } else {
        // verify CSRF
        if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            $errors[] = 'Invalid form submission.';
        } else {
            $username = trim((string)($_POST['username'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $remember = isset($_POST['remember']) && $_POST['remember'] === '1';

            if ($username === '' || $password === '') {
                $errors[] = 'Please enter username and password.';
            } else {
                try {
                    // auth_attempt_login should return true on success or string message on failure
                    if (function_exists('auth_attempt_login')) {
                        $res = auth_attempt_login($pdo, $username, $password, $remember);
                        if ($res === true) {
                            // successful login
                            $_SESSION['login_attempts'] = ['count' => 0, 'first_at' => time()];
                            header('Location: dashboard.php');
                            exit;
                        } else {
                            $errors[] = is_string($res) ? $res : 'Invalid username or password.';
                        }
                    } else {
                        // fallback simple check if auth helper missing (very unlikely)
                        $errors[] = 'Authentication module not available.';
                    }
                } catch (Throwable $e) {
                    $errors[] = 'Login failed due to server error.';
                    if (function_exists('app_log')) app_log('auth_attempt_login error: ' . $e->getMessage());
                }
            }
        }

        // increment attempts
        $_SESSION['login_attempts']['count']++;
    }
}
?><!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>Admin Login — AutoWorld</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="/css/style.css">
  <style>
    :root{
      --panel:#121214; --accent:#c2185b; --accent-dark:#9b1746; --text:#eaeaea; --muted:#9a9a9a; --input-bg:#0f0f10;
    }
    html,body{height:100%;margin:0;background:linear-gradient(180deg,#070708,#050506);font-family:system-ui,Arial,Helvetica,sans-serif;color:var(--text);-webkit-font-smoothing:antialiased}
    .login-wrap{display:flex;align-items:center;justify-content:center;min-height:100vh;padding:20px}
    .login-card{width:100%;max-width:460px;background:var(--panel);border-radius:12px;padding:28px;box-shadow:0 12px 40px rgba(0,0,0,.6)}
    .logo-row{display:flex;align-items:center;gap:12px;margin-bottom:18px}
    .logo-row img{height:44px;border-radius:6px}
    h1{margin:0;font-size:20px}
    p.lead{color:var(--muted);margin:6px 0 18px;font-size:13px}
    label{display:block;color:var(--muted);font-weight:600;margin-bottom:8px}
    input[type="text"], input[type="password"]{width:100%;padding:12px;border-radius:8px;border:1px solid rgba(255,255,255,0.03);background:var(--input-bg);color:var(--text);margin-bottom:12px;outline:none}
    .row{display:flex;align-items:center;justify-content:space-between;gap:12px}
    .checkbox{accent-color:var(--accent);width:18px;height:18px}
    .btn{background:linear-gradient(180deg,var(--accent),var(--accent-dark));color:#fff;padding:10px 14px;border-radius:10px;border:0;font-weight:700;cursor:pointer}
    .error{background:#2b131a;color:#ffb8b8;padding:10px;border-radius:8px;margin-bottom:12px}
    .muted{color:var(--muted);font-size:13px}
    .footer-note{margin-top:14px;text-align:center;color:var(--muted);font-size:13px}
    a.link-muted{color:var(--muted);text-decoration:none}
    .inline-link{color:var(--accent);text-decoration:none;font-weight:700}
    @media (max-width:480px){ .login-card{padding:18px} }
  </style>
</head>
<body>
  <div class="login-wrap">
    <div class="login-card" role="main" aria-labelledby="loginTitle">
      <div class="logo-row">
        <a href="/" title="Home" style="display:flex;align-items:center;text-decoration:none;color:inherit;">
          <img src="/images/default-logo.png" alt="logo" onerror="this.style.display='none'">
          <div>
            <h1 id="loginTitle">Admin — AutoWorld</h1>
            <div class="muted" style="font-size:13px">Sign in to manage the site</div>
          </div>
        </a>
      </div>

      <?php if (!empty($errors)): ?>
        <div class="error" role="alert">
          <?php foreach ($errors as $e) echo '<div>'.htmlspecialchars($e).'</div>'; ?>
        </div>
      <?php endif; ?>

      <form method="post" action="" autocomplete="off" novalidate>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
        <label for="username">Username</label>
        <input id="username" name="username" type="text" autocomplete="username" required>

        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>

        <div class="row" style="margin-top:8px;">
          <label style="display:flex;align-items:center;gap:8px;font-weight:600;color:var(--muted);margin:0">
            <input class="checkbox" type="checkbox" name="remember" value="1"> Remember me
          </label>
          <a class="link-muted" href="#" onclick="alert('Contact site admin to reset password.');return false;">Need help?</a>
        </div>

        <div style="display:flex;justify-content:flex-end;margin-top:18px;">
          <button type="submit" class="btn">Sign in</button>
        </div>
      </form>

      <div class="footer-note">
        <small>Secure admin access — keep your credentials private.</small>
      </div>
    </div>
  </div>
</body>
</html>