<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

// If already logged in as admin, go to admin dashboard
if (is_logged_in() && is_admin()) {
    redirect('/gharsahayogi/admin/dashboard.php');
}

// If logged in but not admin, block and log
if (is_logged_in() && !is_admin()) {
    $uid = current_user_id();
    log_activity($uid, 'admin_login_failed', 'Non-admin attempted to access admin login while logged in.');
    flash_set('error', 'You do not have admin access.');
    redirect('/gharsahayogi/dashboard.php');
}

$pageTitle = 'Admin Login - Gharsahayogi';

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
            if (!is_admin()) {
                $uid = current_user_id();
                log_activity($uid, 'admin_login_failed', 'User authenticated but is not an admin.');
                logout_user();
                $errors[] = 'Admin credentials required.';
            } else {
                log_admin_action((int)current_user_id(), 'admin_login', 'Admin logged in.');
                flash_set('success', 'Welcome, Admin.');
                redirect('/gharsahayogi/admin/dashboard.php');
            }
        } else {
            // attempt_login already logs login_failed
            log_activity(null, 'admin_login_failed', "Failed admin login attempt for {$email}.");
            $errors[] = 'Invalid admin email or password.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
// Use public navbar for now (Phase 4 will add admin layout)
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-5">
      <div class="card shadow-sm border-0">
        <div class="card-body p-4">
          <h1 class="h4 mb-2">Admin Login</h1>
          <p class="text-muted small mb-4">Authorized admins only.</p>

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
              <label class="form-label">Admin Email</label>
              <input type="email" name="email" class="form-control" required value="<?= e($email) ?>">
            </div>

            <div class="mb-3">
              <label class="form-label">Password</label>
              <input type="password" name="password" class="form-control" required>
            </div>

            <button class="btn btn-primary w-100" type="submit">Login as Admin</button>
          </form>

          <div class="mt-3 small">
            Back to user login: <a href="/gharsahayogi/login.php">User Login</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

