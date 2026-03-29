<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Services - Gharsahayogi';
$pdo = db();

$q = sanitize_string($_GET['q'] ?? '');
$categoryId = isset($_GET['category_id']) && is_numeric($_GET['category_id']) ? (int)$_GET['category_id'] : 0;

$categories = $pdo->query('SELECT id, category_name FROM categories ORDER BY category_name ASC')->fetchAll();

$where = ["p.approval_status = 'approved'", "s.service_status = 'active'"];
$params = [];

if ($categoryId > 0) {
    $where[] = 'c.id = :category_id';
    $params[':category_id'] = $categoryId;
}

if ($q !== '') {
    $where[] = '(s.service_title LIKE :q OR p.full_name LIKE :q OR c.category_name LIKE :q)';
    $params[':q'] = '%' . $q . '%';
}

$sql = "SELECT s.id, s.service_title, s.service_description, s.base_price,
               p.id AS provider_id, p.full_name AS provider_name, p.average_rating, p.availability_status,
               c.id AS category_id, c.category_name
        FROM services s
        JOIN providers p ON p.id = s.provider_id
        JOIN categories c ON c.id = s.category_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY c.category_name ASC, s.service_title ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$services = $stmt->fetchAll();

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

function service_image_for_category(int $categoryId): string
{
    // Map category IDs (from seed data) to local images under assets/images/services/
    return match ($categoryId) {
        1 => 'cleaning-service.jpg',
        2 => 'plumbing-service.jpg',
        3 => 'electrical-service.jpg',
        4 => 'gardening-service.jpg',
        5 => 'painting-service.jpg',
        6 => 'appliance-repair.jpg',
        7 => 'pest-control.jpg',
        8 => 'car-wash.jpg',
        9 => 'home-shifting.jpg',
        10 => 'laundry-service.jpg',
        default => 'cleaning-service.jpg',
    };
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="container py-5">
  <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
    <div>
      <h1 class="h4 mb-1">Services</h1>
      <div class="text-muted small">Search services and book providers.</div>
    </div>
    <form class="d-flex gap-2" method="get">
      <input type="text" class="form-control" name="q" placeholder="Search service/provider/category" value="<?= e($q) ?>">
      <select class="form-select" name="category_id" style="max-width: 220px;">
        <option value="0">All categories</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= $categoryId === (int)$c['id'] ? 'selected' : '' ?>>
            <?= e($c['category_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-primary" type="submit">Search</button>
    </form>
  </div>

  <?php if (!$services): ?>
    <div class="alert alert-info">No services found. Try a different search.</div>
  <?php else: ?>
    <div class="row g-3">
      <?php foreach ($services as $s): ?>
        <div class="col-md-6 col-lg-4">
          <div class="card card-hover h-100">
            <div class="card-body d-flex gap-3">
              <img src="/gharsahayogi/assets/images/services/<?= e(service_image_for_category((int)$s['category_id'])) ?>"
                   alt="<?= e($s['service_title']) ?>"
                   class="rounded-3 flex-shrink-0 d-none d-md-block"
                   style="width:72px;height:72px;object-fit:cover;">
              <div class="flex-grow-1">
                <div class="d-flex justify-content-between align-items-start">
                  <div>
                    <div class="fw-semibold"><?= e($s['service_title']) ?></div>
                    <div class="text-muted small"><?= e($s['category_name']) ?></div>
                  </div>
                  <div class="text-end">
                    <div class="fw-semibold">Rs. <?= e(number_format((float)$s['base_price'], 2)) ?></div>
                    <div class="small text-muted">Base price</div>
                  </div>
                </div>

                <div class="text-muted small mt-2">
                  <?= e(mb_strimwidth((string)($s['service_description'] ?? ''), 0, 120, '…')) ?>
                </div>

                <div class="mt-3 d-flex justify-content-between align-items-center">
                  <div class="small">
                    <div class="fw-semibold"><?= e($s['provider_name']) ?></div>
                    <div class="text-muted small">
                      <?= stars_html((float)$s['average_rating']) ?>
                      <span class="ms-1"><?= e(number_format((float)$s['average_rating'], 1)) ?></span>
                      • <?= e($s['availability_status']) ?>
                    </div>
                  </div>
                  <div class="d-flex gap-2">
                    <a class="btn btn-sm btn-outline-primary" href="/gharsahayogi/provider-details.php?id=<?= (int)$s['provider_id'] ?>">Details</a>
                    <a class="btn btn-sm btn-primary" href="/gharsahayogi/book-service.php?service_id=<?= (int)$s['id'] ?>">Book</a>
                  </div>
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

