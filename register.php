<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('/gharsahayogi/dashboard.php');
}

$pageTitle = 'Register - Gharsahayogi';

$errors = [];
$old = [
    'full_name' => '',
    'email' => '',
    'phone' => '',
    'address' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['_csrf'] ?? null;
    if (!csrf_verify(is_string($token) ? $token : null)) {
        $errors[] = 'Security check failed. Please refresh and try again.';
    }

    $fullName = sanitize_string($_POST['full_name'] ?? '');
    $email = sanitize_email($_POST['email'] ?? '');
    $phone = sanitize_phone($_POST['phone'] ?? '');
    $address = sanitize_string($_POST['address'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    $old = [
        'full_name' => $fullName,
        'email' => $email,
        'phone' => $phone,
        'address' => $address,
    ];

    if ($fullName === '' || mb_strlen($fullName) < 3) {
        $errors[] = 'Full name must be at least 3 characters.';
    }

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($phone !== '' && (mb_strlen($phone) < 7 || mb_strlen($phone) > 20)) {
        $errors[] = 'Please enter a valid phone number.';
    }

    if ($password === '' || mb_strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }

    if ($password !== $confirm) {
        $errors[] = 'Password and confirm password do not match.';
    }

    if (!$errors) {
        $pdo = db();

        // Duplicate email prevention
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        if ($stmt->fetch()) {
            $errors[] = 'An account with this email already exists. Please log in.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            if ($hash === false) {
                $errors[] = 'Could not process password. Please try again.';
            } else {
                $insert = $pdo->prepare(
                    'INSERT INTO users (full_name, email, phone, password_hash, address, role, status)
                     VALUES (:full_name, :email, :phone, :password_hash, :address, :role, :status)'
                );
                $insert->execute([
                    ':full_name' => $fullName,
                    ':email' => $email,
                    ':phone' => ($phone !== '' ? $phone : null),
                    ':password_hash' => $hash,
                    ':address' => ($address !== '' ? $address : null),
                    ':role' => 'user',
                    ':status' => 'active',
                ]);

                $newUserId = (int)$pdo->lastInsertId();
                log_activity($newUserId, 'signup', 'User registered an account.');

                // Auto-login after signup
                attempt_login($email, $password);

                flash_set('success', 'Registration successful. Welcome to Gharsahayogi!');
                redirect('/gharsahayogi/dashboard.php');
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
      <div class="card shadow-sm">
        <div class="card-body p-4">
          <h1 class="h4 mb-3">Create your account</h1>
          <p class="text-muted small mb-4">Register to book household services and manage your bookings.</p>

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
              <label class="form-label">Full Name</label>
              <input type="text" name="full_name" class="form-control" required value="<?= e($old['full_name']) ?>">
            </div>

            <div class="mb-3">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" required value="<?= e($old['email']) ?>">
            </div>

            <div class="mb-3">
              <label class="form-label">Phone (optional)</label>
              <input type="text" name="phone" class="form-control" value="<?= e($old['phone']) ?>">
            </div>

            <div class="mb-3">
              <label class="form-label">Address (optional)</label>
              <textarea name="address" class="form-control" rows="2"><?= e($old['address']) ?></textarea>
            </div>

            <div class="mb-3">
              <label class="form-label">Password</label>
              <input type="password" name="password" class="form-control" required minlength="8">
              <div class="form-text">Minimum 8 characters.</div>
            </div>

            <div class="mb-3">
              <label class="form-label">Confirm Password</label>
              <input type="password" name="confirm_password" class="form-control" required minlength="8">
            </div>

            <button class="btn btn-primary w-100" type="submit">Register</button>
          </form>

          <div class="mt-3 small">
            Already have an account? <a href="/gharsahayogi/login.php">Login here</a>.
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

