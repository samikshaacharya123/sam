<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'My Profile - Gharsahayogi';
$pdo = db();
$uid = (int)current_user_id();

$stmt = $pdo->prepare("SELECT id, full_name, email, phone, address, role, status, created_at FROM users WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $uid]);
$userRow = $stmt->fetch();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="container py-5">
  <div class="d-flex justify-content-between align-items-end mb-4">
    <div>
      <h1 class="h4 mb-1">My Profile</h1>
      <div class="text-muted small">Your account information.</div>
    </div>
    <div class="d-flex gap-2">
      <a class="btn btn-outline-primary" href="/gharsahayogi/change-password.php">Change password</a>
      <a class="btn btn-primary" href="/gharsahayogi/profile-edit.php">Edit profile</a>
    </div>
  </div>

  <?php if (!$userRow): ?>
    <div class="alert alert-danger">Could not load your profile.</div>
  <?php else: ?>
    <div class="card shadow-sm">
      <div class="card-body p-4">
        <div class="row g-3">
          <div class="col-md-6">
            <div class="text-muted small">Full name</div>
            <div class="fw-semibold"><?= e($userRow['full_name']) ?></div>
          </div>
          <div class="col-md-6">
            <div class="text-muted small">Email</div>
            <div class="fw-semibold"><?= e($userRow['email']) ?></div>
          </div>
          <div class="col-md-6">
            <div class="text-muted small">Phone</div>
            <div class="fw-semibold"><?= e((string)($userRow['phone'] ?? '—')) ?></div>
          </div>
          <div class="col-md-6">
            <div class="text-muted small">Account status</div>
            <div class="fw-semibold"><?= e($userRow['status']) ?></div>
          </div>
          <div class="col-12">
            <div class="text-muted small">Address</div>
            <div class="fw-semibold"><?= e((string)($userRow['address'] ?? '—')) ?></div>
          </div>
          <div class="col-12">
            <div class="text-muted small">Member since</div>
            <div class="fw-semibold"><?= e((string)$userRow['created_at']) ?></div>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

