<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Provider Details - Gharsahayogi';
$pdo = db();

$providerId = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;
if ($providerId <= 0) {
    flash_set('error', 'Invalid provider.');
    redirect('/gharsahayogi/providers.php');
}

$stmt = $pdo->prepare(
    "SELECT p.*, c.category_name
     FROM providers p
     JOIN categories c ON c.id = p.category_id
     WHERE p.id = :id AND p.approval_status = 'approved'
     LIMIT 1"
);
$stmt->execute([':id' => $providerId]);
$provider = $stmt->fetch();

if (!$provider) {
    flash_set('error', 'Provider not found or not approved.');
    redirect('/gharsahayogi/providers.php');
}

// Services by provider (active only)
$svc = $pdo->prepare(
    "SELECT id, service_title, service_description, base_price
     FROM services
     WHERE provider_id = :pid AND service_status = 'active'
     ORDER BY service_title ASC"
);
$svc->execute([':pid' => $providerId]);
$services = $svc->fetchAll();

// Reviews (latest first)
$rev = $pdo->prepare(
    "SELECT r.rating, r.review_text, r.created_at, u.full_name
     FROM reviews r
     JOIN users u ON u.id = r.user_id
     WHERE r.provider_id = :pid
     ORDER BY r.created_at DESC
     LIMIT 20"
);
$rev->execute([':pid' => $providerId]);
$reviews = $rev->fetchAll();

// Real-time average (to keep accurate even if providers.average_rating not yet updated)
$avgStmt = $pdo->prepare("SELECT AVG(rating) AS avg_rating, COUNT(*) AS cnt FROM reviews WHERE provider_id = :pid");
$avgStmt->execute([':pid' => $providerId]);
$avgRow = $avgStmt->fetch() ?: ['avg_rating' => null, 'cnt' => 0];
$avgRating = $avgRow['avg_rating'] !== null ? (float)$avgRow['avg_rating'] : (float)$provider['average_rating'];
$reviewCount = (int)($avgRow['cnt'] ?? 0);

function stars_html(float $rating): string
{
    $out = '<span class="rating-stars">';
    $rounded = (int)floor($rating + 0.00001);
    for ($i = 1; $i <= 5; $i++) {
        $cls = $i <= $rounded ? 'on' : 'off';
        $out .= '<span class="' . $cls . '">★</span>';
    }
    return $out . '</span>';
}

$pageTitle = $provider['full_name'] . ' - Gharsahayogi';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="container py-5">
  <div class="row g-4">
    <div class="col-lg-8">
      <div class="card shadow-sm">
        <div class="card-body p-4">
          <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3">
            <div class="d-flex align-items-start gap-3">
              <?php
              $img = $provider['profile_image'] ?? null;
              $src = $img
                  ? '/gharsahayogi/uploads/providers/' . e((string)$img)
                  : '/gharsahayogi/assets/images/providers/provider-default.png';
              ?>
              <img src="<?= $src ?>"
                   alt="<?= e($provider['full_name']) ?>"
                   class="rounded-circle flex-shrink-0"
                   style="width:64px;height:64px;object-fit:cover;">
              <div>
                <h1 class="h4 mb-1"><?= e($provider['full_name']) ?></h1>
                <div class="text-muted small">
                  <?= e($provider['category_name']) ?> • <?= e($provider['availability_status']) ?> • <?= (int)$provider['experience_years'] ?> yrs experience
                </div>
                <div class="text-muted small mt-1"><?= e((string)($provider['address'] ?? '')) ?></div>
              </div>
            </div>
            <div class="text-md-end">
              <?= stars_html($avgRating) ?>
              <div class="small text-muted"><?= e(number_format($avgRating, 1)) ?> (<?= $reviewCount ?> reviews)</div>
              <div class="mt-2 small"><span class="text-muted">Price:</span> <?= e((string)($provider['price_range'] ?? '—')) ?></div>
            </div>
          </div>

          <?php if (!empty($provider['description'])): ?>
            <hr>
            <div class="fw-semibold mb-1">About</div>
            <div class="text-muted"><?= e((string)$provider['description']) ?></div>
          <?php endif; ?>

          <hr>
          <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-primary" href="/gharsahayogi/book-service.php?provider_id=<?= (int)$provider['id'] ?>">Book this provider</a>
            <a class="btn btn-outline-primary" href="/gharsahayogi/providers.php">Back to providers</a>
          </div>
        </div>
      </div>

      <div class="mt-4">
        <h2 class="h5 mb-3">Services offered</h2>
        <?php if (!$services): ?>
          <div class="alert alert-info">No active services listed for this provider yet.</div>
        <?php else: ?>
          <div class="row g-3">
            <?php foreach ($services as $s): ?>
              <div class="col-md-6">
                <div class="card card-hover h-100">
                  <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                      <div class="fw-semibold"><?= e($s['service_title']) ?></div>
                      <div class="fw-semibold">Rs. <?= e(number_format((float)$s['base_price'], 2)) ?></div>
                    </div>
                    <div class="text-muted small mt-2"><?= e(mb_strimwidth((string)($s['service_description'] ?? ''), 0, 140, '…')) ?></div>
                    <div class="mt-3 d-flex justify-content-end">
                      <a class="btn btn-sm btn-primary" href="/gharsahayogi/book-service.php?service_id=<?= (int)$s['id'] ?>">Book</a>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card shadow-sm">
        <div class="card-body p-4">
          <div class="fw-semibold mb-2">Provider contact</div>
          <div class="small text-muted">For academic safety, contact details can be shown/hidden as needed.</div>
          <hr>
          <div class="mb-2"><span class="text-muted">Phone:</span> <?= e((string)$provider['phone']) ?></div>
          <div class="mb-2"><span class="text-muted">Email:</span> <?= e((string)$provider['email']) ?></div>
        </div>
      </div>

      <div class="card shadow-sm mt-4">
        <div class="card-body p-4">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="fw-semibold">Recent reviews</div>
            <?php if (is_logged_in()): ?>
              <a class="small" href="/gharsahayogi/bookings.php">My bookings</a>
            <?php endif; ?>
          </div>
          <?php if (!$reviews): ?>
            <div class="text-muted small">No reviews yet.</div>
          <?php else: ?>
            <div class="vstack gap-3">
              <?php foreach ($reviews as $r): ?>
                <div class="border rounded-3 p-3 bg-light">
                  <div class="d-flex justify-content-between">
                    <div class="fw-semibold small"><?= e($r['full_name']) ?></div>
                    <div class="small"><?= stars_html((float)$r['rating']) ?></div>
                  </div>
                  <?php if (!empty($r['review_text'])): ?>
                    <div class="small text-muted mt-1"><?= e((string)$r['review_text']) ?></div>
                  <?php endif; ?>
                  <div class="small text-muted mt-2"><?= e((string)$r['created_at']) ?></div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

