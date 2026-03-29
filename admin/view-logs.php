<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pageTitle = 'View Logs - Admin';
$pdo = db();
$adminId = (int)current_user_id();

$tab = sanitize_string($_GET['tab'] ?? 'activity'); // activity | admin
$q = sanitize_string($_GET['q'] ?? '');

$params = [];
$where = "1=1";
if ($q !== '') {
    $where = "(action_type LIKE :q OR description LIKE :q)";
    $params[':q'] = '%' . $q . '%';
}

if ($tab === 'admin') {
    $stmt = $pdo->prepare(
        "SELECT l.id, l.admin_id, l.action_type, l.description, l.created_at, u.full_name AS admin_name
         FROM admin_logs l
         JOIN users u ON u.id=l.admin_id
         WHERE {$where}
         ORDER BY l.created_at DESC
         LIMIT 500"
    );
} else {
    $stmt = $pdo->prepare(
        "SELECT l.id, l.user_id, l.action_type, l.description, l.ip_address, l.created_at,
                u.full_name AS user_name, u.email AS user_email
         FROM activity_logs l
         LEFT JOIN users u ON u.id=l.user_id
         WHERE {$where}
         ORDER BY l.created_at DESC
         LIMIT 500"
    );
}

$stmt->execute($params);
$logs = $stmt->fetchAll();

log_admin_action($adminId, 'logs_view', "Viewed logs tab={$tab}.");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-5">
  <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-3">
    <div>
      <h1 class="h4 mb-1">System Logs</h1>
      <div class="text-muted small">Audit trail for user activities and admin actions.</div>
    </div>
    <form class="d-flex flex-wrap gap-2" method="get">
      <input type="hidden" name="tab" value="<?= e($tab) ?>">
      <input class="form-control" name="q" placeholder="Search logs" value="<?= e($q) ?>" style="min-width: 240px;">
      <button class="btn btn-primary" type="submit">Search</button>
    </form>
  </div>

  <ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link <?= $tab==='activity'?'active':'' ?>" href="/gharsahayogi/admin/view-logs.php?tab=activity">Activity logs</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab==='admin'?'active':'' ?>" href="/gharsahayogi/admin/view-logs.php?tab=admin">Admin logs</a></li>
  </ul>

  <div class="card shadow-sm">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table mb-0">
          <thead class="table-light">
            <?php if ($tab === 'admin'): ?>
              <tr><th>ID</th><th>Admin</th><th>Action</th><th>Description</th><th>Created</th></tr>
            <?php else: ?>
              <tr><th>ID</th><th>User</th><th>Action</th><th>Description</th><th>IP</th><th>Created</th></tr>
            <?php endif; ?>
          </thead>
          <tbody>
            <?php if (!$logs): ?>
              <tr><td colspan="<?= $tab==='admin' ? 5 : 6 ?>" class="p-3 text-muted">No logs found.</td></tr>
            <?php else: foreach ($logs as $l): ?>
              <?php if ($tab === 'admin'): ?>
                <tr>
                  <td>#<?= (int)$l['id'] ?></td>
                  <td><?= e($l['admin_name']) ?></td>
                  <td><span class="badge text-bg-info"><?= e($l['action_type']) ?></span></td>
                  <td class="text-muted small"><?= e(mb_strimwidth((string)$l['description'], 0, 160, '…')) ?></td>
                  <td class="small text-muted"><?= e((string)$l['created_at']) ?></td>
                </tr>
              <?php else: ?>
                <tr>
                  <td>#<?= (int)$l['id'] ?></td>
                  <td>
                    <div class="fw-semibold small"><?= e((string)($l['user_name'] ?? 'Guest/System')) ?></div>
                    <div class="small text-muted"><?= e((string)($l['user_email'] ?? '')) ?></div>
                  </td>
                  <td><span class="badge text-bg-secondary"><?= e($l['action_type']) ?></span></td>
                  <td class="text-muted small"><?= e(mb_strimwidth((string)$l['description'], 0, 180, '…')) ?></td>
                  <td class="small text-muted"><?= e((string)($l['ip_address'] ?? '')) ?></td>
                  <td class="small text-muted"><?= e((string)$l['created_at']) ?></td>
                </tr>
              <?php endif; ?>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
      <div class="p-3 small text-muted border-top">Showing up to 500 latest rows. Use search to filter.</div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

