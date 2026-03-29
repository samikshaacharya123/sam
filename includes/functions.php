<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

/**
 * Output escaping (XSS protection for HTML contexts).
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Basic input sanitization (server-side validation still required).
 */
function sanitize_string(?string $value): string
{
    $value = trim((string)$value);
    $value = preg_replace('/\s+/', ' ', $value) ?? $value;
    return $value;
}

function sanitize_email(?string $value): string
{
    $value = strtolower(trim((string)$value));
    return filter_var($value, FILTER_SANITIZE_EMAIL) ?: '';
}

function sanitize_phone(?string $value): string
{
    $value = preg_replace('/[^\d+]/', '', (string)$value) ?? '';
    return trim($value);
}

/**
 * Redirect helper.
 */
function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

/**
 * Session utilities.
 */
function session_get(string $key, mixed $default = null): mixed
{
    return $_SESSION[$key] ?? $default;
}

function session_set(string $key, mixed $value): void
{
    $_SESSION[$key] = $value;
}

function session_forget(string $key): void
{
    unset($_SESSION[$key]);
}

/**
 * Flash messages.
 */
function flash_set(string $key, string $message): void
{
    $_SESSION['_flash'][$key] = $message;
}

function flash_get(string $key, string $default = ''): string
{
    if (!isset($_SESSION['_flash'][$key])) {
        return $default;
    }
    $msg = (string)$_SESSION['_flash'][$key];
    unset($_SESSION['_flash'][$key]);
    return $msg;
}

/**
 * CSRF protection (token stored in session).
 */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(?string $token): bool
{
    if (empty($_SESSION['_csrf']) || empty($token)) {
        return false;
    }
    return hash_equals((string)$_SESSION['_csrf'], (string)$token);
}

/**
 * Client IP address (best-effort for local dev).
 */
function client_ip(): string
{
    // XAMPP local dev typically uses REMOTE_ADDR (127.0.0.1).
    return (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
}

/**
 * Current user helpers (based on session).
 */
function current_user_id(): ?int
{
    $id = $_SESSION['user']['id'] ?? null;
    return is_numeric($id) ? (int)$id : null;
}

function current_user(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

function is_logged_in(): bool
{
    return current_user_id() !== null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user && ($user['role'] ?? null) === 'admin';
}

/**
 * Activity logging helpers.
 * Logs are intentionally resilient: failures should not break user flow.
 */
function log_activity(?int $userId, string $actionType, string $description): void
{
    try {
        $pdo = db();
        $stmt = $pdo->prepare(
            'INSERT INTO activity_logs (user_id, action_type, description, ip_address)
             VALUES (:user_id, :action_type, :description, :ip_address)'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':action_type' => $actionType,
            ':description' => $description,
            ':ip_address' => client_ip(),
        ]);
    } catch (Throwable $e) {
        // Fail silently in production; for academic/local dev, you may debug if needed.
    }
}

function log_admin_action(int $adminId, string $actionType, string $description): void
{
    try {
        $pdo = db();
        $stmt = $pdo->prepare(
            'INSERT INTO admin_logs (admin_id, action_type, description)
             VALUES (:admin_id, :action_type, :description)'
        );
        $stmt->execute([
            ':admin_id' => $adminId,
            ':action_type' => $actionType,
            ':description' => $description,
        ]);
    } catch (Throwable $e) {
        // Fail silently.
    }
}

/**
 * Simple image upload handler.
 * - $field: name of <input type="file">
 * - $targetDir: absolute path to upload directory
 * Returns stored filename on success, or null if nothing uploaded / invalid.
 */
function handle_image_upload(string $field, string $targetDir, array $allowedExt = ['jpg','jpeg','png','webp']): ?string
{
    if (empty($_FILES[$field]['name']) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if (($_FILES[$field]['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return null;
    }

    $tmpPath = (string)($_FILES[$field]['tmp_name'] ?? '');
    $origName = (string)($_FILES[$field]['name'] ?? '');
    $ext = strtolower((string)pathinfo($origName, PATHINFO_EXTENSION));

    if ($tmpPath === '' || $origName === '' || !in_array($ext, $allowedExt, true)) {
        return null;
    }

    if (!is_dir($targetDir)) {
        @mkdir($targetDir, 0777, true);
    }

    $fileName = uniqid('prov_', true) . '.' . $ext;
    $dest = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $fileName;

    if (!move_uploaded_file($tmpPath, $dest)) {
        return null;
    }

    return $fileName;
}

