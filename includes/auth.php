<?php
// includes/auth.php
// Authentication helpers (PDO-based). Provides:
//  - auth_attempt_login(PDO $pdo, string $username, string $password, bool $remember = false)
//  - auth_auto_login(PDO $pdo)
//  - auth_logout(PDO $pdo = null)
//  - login_user(PDO $pdo, string $username, string $password)  // backward-compatible wrapper
//
// Requires: table `users` with columns at least:
//   id INT, username VARCHAR(...), password_hash VARCHAR(...), remember_token_hash VARCHAR(255) NULL

if (session_status() === PHP_SESSION_NONE) session_start();

/**
 * Generate cookie params array depending on environment.
 */
function _auth_cookie_params(): array {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
    return [
        'lifetime' => 60*60*24*30, // 30 days
        'path' => '/',
        'domain' => '',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

/**
 * Set remember cookie (uid:token)
 */
function _auth_set_remember_cookie(int $uid, string $token) {
    $params = _auth_cookie_params();
    $value = $uid . ':' . $token;
    if (PHP_VERSION_ID >= 70300) {
        setcookie('remember_admin', $value, [
            'expires' => time() + $params['lifetime'],
            'path' => $params['path'],
            'domain' => $params['domain'] ?: null,
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'],
        ]);
    } else {
        $cookieStr = 'remember_admin=' . rawurlencode($value) . '; Max-Age=' . $params['lifetime'] . '; Path=' . $params['path'];
        if ($params['domain']) $cookieStr .= '; Domain=' . $params['domain'];
        if ($params['secure']) $cookieStr .= '; Secure';
        if ($params['httponly']) $cookieStr .= '; HttpOnly';
        header('Set-Cookie: ' . $cookieStr, false);
    }
}

/**
 * Clear remember cookie
 */
function _auth_clear_remember_cookie() {
    if (PHP_VERSION_ID >= 70300) {
        setcookie('remember_admin', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'domain' => null,
            'secure' => false,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } else {
        header('Set-Cookie: remember_admin=; Max-Age=0; Path=/; HttpOnly', false);
    }
}

/**
 * Attempt to log user in.
 * Returns true on success, or a string with an error message on failure.
 */
function auth_attempt_login(PDO $pdo, string $username, string $password, bool $remember = false) {
    $username = trim($username);
    if ($username === '') return 'Invalid username or password.';

    $stmt = $pdo->prepare("SELECT id, username, password_hash FROM users WHERE username = ? LIMIT 1");
    if (!$stmt->execute([$username])) {
        return 'Server error (DB).';
    }
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) return 'Invalid username or password.';

    if (!password_verify($password, $user['password_hash'])) {
        return 'Invalid username or password.';
    }

    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['username'] = $user['username'];

    if ($remember) {
        try {
            $token = bin2hex(random_bytes(32));
        } catch (Exception $e) {
            $token = bin2hex(openssl_random_pseudo_bytes(32));
        }
        $hash = password_hash($token, PASSWORD_DEFAULT);
        $upd = $pdo->prepare("UPDATE users SET remember_token_hash = ? WHERE id = ?");
        $upd->execute([$hash, $user['id']]);
        _auth_set_remember_cookie((int)$user['id'], $token);
    } else {
        $upd = $pdo->prepare("UPDATE users SET remember_token_hash = NULL WHERE id = ?");
        $upd->execute([(int)$user['id']]);
        _auth_clear_remember_cookie();
    }

    return true;
}

/**
 * Try to automatically login using remember cookie.
 */
function auth_auto_login(PDO $pdo): bool {
    if (!empty($_SESSION['user_id'])) return true;

    if (empty($_COOKIE['remember_admin'])) return false;

    $v = $_COOKIE['remember_admin'];
    if (strpos($v, ':') === false) return false;
    list($uidPart, $token) = explode(':', $v, 2);
    if (!ctype_digit($uidPart) || !$token) return false;
    $uid = (int)$uidPart;

    $stmt = $pdo->prepare("SELECT id, username, remember_token_hash FROM users WHERE id = ? LIMIT 1");
    if (!$stmt->execute([$uid])) return false;
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user || empty($user['remember_token_hash'])) return false;

    if (!password_verify($token, $user['remember_token_hash'])) {
        try {
            $u = $pdo->prepare("UPDATE users SET remember_token_hash = NULL WHERE id = ?");
            $u->execute([$uid]);
        } catch (Exception $e) { /* ignore */ }
        _auth_clear_remember_cookie();
        return false;
    }

    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['username'] = $user['username'];

    try {
        $newToken = bin2hex(random_bytes(32));
    } catch (Exception $e) {
        $newToken = bin2hex(openssl_random_pseudo_bytes(32));
    }
    $newHash = password_hash($newToken, PASSWORD_DEFAULT);
    try {
        $u2 = $pdo->prepare("UPDATE users SET remember_token_hash = ? WHERE id = ?");
        $u2->execute([$newHash, $user['id']]);
        _auth_set_remember_cookie((int)$user['id'], $newToken);
    } catch (Exception $e) {
        _auth_clear_remember_cookie();
    }

    return true;
}

/**
 * Logout user: clear session and remember cookie.
 */
function auth_logout(PDO $pdo = null): void {
    if (!empty($_SESSION['user_id']) && $pdo instanceof PDO) {
        try {
            $stmt = $pdo->prepare("UPDATE users SET remember_token_hash = NULL WHERE id = ?");
            $stmt->execute([ (int)$_SESSION['user_id'] ]);
        } catch (Exception $e) {
            // ignore
        }
    }

    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"] ?? '/', $params["domain"] ?? '',
            $params["secure"] ?? false, $params["httponly"] ?? true
        );
    }
    session_destroy();
    _auth_clear_remember_cookie();
}

/**
 * Backward-compatible wrapper
 */
function login_user(PDO $pdo, string $username, string $password): bool {
    $res = auth_attempt_login($pdo, $username, $password, false);
    return $res === true;
}