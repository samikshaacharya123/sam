<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pageTitle = 'Manage Bookings - Admin';
$pdo = db();
$adminId = (int)current_user_id();

// Update booking status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['_csrf'] ?? null;
    if (!csrf_verify(is_string($token) ? $token : null)) {
        flash_set('error', 'Security check failed.');
        redirect('/gharsahayogi/admin/manage-bookings.php');
    }

    $action = sanitize_string($_POST['action'] ?? '');
    if ($action === 'status') {
        $bookingId = isset($_POST['booking_id']) && is_numeric($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;
        $status = sanitize_string($_POST['booking_status'] ?? '');
        if ($bookingId <= 0 || !in_array($status, ['pending','confirmed','in_progress','completed','cancelled'], true)) {
            flash_set('error', 'Invalid update.');
            redirect('/gharsahayogi/admin/manage-bookings.php');
        }

        $stmt = $pdo->prepare("UPDATE bookings SET booking_status=:s, updated_at=NOW() WHERE id=:id");
        $stmt->execute([':s' => $status, ':id' => $bookingId]);
        log_admin_action($adminId, 'booking_status_update', "Updated booking #{$bookingId} status to {$status}.");
        log_activity(null, 'booking_status_update', "Admin updated booking #{$bookingId} status to {$status}.");

        flash_set('success', 'Booking status updated.');
        redirect('/gharsahayogi/admin/manage-bookings.php');
    }
}

$q = sanitize_string($_GET['q'] ?? '');
$statusFilter = sanitize_string($_GET['status'] ?? 'all');

$where = "1=1";
$params = [];
if ($q !== '') {
    $where .= " AND (u.full_name LIKE :q OR u.email LIKE :q OR p.full_name LIKE :q OR s.service_title LIKE :q OR b.id LIKE :q)";
    $params[':q'] = '%' . $q . '%';
}
if (in_array($statusFilter, ['pending','confirmed','in_progress','completed','cancelled'], true)) {
    $where .= " AND b.booking_status = :st";
    $params[':st'] = $statusFilter;
}

$stmt = $pdo->prepare(
    "SELECT b.id, b.booking_date, b.booking_time, b.service_address, b.notes, b.total_amount, b.booking_status, b.payment_status, b.created_at,
            u.full_name AS user_name, u.email AS user_email,
            p.full_name AS provider_name,
            s.service_title
     FROM bookings b
     JOIN users u ON u.id=b.user_id
     JOIN providers p ON p.id=b.provider_id
     JOIN services s ON s.id=b.service_id
     WHERE {$where}
     ORDER BY b.created_at DESC"
);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-5">
  <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-3">
    <div>
      <h1 class="h4 mb-1">Manage Bookings</h1>
      <div class="text-muted small">Search bookings and update status workflow.</div>
    </div>
    <form class="d-flex flex-wrap gap-2" method="get">
      <input class="form-control" name="q" placeholder="Search by user/provider/service/ID" value="<?= e($q) ?>" style="min-width: 240px;">
      <select class="form-select" name="status" style="max-width: 220px;">
        <option value="all" <?= $statusFilter==='all'?'selected':'' ?>>All statuses</option>
        <?php foreach (['pending','confirmed','in_progress','completed','cancelled'] as $st): ?>
          <option value="<?= $st ?>" <?= $statusFilter===$st?'selected':'' ?>><?= $st ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-primary" type="submit">Filter</button>
    </form>
  </div>

  <div class="card shadow-sm">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table mb-0">
          <thead class="table-light">
            <tr>
              <th>ID</th><th>User</th><th>Provider</th><th>Service</th><th>Date/Time</th><th>Status</th><th class="text-end">Amount</th><th class="text-end">Update</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$bookings): ?>
              <tr><td colspan="8" class="p-3 text-muted">No bookings found.</td></tr>
            <?php else: foreach ($bookings as $b): ?>
              <tr>
                <td>#<?= (int)$b['id'] ?></td>
                <td>
                  <div class="fw-semibold"><?= e($b['user_name']) ?></div>
                  <div class="small text-muted"><?= e($b['user_email']) ?></div>
                </td>
                <td><?= e($b['provider_name']) ?></td>
                <td><?= e($b['service_title']) ?></td>
                <td><?= e($b['booking_date']) ?> <?= e(substr((string)$b['booking_time'], 0, 5)) ?></td>
                <td><span class="badge text-bg-secondary"><?= e($b['booking_status']) ?></span></td>
                <td class="text-end">Rs. <?= e(number_format((float)$b['total_amount'], 2)) ?></td>
                <td class="text-end">
                  <form method="post" class="d-inline-flex gap-2 align-items-center">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="status">
                    <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                    <select class="form-select form-select-sm" name="booking_status">
                      <?php foreach (['pending','confirmed','in_progress','completed','cancelled'] as $st): ?>
                        <option value="<?= $st ?>" <?= $b['booking_status']===$st?'selected':'' ?>><?= $st ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button class="btn btn-sm btn-primary" type="submit">Save</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

