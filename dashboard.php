<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Dashboard - Gharsahayogi';
$pdo = db();
$uid = (int)current_user_id();

// Stats
$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = :uid");
$stmt->execute([':uid' => $uid]);
$totalBookings = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = :uid AND booking_status IN ('pending','confirmed','in_progress')");
$stmt->execute([':uid' => $uid]);
$activeBookings = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = :uid AND booking_status = 'completed'");
$stmt->execute([':uid' => $uid]);
$completedBookings = (int)$stmt->fetchColumn();

// Recent bookings
$recentStmt = $pdo->prepare(
    "SELECT b.id, b.booking_date, b.booking_time, b.total_amount, b.booking_status, b.created_at,
            p.full_name AS provider_name,
            s.service_title
     FROM bookings b
     JOIN providers p ON p.id = b.provider_id
     JOIN services s ON s.id = b.service_id
     WHERE b.user_id = :uid
     ORDER BY b.created_at DESC
     LIMIT 5"
);
$recentStmt->execute([':uid' => $uid]);
$recent = $recentStmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="container py-5">
  <div class="d-flex justify-content-between align-items-end mb-4">
    <div>
      <h1 class="h4 mb-1">Welcome, <?= e((string)(current_user()['full_name'] ?? '')) ?></h1>
      <div class="text-muted small">Manage your bookings and profile.</div>
    </div>
    <a class="btn btn-primary" href="/gharsahayogi/providers.php">Book a service</a>
  </div>

  <div class="row g-3">
    <div class="col-md-4">
      <div class="card shadow-sm">
        <div class="card-body">
          <div class="text-muted small">Total bookings</div>
          <div class="fs-3 fw-semibold"><?= $totalBookings ?></div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card shadow-sm">
        <div class="card-body">
          <div class="text-muted small">Active bookings</div>
          <div class="fs-3 fw-semibold"><?= $activeBookings ?></div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card shadow-sm">
        <div class="card-body">
          <div class="text-muted small">Completed bookings</div>
          <div class="fs-3 fw-semibold"><?= $completedBookings ?></div>
        </div>
      </div>
    </div>
  </div>

  <div class="mt-5 d-flex justify-content-between align-items-end mb-2">
    <div>
      <h2 class="h5 mb-1">Recent bookings</h2>
      <div class="text-muted small">Your latest 5 bookings.</div>
    </div>
    <a class="small" href="/gharsahayogi/bookings.php">View all</a>
  </div>

  <div class="card shadow-sm">
    <div class="card-body p-0">
      <?php if (!$recent): ?>
        <div class="p-4 text-muted">No bookings yet. Browse providers to book your first service.</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table mb-0">
            <thead class="table-light">
              <tr>
                <th>ID</th>
                <th>Service</th>
                <th>Provider</th>
                <th>Date/Time</th>
                <th>Status</th>
                <th class="text-end">Amount</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recent as $b): ?>
                <tr>
                  <td>#<?= (int)$b['id'] ?></td>
                  <td><?= e($b['service_title']) ?></td>
                  <td><?= e($b['provider_name']) ?></td>
                  <td><?= e($b['booking_date']) ?> <?= e(substr((string)$b['booking_time'], 0, 5)) ?></td>
                  <td><span class="badge text-bg-secondary"><?= e($b['booking_status']) ?></span></td>
                  <td class="text-end">Rs. <?= e(number_format((float)$b['total_amount'], 2)) ?></td>
                  <td class="text-end">
                    <a class="btn btn-sm btn-outline-primary" href="/gharsahayogi/bookings.php">Open</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

