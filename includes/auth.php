<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/**
 * Start secure-ish session for local XAMPP usage.
 * (HTTPS-only cookie flags will be applied automatically when HTTPS is used.)
 */
function ensure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

    session_name('gharsahayogi_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

ensure_session();

/**
 * Require a logged-in user (redirect to login page).
 */
function require_login(): void
{
    if (!is_logged_in()) {
        flash_set('error', 'Please log in to continue.');
        redirect('/gharsahayogi/login.php');
    }
}

/**
 * Require admin role (redirect to admin login).
 */
function require_admin(): void
{
    if (!is_logged_in() || !is_admin()) {
        flash_set('error', 'Admin access required.');
        redirect('/gharsahayogi/admin/login.php');
    }
}

/**
 * Attempt login using email+password.
 * Returns true on success, false on failure.
 */
function attempt_login(string $email, string $password): bool
{
    $email = sanitize_email($email);
    $password = (string)$password;

    if ($email === '' || $password === '') {
        return false;
    }

    $pdo = db();
    $stmt = $pdo->prepare('SELECT id, full_name, email, phone, password_hash, role, status, profile_image FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (!$user) {
        log_activity(null, 'login_failed', "Failed login attempt for {$email} (user not found).");
        return false;
    }

    if (($user['status'] ?? 'active') !== 'active') {
        log_activity((int)$user['id'], 'login_failed', "Failed login attempt for {$email} (status not active).");
        return false;
    }

    if (!password_verify($password, (string)$user['password_hash'])) {
        log_activity((int)$user['id'], 'login_failed', "Failed login attempt for {$email} (wrong password).");
        return false;
    }

    // Prevent session fixation
    session_regenerate_id(true);

    unset($user['password_hash']);
    $_SESSION['user'] = $user;

    log_activity((int)$user['id'], 'login', 'User logged in.');

    return true;
}

/**
 * Log out current user.
 */
function logout_user(): void
{
    $uid = current_user_id();
    if ($uid !== null) {
        log_activity($uid, 'logout', 'User logged out.');
    }

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }

    session_destroy();
}

