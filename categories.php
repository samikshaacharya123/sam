<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Categories - Gharsahayogi';
$pdo = db();

$q = sanitize_string($_GET['q'] ?? '');
$params = [];
$where = "1=1";
if ($q !== '') {
    $where = "c.category_name LIKE :q";
    $params[':q'] = '%' . $q . '%';
}

$stmt = $pdo->prepare(
    "SELECT c.id, c.category_name, c.description, c.icon,
            (SELECT COUNT(*) FROM providers p WHERE p.category_id=c.id AND p.approval_status='approved') AS provider_count
     FROM categories c
     WHERE {$where}
     ORDER BY c.category_name ASC"
);
$stmt->execute($params);
$categories = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="container py-5">
  <div class="d-flex justify-content-between align-items-end mb-3">
    <div>
      <h1 class="h4 mb-1">Categories</h1>
      <div class="text-muted small">Browse service categories.</div>
    </div>
    <form class="d-flex gap-2" method="get">
      <input class="form-control" name="q" placeholder="Search categories" value="<?= e($q) ?>">
      <button class="btn btn-primary" type="submit">Search</button>
    </form>
  </div>

  <?php if (!$categories): ?>
    <div class="alert alert-info">No categories found.</div>
  <?php else: ?>
    <div class="row g-3">
      <?php foreach ($categories as $c): ?>
        <div class="col-12 col-md-6 col-lg-4">
          <a class="text-decoration-none" href="/gharsahayogi/providers.php?category_id=<?= (int)$c['id'] ?>">
            <div class="card card-hover h-100">
              <div class="card-body d-flex gap-3">
                <img src="/gharsahayogi/assets/images/categories/<?= e((string)($c['icon'] ?? 'cleaning.png')) ?>"
                     alt="<?= e($c['category_name']) ?>"
                     class="rounded-circle flex-shrink-0"
                     style="width:44px;height:44px;object-fit:cover;">
                <div class="flex-grow-1">
                  <div class="d-flex justify-content-between align-items-start">
                    <div class="fw-semibold"><?= e($c['category_name']) ?></div>
                    <span class="badge text-bg-secondary"><?= (int)$c['provider_count'] ?> providers</span>
                  </div>
                  <div class="text-muted small mt-2"><?= e(mb_strimwidth((string)($c['description'] ?? ''), 0, 140, '…')) ?></div>
                  <div class="mt-3 small text-primary">View providers →</div>
                </div>
              </div>
            </div>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

