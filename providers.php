<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Providers - Gharsahayogi';
$pdo = db();

$q = sanitize_string($_GET['q'] ?? '');
$categoryId = isset($_GET['category_id']) && is_numeric($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$sort = sanitize_string($_GET['sort'] ?? 'rating');

$categories = $pdo->query('SELECT id, category_name FROM categories ORDER BY category_name ASC')->fetchAll();

$where = ["p.approval_status = 'approved'"];
$params = [];

if ($categoryId > 0) {
    $where[] = 'p.category_id = :category_id';
    $params[':category_id'] = $categoryId;
}

if ($q !== '') {
    $where[] = '(p.full_name LIKE :q OR p.email LIKE :q OR p.phone LIKE :q OR c.category_name LIKE :q)';
    $params[':q'] = '%' . $q . '%';
}

$orderBy = "p.average_rating DESC, p.id DESC";
if ($sort === 'name') {
    $orderBy = "p.full_name ASC";
} elseif ($sort === 'availability') {
    $orderBy = "FIELD(p.availability_status,'available','busy','unavailable') ASC, p.average_rating DESC";
}

$sql = "SELECT p.id, p.full_name, p.address, p.experience_years, p.price_range, p.average_rating, p.availability_status, p.profile_image,
               c.category_name
        FROM providers p
        JOIN categories c ON c.id = p.category_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY {$orderBy}";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$providers = $stmt->fetchAll();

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

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="container py-5">
  <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
    <div>
      <h1 class="h4 mb-1">Providers</h1>
      <div class="text-muted small">Browse approved providers and book services.</div>
    </div>
    <form class="d-flex flex-wrap gap-2" method="get">
      <input type="text" class="form-control" name="q" placeholder="Search providers" value="<?= e($q) ?>" style="min-width: 220px;">
      <select class="form-select" name="category_id" style="max-width: 220px;">
        <option value="0">All categories</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= $categoryId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option>
        <?php endforeach; ?>
      </select>
      <select class="form-select" name="sort" style="max-width: 220px;">
        <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Sort: Rating</option>
        <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Sort: Name</option>
        <option value="availability" <?= $sort === 'availability' ? 'selected' : '' ?>>Sort: Availability</option>
      </select>
      <button class="btn btn-primary" type="submit">Apply</button>
    </form>
  </div>

  <?php if (!$providers): ?>
    <div class="alert alert-info">No providers found.</div>
  <?php else: ?>
    <div class="row g-3">
      <?php foreach ($providers as $p): ?>
        <div class="col-md-6 col-lg-4">
          <div class="card card-hover h-100">
            <div class="card-body d-flex gap-3">
              <?php
              $img = $p['profile_image'] ?? null;
              $src = $img
                  ? '/gharsahayogi/uploads/providers/' . e((string)$img)
                  : '/gharsahayogi/assets/images/providers/provider-default.png';
              ?>
              <img src="<?= $src ?>"
                   alt="<?= e($p['full_name']) ?>"
                   class="rounded-circle flex-shrink-0"
                   style="width:56px;height:56px;object-fit:cover;">
              <div class="flex-grow-1">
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
                <div class="text-muted small mt-2"><?= e(mb_strimwidth((string)($p['address'] ?? ''), 0, 80, '…')) ?></div>
                <div class="mt-2 small">
                  <span class="text-muted">Experience:</span> <?= (int)$p['experience_years'] ?> yrs
                  <span class="mx-2 text-muted">•</span>
                  <span class="text-muted">Price:</span> <?= e((string)($p['price_range'] ?? '—')) ?>
                </div>
                <div class="mt-3 d-flex justify-content-end gap-2">
                  <a class="btn btn-sm btn-outline-primary" href="/gharsahayogi/provider-details.php?id=<?= (int)$p['id'] ?>">View details</a>
                  <a class="btn btn-sm btn-primary" href="/gharsahayogi/book-service.php?provider_id=<?= (int)$p['id'] ?>">Book</a>
                </div>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

