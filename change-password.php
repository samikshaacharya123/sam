<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Change Password - Gharsahayogi';
$pdo = db();
$uid = (int)current_user_id();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['_csrf'] ?? null;
    if (!csrf_verify(is_string($token) ? $token : null)) {
        $errors[] = 'Security check failed. Please refresh and try again.';
    }

    $current = (string)($_POST['current_password'] ?? '');
    $new = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if ($current === '' || $new === '' || $confirm === '') $errors[] = 'All fields are required.';
    if ($new !== '' && mb_strlen($new) < 8) $errors[] = 'New password must be at least 8 characters.';
    if ($new !== $confirm) $errors[] = 'New password and confirm password do not match.';

    if (!$errors) {
        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id=:id LIMIT 1");
        $stmt->execute([':id' => $uid]);
        $hash = (string)($stmt->fetchColumn() ?? '');

        if ($hash === '' || !password_verify($current, $hash)) {
            $errors[] = 'Current password is incorrect.';
            log_activity($uid, 'password_change_failed', 'Failed password change attempt (wrong current password).');
        } else {
            $newHash = password_hash($new, PASSWORD_DEFAULT);
            if ($newHash === false) {
                $errors[] = 'Could not process new password. Try again.';
            } else {
                $upd = $pdo->prepare("UPDATE users SET password_hash=:h, updated_at=NOW() WHERE id=:id");
                $upd->execute([':h' => $newHash, ':id' => $uid]);
                log_activity($uid, 'password_change', 'User changed password.');
                flash_set('success', 'Password updated successfully.');
                redirect('/gharsahayogi/profile.php');
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-6">
      <div class="d-flex justify-content-between align-items-end mb-3">
        <div>
          <h1 class="h4 mb-1">Change password</h1>
          <div class="text-muted small">Use a strong password (min 8 chars).</div>
        </div>
        <a class="btn btn-outline-primary" href="/gharsahayogi/profile.php">Back</a>
      </div>

      <?php if ($errors): ?>
        <div class="alert alert-danger">
          <ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>

      <div class="card shadow-sm">
        <div class="card-body p-4">
          <form method="post" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
              <label class="form-label">Current password</label>
              <input type="password" name="current_password" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label">New password</label>
              <input type="password" name="new_password" class="form-control" required minlength="8">
            </div>
            <div class="mb-3">
              <label class="form-label">Confirm new password</label>
              <input type="password" name="confirm_password" class="form-control" required minlength="8">
            </div>
            <button class="btn btn-primary w-100" type="submit">Update password</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

