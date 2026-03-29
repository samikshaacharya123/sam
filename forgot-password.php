<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Forgot Password - Gharsahayogi';
$pdo = db();

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['_csrf'] ?? null;
    if (!csrf_verify(is_string($token) ? $token : null)) {
        $errors[] = 'Security check failed. Please refresh and try again.';
    }

    $email = sanitize_email($_POST['email'] ?? '');
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    // Local academic version: do not send email; just show generic message.
    if (!$errors) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email=:e LIMIT 1");
        $stmt->execute([':e' => $email]);
        $u = $stmt->fetch();

        if ($u) {
            log_activity((int)$u['id'], 'forgot_password', 'User requested password reset (local flow).');
        } else {
            log_activity(null, 'forgot_password', "Password reset requested for unknown email {$email}.");
        }

        flash_set('success', 'If the email exists, password reset instructions would be sent. (Local demo flow)');
        redirect('/gharsahayogi/login.php');
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-5">
      <div class="card shadow-sm">
        <div class="card-body p-4">
          <h1 class="h4 mb-2">Forgot password</h1>
          <p class="text-muted small mb-4">Local academic version: shows a generic response for privacy.</p>

          <?php if ($errors): ?>
            <div class="alert alert-danger">
              <ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
            </div>
          <?php endif; ?>

          <form method="post" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" required value="<?= e($email) ?>">
            </div>
            <button class="btn btn-primary w-100" type="submit">Request reset</button>
          </form>

          <div class="mt-3 small">
            Back to <a href="/gharsahayogi/login.php">Login</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

