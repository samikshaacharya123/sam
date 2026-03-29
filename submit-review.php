<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Submit Review - Gharsahayogi';
$pdo = db();
$uid = (int)current_user_id();

$bookingId = isset($_GET['booking_id']) && is_numeric($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;
if ($bookingId <= 0) {
    flash_set('error', 'Invalid booking.');
    redirect('/gharsahayogi/bookings.php');
}

// Booking must belong to user and be completed
$bStmt = $pdo->prepare(
    "SELECT b.id, b.provider_id, b.service_id, b.booking_status,
            p.full_name AS provider_name,
            s.service_title
     FROM bookings b
     JOIN providers p ON p.id = b.provider_id
     JOIN services s ON s.id = b.service_id
     WHERE b.id = :bid AND b.user_id = :uid
     LIMIT 1"
);
$bStmt->execute([':bid' => $bookingId, ':uid' => $uid]);
$booking = $bStmt->fetch();

if (!$booking) {
    flash_set('error', 'Booking not found.');
    redirect('/gharsahayogi/bookings.php');
}

if ($booking['booking_status'] !== 'completed') {
    flash_set('error', 'You can only review after the booking is completed.');
    redirect('/gharsahayogi/bookings.php');
}

// Ensure not already reviewed (one review per booking)
$exists = $pdo->prepare("SELECT id FROM reviews WHERE booking_id = :bid LIMIT 1");
$exists->execute([':bid' => $bookingId]);
if ($exists->fetch()) {
    flash_set('error', 'You have already reviewed this booking.');
    redirect('/gharsahayogi/bookings.php');
}

$errors = [];
$rating = 5;
$reviewText = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['_csrf'] ?? null;
    if (!csrf_verify(is_string($token) ? $token : null)) {
        $errors[] = 'Security check failed. Please refresh and try again.';
    }

    $rating = isset($_POST['rating']) && is_numeric($_POST['rating']) ? (int)$_POST['rating'] : 0;
    $reviewText = sanitize_string($_POST['review_text'] ?? '');

    if ($rating < 1 || $rating > 5) {
        $errors[] = 'Rating must be between 1 and 5.';
    }
    if ($reviewText !== '' && mb_strlen($reviewText) > 1000) {
        $errors[] = 'Review text is too long (max 1000 characters).';
    }

    if (!$errors) {
        $pdo->beginTransaction();
        try {
            $ins = $pdo->prepare(
                "INSERT INTO reviews (booking_id, user_id, provider_id, rating, review_text)
                 VALUES (:bid, :uid, :pid, :rating, :text)"
            );
            $ins->execute([
                ':bid' => $bookingId,
                ':uid' => $uid,
                ':pid' => (int)$booking['provider_id'],
                ':rating' => $rating,
                ':text' => ($reviewText !== '' ? $reviewText : null),
            ]);

            // Update providers.average_rating for faster listing (still can compute dynamically)
            $avg = $pdo->prepare("SELECT AVG(rating) AS avg_rating FROM reviews WHERE provider_id = :pid");
            $avg->execute([':pid' => (int)$booking['provider_id']]);
            $avgRating = (float)($avg->fetchColumn() ?? 0);

            $upd = $pdo->prepare("UPDATE providers SET average_rating = :avg, updated_at = NOW() WHERE id = :pid");
            $upd->execute([':avg' => $avgRating, ':pid' => (int)$booking['provider_id']]);

            $pdo->commit();

            log_activity($uid, 'review_submit', "User submitted review for booking #{$bookingId}.");
            flash_set('success', 'Thank you! Your review has been submitted.');
            redirect('/gharsahayogi/provider-details.php?id=' . (int)$booking['provider_id']);
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Could not submit review. Please try again.';
        }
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
          <h1 class="h4 mb-1">Submit review</h1>
          <div class="text-muted small">
            Booking #<?= (int)$booking['id'] ?> • <?= e($booking['service_title']) ?> • <?= e($booking['provider_name']) ?>
          </div>
        </div>
        <a class="btn btn-outline-primary" href="/gharsahayogi/bookings.php">Back</a>
      </div>

      <?php if ($errors): ?>
        <div class="alert alert-danger">
          <ul class="mb-0">
            <?php foreach ($errors as $err): ?>
              <li><?= e($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <div class="card shadow-sm">
        <div class="card-body p-4">
          <form method="post" novalidate>
            <?= csrf_field() ?>

            <div class="mb-3">
              <label class="form-label">Rating</label>
              <select class="form-select" name="rating" required>
                <?php for ($i = 5; $i >= 1; $i--): ?>
                  <option value="<?= $i ?>" <?= $rating === $i ? 'selected' : '' ?>><?= $i ?> star<?= $i === 1 ? '' : 's' ?></option>
                <?php endfor; ?>
              </select>
              <div class="form-text">1 = poor, 5 = excellent.</div>
            </div>

            <div class="mb-3">
              <label class="form-label">Review (optional)</label>
              <textarea class="form-control" name="review_text" rows="4" maxlength="1000"><?= e($reviewText) ?></textarea>
            </div>

            <button class="btn btn-primary w-100" type="submit">Submit review</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

