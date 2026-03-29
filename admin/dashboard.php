<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pageTitle = 'Admin Dashboard - Gharsahayogi';
$pdo = db();
$adminId = (int)current_user_id();

// Dashboard statistics
$stats = [];
$stats['total_users'] = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();
$stats['total_admins'] = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
$stats['total_categories'] = (int)$pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
$stats['total_providers'] = (int)$pdo->query("SELECT COUNT(*) FROM providers")->fetchColumn();
$stats['approved_providers'] = (int)$pdo->query("SELECT COUNT(*) FROM providers WHERE approval_status='approved'")->fetchColumn();
$stats['pending_provider_approvals'] = (int)$pdo->query("SELECT COUNT(*) FROM providers WHERE approval_status='pending'")->fetchColumn();
$stats['total_services'] = (int)$pdo->query("SELECT COUNT(*) FROM services")->fetchColumn();
$stats['total_bookings'] = (int)$pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$stats['pending_bookings'] = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_status='pending'")->fetchColumn();
$stats['active_bookings'] = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_status IN ('confirmed','in_progress')")->fetchColumn();
$stats['completed_bookings'] = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_status='completed'")->fetchColumn();
$stats['total_reviews'] = (int)$pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();

$recentBookings = $pdo->query(
    "SELECT b.id, b.booking_date, b.booking_time, b.booking_status, b.total_amount, b.created_at,
            u.full_name AS user_name,
            p.full_name AS provider_name,
            s.service_title
     FROM bookings b
     JOIN users u ON u.id=b.user_id
     JOIN providers p ON p.id=b.provider_id
     JOIN services s ON s.id=b.service_id
     ORDER BY b.created_at DESC
     LIMIT 8"
)->fetchAll();

$recentActivity = $pdo->query(
    "SELECT id, user_id, action_type, description, ip_address, created_at
     FROM activity_logs
     ORDER BY created_at DESC
     LIMIT 10"
)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-5">
  <div class="d-flex justify-content-between align-items-end mb-4">
    <div>
      <h1 class="h4 mb-1">Admin Dashboard</h1>
      <div class="text-muted small">Overview and quick actions.</div>
    </div>
    <div class="d-flex gap-2">
      <a class="btn btn-outline-primary" href="/gharsahayogi/admin/view-logs.php">View logs</a>
      <a class="btn btn-primary" href="/gharsahayogi/admin/manage-bookings.php">Manage bookings</a>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Users</div><div class="fs-3 fw-semibold"><?= $stats['total_users'] ?></div></div></div></div>
    <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Providers</div><div class="fs-3 fw-semibold"><?= $stats['total_providers'] ?></div><div class="small text-muted">Pending: <?= $stats['pending_provider_approvals'] ?></div></div></div></div>
    <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Bookings</div><div class="fs-3 fw-semibold"><?= $stats['total_bookings'] ?></div><div class="small text-muted">Pending: <?= $stats['pending_bookings'] ?></div></div></div></div>
    <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Reviews</div><div class="fs-3 fw-semibold"><?= $stats['total_reviews'] ?></div></div></div></div>
  </div>

  <div class="row g-3 mt-1">
    <div class="col-lg-6">
      <div class="card shadow-sm">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="fw-semibold">Quick links</div>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-sm btn-outline-primary" href="/gharsahayogi/admin/manage-users.php">Users</a>
            <a class="btn btn-sm btn-outline-primary" href="/gharsahayogi/admin/manage-categories.php">Categories</a>
            <a class="btn btn-sm btn-outline-primary" href="/gharsahayogi/admin/manage-providers.php">Providers</a>
            <a class="btn btn-sm btn-outline-primary" href="/gharsahayogi/admin/manage-services.php">Services</a>
            <a class="btn btn-sm btn-outline-primary" href="/gharsahayogi/admin/manage-bookings.php">Bookings</a>
            <a class="btn btn-sm btn-outline-primary" href="/gharsahayogi/admin/manage-reviews.php">Reviews</a>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="card shadow-sm">
        <div class="card-body">
          <div class="text-muted small">Admin</div>
          <div class="fw-semibold"><?= e((string)(current_user()['full_name'] ?? '')) ?></div>
          <div class="small text-muted"><?= e((string)(current_user()['email'] ?? '')) ?></div>
          <?php log_admin_action($adminId, 'admin_dashboard_view', 'Admin viewed dashboard.'); ?>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-3 mt-1">
    <div class="col-lg-7">
      <div class="card shadow-sm">
        <div class="card-body p-0">
          <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
            <div class="fw-semibold">Recent bookings</div>
            <a class="small" href="/gharsahayogi/admin/manage-bookings.php">Open</a>
          </div>
          <div class="table-responsive">
            <table class="table mb-0">
              <thead class="table-light">
                <tr>
                  <th>ID</th><th>User</th><th>Provider</th><th>Service</th><th>Date</th><th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!$recentBookings): ?>
                  <tr><td colspan="6" class="p-3 text-muted">No bookings yet.</td></tr>
                <?php else: foreach ($recentBookings as $b): ?>
                  <tr>
                    <td>#<?= (int)$b['id'] ?></td>
                    <td><?= e($b['user_name']) ?></td>
                    <td><?= e($b['provider_name']) ?></td>
                    <td><?= e($b['service_title']) ?></td>
                    <td><?= e($b['booking_date']) ?> <?= e(substr((string)$b['booking_time'], 0, 5)) ?></td>
                    <td><span class="badge text-bg-secondary"><?= e($b['booking_status']) ?></span></td>
                  </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="card shadow-sm">
        <div class="card-body p-0">
          <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
            <div class="fw-semibold">Recent activity</div>
            <a class="small" href="/gharsahayogi/admin/view-logs.php">All logs</a>
          </div>
          <div class="p-3 vstack gap-2">
            <?php if (!$recentActivity): ?>
              <div class="text-muted">No logs yet.</div>
            <?php else: foreach ($recentActivity as $l): ?>
              <div class="border rounded-3 p-2 bg-light">
                <div class="small fw-semibold"><?= e($l['action_type']) ?></div>
                <div class="small text-muted"><?= e(mb_strimwidth((string)$l['description'], 0, 120, '…')) ?></div>
                <div class="small text-muted"><?= e((string)$l['created_at']) ?> • <?= e((string)($l['ip_address'] ?? '')) ?></div>
              </div>
            <?php endforeach; endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

