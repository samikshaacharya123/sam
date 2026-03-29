<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect(is_admin() ? '/gharsahayogi/admin/dashboard.php' : '/gharsahayogi/dashboard.php');
}

$pageTitle = 'Login - Gharsahayogi';

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['_csrf'] ?? null;
    if (!csrf_verify(is_string($token) ? $token : null)) {
        $errors[] = 'Security check failed. Please refresh and try again.';
    }

    $email = sanitize_email($_POST['email'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($password === '') {
        $errors[] = 'Please enter your password.';
    }

    if (!$errors) {
        if (attempt_login($email, $password)) {
            flash_set('success', 'Welcome back!');
            redirect(is_admin() ? '/gharsahayogi/admin/dashboard.php' : '/gharsahayogi/dashboard.php');
        }

        // attempt_login already logs login_failed (user not found / wrong password / inactive)
        $errors[] = 'Invalid email or password.';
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
          <h1 class="h4 mb-3">Login</h1>
          <p class="text-muted small mb-4">Access your dashboard, bookings, and reviews.</p>

          <?php if ($errors): ?>
            <div class="alert alert-danger">
              <ul class="mb-0">
                <?php foreach ($errors as $err): ?>
                  <li><?= e($err) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <form method="post" novalidate>
            <?= csrf_field() ?>

            <div class="mb-3">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" required value="<?= e($email) ?>">
            </div>

            <div class="mb-3">
              <label class="form-label">Password</label>
              <input type="password" name="password" class="form-control" required>
            </div>

            <button class="btn btn-primary w-100" type="submit">Login</button>
          </form>

          <div class="d-flex justify-content-between mt-3 small">
            <a href="/gharsahayogi/forgot-password.php">Forgot password?</a>
            <a href="/gharsahayogi/register.php">Create account</a>
          </div>

          <div class="mt-3 small">
            Admin? <a href="/gharsahayogi/admin/login.php">Login here</a>.
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

