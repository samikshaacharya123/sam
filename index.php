<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Gharsahayogi - Home';

$pdo = db();

$categories = $pdo->query('SELECT id, category_name, description, icon FROM categories ORDER BY category_name ASC LIMIT 10')->fetchAll();

$providers = $pdo->query(
    "SELECT p.id, p.full_name, p.address, p.price_range, p.average_rating, p.availability_status,
            c.category_name
     FROM providers p
     JOIN categories c ON c.id = p.category_id
     WHERE p.approval_status = 'approved'
     ORDER BY p.average_rating DESC, p.id DESC
     LIMIT 6"
)->fetchAll();

function stars_html(float $rating): string
{
    $out = '<span class="rating-stars" aria-label="Rating ' . e(number_format($rating, 1)) . ' out of 5">';
    $rounded = (int)floor($rating + 0.00001);
    for ($i = 1; $i <= 5; $i++) {
        $cls = $i <= $rounded ? 'on' : 'off';
        $out .= '<span class="' . $cls . '">★</span>';
    }
    return $out . '</span>';
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<section class="gh-hero py-5">
  <div class="container py-4">
    <div class="row align-items-center g-4">
      <div class="col-lg-7">
        <h1 class="display-6 fw-bold mb-3">Trusted household services, booked in minutes.</h1>
        <p class="lead mb-4">Gharsahayogi connects you with verified providers for cleaning, plumbing, electrical work, gardening, and more.</p>
        <div class="d-flex flex-wrap gap-2">
          <a class="btn btn-light btn-lg" href="/gharsahayogi/providers.php">Browse providers</a>
          <a class="btn btn-outline-light btn-lg" href="/gharsahayogi/services.php">Explore services</a>
        </div>
        <div class="mt-3 small opacity-75">Local project for XAMPP + MySQL (academic submission-ready).</div>
      </div>
      <div class="col-lg-5">
        <div class="bg-white bg-opacity-10 p-3 p-lg-4 rounded-4 border border-white border-opacity-25">
          <img src="/gharsahayogi/assets/images/hero/hero-cleaning.jpg"
               alt="House cleaning service"
               class="img-fluid rounded-4 shadow-sm mb-3"
               style="object-fit:cover;max-height:220px;width:100%;">
          <div class="fw-semibold mb-2">Quick actions</div>
          <div class="d-grid gap-2">
            <?php if (is_logged_in()): ?>
              <a class="btn btn-outline-light" href="/gharsahayogi/dashboard.php">Go to dashboard</a>
              <a class="btn btn-outline-light" href="/gharsahayogi/bookings.php">View my bookings</a>
            <?php else: ?>
              <a class="btn btn-outline-light" href="/gharsahayogi/register.php">Create account</a>
              <a class="btn btn-outline-light" href="/gharsahayogi/login.php">Login</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<div class="container py-5">
  <div class="d-flex justify-content-between align-items-end mb-3">
    <div>
      <h2 class="h4 mb-1">Service categories</h2>
      <div class="text-muted small">Pick a category to find the right provider.</div>
    </div>
    <a class="small" href="/gharsahayogi/services.php">See all services</a>
  </div>

  <div class="row g-3">
    <?php foreach ($categories as $cat): ?>
      <div class="col-6 col-md-4 col-lg-3">
        <a class="text-decoration-none" href="/gharsahayogi/providers.php?category_id=<?= (int)$cat['id'] ?>">
          <div class="card card-hover h-100">
            <div class="card-body">
              <div class="fw-semibold"><?= e($cat['category_name']) ?></div>
              <div class="text-muted small"><?= e(mb_strimwidth((string)($cat['description'] ?? ''), 0, 70, '…')) ?></div>
            </div>
          </div>
        </a>
      </div>
    <?php endforeach; ?>
  </div>

  <hr class="my-5">

  <div class="d-flex justify-content-between align-items-end mb-3">
    <div>
      <h2 class="h4 mb-1">Top providers</h2>
      <div class="text-muted small">Highest-rated approved providers.</div>
    </div>
    <a class="small" href="/gharsahayogi/providers.php">View all providers</a>
  </div>

  <div class="row g-3">
    <?php foreach ($providers as $p): ?>
      <div class="col-md-6 col-lg-4">
        <div class="card card-hover h-100">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <div class="fw-semibold"><?= e($p['full_name']) ?></div>
                <div class="text-muted small"><?= e($p['category_name']) ?> • <?= e($p['availability_status']) ?></div>
              </div>
              <div class="text-end">
                <?= stars_html((float)$p['average_rating']) ?>
                <div class="small text-muted"><?= e(number_format((float)$p['average_rating'], 1)) ?></div>
              </div>
            </div>
            <div class="small mt-2 text-muted"><?= e(mb_strimwidth((string)($p['address'] ?? ''), 0, 70, '…')) ?></div>
            <div class="mt-3 d-flex justify-content-between align-items-center">
              <div class="small"><span class="text-muted">Price:</span> <?= e((string)($p['price_range'] ?? '—')) ?></div>
              <a class="btn btn-sm btn-primary" href="/gharsahayogi/provider-details.php?id=<?= (int)$p['id'] ?>">View</a>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

