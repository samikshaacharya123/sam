<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pageTitle = 'Manage Reviews - Admin';
$pdo = db();
$adminId = (int)current_user_id();

// Delete review (moderation)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['_csrf'] ?? null;
    if (!csrf_verify(is_string($token) ? $token : null)) {
        flash_set('error', 'Security check failed.');
        redirect('/gharsahayogi/admin/manage-reviews.php');
    }

    $action = sanitize_string($_POST['action'] ?? '');
    if ($action === 'delete') {
        $reviewId = isset($_POST['review_id']) && is_numeric($_POST['review_id']) ? (int)$_POST['review_id'] : 0;
        if ($reviewId <= 0) {
            flash_set('error', 'Invalid review.');
            redirect('/gharsahayogi/admin/manage-reviews.php');
        }

        // Get provider_id for recalculating average rating
        $r = $pdo->prepare("SELECT provider_id FROM reviews WHERE id=:id LIMIT 1");
        $r->execute([':id' => $reviewId]);
        $row = $r->fetch();
        if (!$row) {
            flash_set('error', 'Review not found.');
            redirect('/gharsahayogi/admin/manage-reviews.php');
        }
        $providerId = (int)$row['provider_id'];

        $pdo->beginTransaction();
        try {
            $del = $pdo->prepare("DELETE FROM reviews WHERE id=:id");
            $del->execute([':id' => $reviewId]);

            $avg = $pdo->prepare("SELECT AVG(rating) FROM reviews WHERE provider_id=:pid");
            $avg->execute([':pid' => $providerId]);
            $avgRating = (float)($avg->fetchColumn() ?? 0);

            $upd = $pdo->prepare("UPDATE providers SET average_rating=:a, updated_at=NOW() WHERE id=:pid");
            $upd->execute([':a' => $avgRating, ':pid' => $providerId]);

            $pdo->commit();

            log_admin_action($adminId, 'review_delete', "Deleted review #{$reviewId} and updated provider #{$providerId} rating.");
            flash_set('success', 'Review deleted.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            flash_set('error', 'Could not delete review.');
        }

        redirect('/gharsahayogi/admin/manage-reviews.php');
    }
}

$q = sanitize_string($_GET['q'] ?? '');
$params = [];
$where = "1=1";
if ($q !== '') {
    $where = "(u.full_name LIKE :q OR p.full_name LIKE :q OR r.review_text LIKE :q OR r.rating LIKE :q)";
    $params[':q'] = '%' . $q . '%';
}

$stmt = $pdo->prepare(
    "SELECT r.id, r.rating, r.review_text, r.created_at,
            u.full_name AS user_name,
            p.full_name AS provider_name,
            r.provider_id
     FROM reviews r
     JOIN users u ON u.id=r.user_id
     JOIN providers p ON p.id=r.provider_id
     WHERE {$where}
     ORDER BY r.created_at DESC"
);
$stmt->execute($params);
$reviews = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-5">
  <div class="d-flex justify-content-between align-items-end mb-3">
    <div>
      <h1 class="h4 mb-1">Manage Reviews</h1>
      <div class="text-muted small">Moderate reviews (delete inappropriate content).</div>
    </div>
    <form class="d-flex gap-2" method="get">
      <input class="form-control" name="q" placeholder="Search reviews" value="<?= e($q) ?>">
      <button class="btn btn-primary" type="submit">Search</button>
    </form>
  </div>

  <div class="card shadow-sm">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table mb-0">
          <thead class="table-light">
            <tr>
              <th>ID</th><th>User</th><th>Provider</th><th>Rating</th><th>Review</th><th>Created</th><th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$reviews): ?>
              <tr><td colspan="7" class="p-3 text-muted">No reviews found.</td></tr>
            <?php else: foreach ($reviews as $r): ?>
              <tr>
                <td>#<?= (int)$r['id'] ?></td>
                <td><?= e($r['user_name']) ?></td>
                <td><?= e($r['provider_name']) ?></td>
                <td><span class="badge text-bg-info"><?= (int)$r['rating'] ?>/5</span></td>
                <td class="text-muted small"><?= e(mb_strimwidth((string)($r['review_text'] ?? ''), 0, 120, '…')) ?></td>
                <td class="small text-muted"><?= e((string)$r['created_at']) ?></td>
                <td class="text-end">
                  <div class="d-inline-flex gap-2">
                    <a class="btn btn-sm btn-outline-primary" href="/gharsahayogi/provider-details.php?id=<?= (int)$r['provider_id'] ?>" target="_blank" rel="noopener">View</a>
                    <form method="post" class="d-inline">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="review_id" value="<?= (int)$r['id'] ?>">
                      <button class="btn btn-sm btn-outline-danger" type="submit" onclick="return confirm('Delete this review?');">Delete</button>
                    </form>
                  </div>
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

