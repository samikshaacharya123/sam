<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'My Bookings - Gharsahayogi';
$pdo = db();
$uid = (int)current_user_id();

// Handle cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $token = $_POST['_csrf'] ?? null;
    if (!csrf_verify(is_string($token) ? $token : null)) {
        flash_set('error', 'Security check failed. Please try again.');
        redirect('/gharsahayogi/bookings.php');
    }

    $bookingId = isset($_POST['booking_id']) && is_numeric($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;
    if ($bookingId <= 0) {
        flash_set('error', 'Invalid booking.');
        redirect('/gharsahayogi/bookings.php');
    }

    // Only allow cancel if booking belongs to user and is pending/confirmed
    $check = $pdo->prepare("SELECT id, booking_status FROM bookings WHERE id = :id AND user_id = :uid LIMIT 1");
    $check->execute([':id' => $bookingId, ':uid' => $uid]);
    $row = $check->fetch();

    if (!$row) {
        flash_set('error', 'Booking not found.');
        redirect('/gharsahayogi/bookings.php');
    }

    if (!in_array($row['booking_status'], ['pending', 'confirmed'], true)) {
        flash_set('error', 'This booking cannot be cancelled at the current status.');
        redirect('/gharsahayogi/bookings.php');
    }

    $upd = $pdo->prepare("UPDATE bookings SET booking_status = 'cancelled', updated_at = NOW() WHERE id = :id AND user_id = :uid");
    $upd->execute([':id' => $bookingId, ':uid' => $uid]);

    log_activity($uid, 'booking_cancel', "User cancelled booking #{$bookingId}.");
    flash_set('success', 'Booking cancelled successfully.');
    redirect('/gharsahayogi/bookings.php');
}

$stmt = $pdo->prepare(
    "SELECT b.*, p.full_name AS provider_name, s.service_title
     FROM bookings b
     JOIN providers p ON p.id = b.provider_id
     JOIN services s ON s.id = b.service_id
     WHERE b.user_id = :uid
     ORDER BY b.created_at DESC"
);
$stmt->execute([':uid' => $uid]);
$bookings = $stmt->fetchAll();

// Map which bookings already have reviews (so we show "Review" button correctly)
$reviewed = [];
$revStmt = $pdo->prepare("SELECT booking_id FROM reviews WHERE user_id = :uid");
$revStmt->execute([':uid' => $uid]);
foreach ($revStmt->fetchAll() as $r) {
    $reviewed[(int)$r['booking_id']] = true;
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="container py-5">
  <div class="d-flex justify-content-between align-items-end mb-4">
    <div>
      <h1 class="h4 mb-1">My Bookings</h1>
      <div class="text-muted small">Track status and manage your bookings.</div>
    </div>
    <a class="btn btn-primary" href="/gharsahayogi/providers.php">Book a new service</a>
  </div>

  <div class="card shadow-sm">
    <div class="card-body p-0">
      <?php if (!$bookings): ?>
        <div class="p-4 text-muted">No bookings found. Browse providers to book a service.</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table mb-0">
            <thead class="table-light">
              <tr>
                <th>ID</th>
                <th>Service</th>
                <th>Provider</th>
                <th>Date</th>
                <th>Time</th>
                <th>Status</th>
                <th class="text-end">Amount</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($bookings as $b): $bid = (int)$b['id']; ?>
                <tr>
                  <td>#<?= $bid ?></td>
                  <td><?= e($b['service_title']) ?></td>
                  <td>
                    <a href="/gharsahayogi/provider-details.php?id=<?= (int)$b['provider_id'] ?>" class="text-decoration-none">
                      <?= e($b['provider_name']) ?>
                    </a>
                  </td>
                  <td><?= e($b['booking_date']) ?></td>
                  <td><?= e(substr((string)$b['booking_time'], 0, 5)) ?></td>
                  <td><span class="badge text-bg-secondary"><?= e($b['booking_status']) ?></span></td>
                  <td class="text-end">Rs. <?= e(number_format((float)$b['total_amount'], 2)) ?></td>
                  <td class="text-end">
                    <div class="d-inline-flex gap-2">
                      <?php if ($b['booking_status'] === 'completed' && empty($reviewed[$bid])): ?>
                        <a class="btn btn-sm btn-outline-primary" href="/gharsahayogi/submit-review.php?booking_id=<?= $bid ?>">Review</a>
                      <?php endif; ?>

                      <?php if (in_array($b['booking_status'], ['pending','confirmed'], true)): ?>
                        <form method="post" class="d-inline">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="cancel">
                          <input type="hidden" name="booking_id" value="<?= $bid ?>">
                          <button class="btn btn-sm btn-outline-danger" type="submit" onclick="return confirm('Cancel this booking?');">Cancel</button>
                        </form>
                      <?php endif; ?>
                    </div>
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

