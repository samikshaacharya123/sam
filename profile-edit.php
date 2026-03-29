<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Edit Profile - Gharsahayogi';
$pdo = db();
$uid = (int)current_user_id();

$stmt = $pdo->prepare("SELECT full_name, email, phone, address FROM users WHERE id=:id LIMIT 1");
$stmt->execute([':id' => $uid]);
$row = $stmt->fetch();
if (!$row) {
    flash_set('error', 'Profile not found.');
    redirect('/gharsahayogi/profile.php');
}

$errors = [];
$fullName = (string)$row['full_name'];
$phone = (string)($row['phone'] ?? '');
$address = (string)($row['address'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['_csrf'] ?? null;
    if (!csrf_verify(is_string($token) ? $token : null)) {
        $errors[] = 'Security check failed. Please refresh and try again.';
    }

    $fullName = sanitize_string($_POST['full_name'] ?? '');
    $phone = sanitize_phone($_POST['phone'] ?? '');
    $address = sanitize_string($_POST['address'] ?? '');

    if ($fullName === '' || mb_strlen($fullName) < 3) $errors[] = 'Full name must be at least 3 characters.';
    if ($phone !== '' && (mb_strlen($phone) < 7 || mb_strlen($phone) > 20)) $errors[] = 'Phone number is invalid.';
    if ($address !== '' && mb_strlen($address) < 5) $errors[] = 'Address must be at least 5 characters (or leave empty).';

    if (!$errors) {
        $upd = $pdo->prepare("UPDATE users SET full_name=:n, phone=:p, address=:a, updated_at=NOW() WHERE id=:id");
        $upd->execute([
            ':n' => $fullName,
            ':p' => ($phone !== '' ? $phone : null),
            ':a' => ($address !== '' ? $address : null),
            ':id' => $uid,
        ]);

        // Keep session name in sync for navbar
        $_SESSION['user']['full_name'] = $fullName;
        $_SESSION['user']['phone'] = $phone;

        log_activity($uid, 'profile_update', 'User updated profile.');
        flash_set('success', 'Profile updated successfully.');
        redirect('/gharsahayogi/profile.php');
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-7">
      <div class="d-flex justify-content-between align-items-end mb-3">
        <div>
          <h1 class="h4 mb-1">Edit profile</h1>
          <div class="text-muted small">Update your name, phone, and address.</div>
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
              <label class="form-label">Full name</label>
              <input class="form-control" name="full_name" required value="<?= e($fullName) ?>">
            </div>
            <div class="mb-3">
              <label class="form-label">Phone (optional)</label>
              <input class="form-control" name="phone" value="<?= e($phone) ?>">
            </div>
            <div class="mb-3">
              <label class="form-label">Address (optional)</label>
              <textarea class="form-control" rows="2" name="address"><?= e($address) ?></textarea>
            </div>
            <button class="btn btn-primary w-100" type="submit">Save changes</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

