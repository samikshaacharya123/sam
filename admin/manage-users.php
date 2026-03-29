<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pageTitle = 'Manage Users - Admin';
$pdo = db();
$adminId = (int)current_user_id();

// Actions: update status, delete user (non-admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['_csrf'] ?? null;
    if (!csrf_verify(is_string($token) ? $token : null)) {
        flash_set('error', 'Security check failed.');
        redirect('/gharsahayogi/admin/manage-users.php');
    }

    $action = sanitize_string($_POST['action'] ?? '');
    $userId = isset($_POST['user_id']) && is_numeric($_POST['user_id']) ? (int)$_POST['user_id'] : 0;

    if ($userId <= 0) {
        flash_set('error', 'Invalid user.');
        redirect('/gharsahayogi/admin/manage-users.php');
    }

    if ($action === 'delete' && $userId === $adminId) {
        flash_set('error', 'You cannot delete your own admin account.');
        redirect('/gharsahayogi/admin/manage-users.php');
    }

    if ($action === 'status') {
        $status = sanitize_string($_POST['status'] ?? '');
        if (!in_array($status, ['active', 'inactive', 'blocked'], true)) {
            flash_set('error', 'Invalid status.');
            redirect('/gharsahayogi/admin/manage-users.php');
        }

        $stmt = $pdo->prepare("UPDATE users SET status=:st, updated_at=NOW() WHERE id=:id");
        $stmt->execute([':st' => $status, ':id' => $userId]);
        log_admin_action($adminId, 'user_status_update', "Updated user #{$userId} status to {$status}.");

        flash_set('success', 'User status updated.');
        redirect('/gharsahayogi/admin/manage-users.php');
    }

    if ($action === 'delete') {
        $chk = $pdo->prepare("SELECT role, email FROM users WHERE id=:id LIMIT 1");
        $chk->execute([':id' => $userId]);
        $row = $chk->fetch();
        if (!$row) {
            flash_set('error', 'User not found.');
            redirect('/gharsahayogi/admin/manage-users.php');
        }
        if (($row['role'] ?? '') === 'admin') {
            flash_set('error', 'Deleting admin accounts is not allowed from this panel.');
            redirect('/gharsahayogi/admin/manage-users.php');
        }

        $del = $pdo->prepare("DELETE FROM users WHERE id=:id");
        $del->execute([':id' => $userId]);
        log_admin_action($adminId, 'user_delete', "Deleted user #{$userId} ({$row['email']}).");

        flash_set('success', 'User deleted.');
        redirect('/gharsahayogi/admin/manage-users.php');
    }
}

$q = sanitize_string($_GET['q'] ?? '');

$where = "1=1";
$params = [];
if ($q !== '') {
    $where = "(full_name LIKE :q OR email LIKE :q OR phone LIKE :q)";
    $params[':q'] = '%' . $q . '%';
}

$stmt = $pdo->prepare("SELECT id, full_name, email, phone, role, status, created_at FROM users WHERE {$where} ORDER BY created_at DESC");
$stmt->execute($params);
$users = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-5">
  <div class="d-flex justify-content-between align-items-end mb-3">
    <div>
      <h1 class="h4 mb-1">Manage Users</h1>
      <div class="text-muted small">Update user status or remove accounts (non-admin only).</div>
    </div>
    <form class="d-flex gap-2" method="get">
      <input class="form-control" name="q" placeholder="Search users" value="<?= e($q) ?>">
      <button class="btn btn-primary" type="submit">Search</button>
    </form>
  </div>

  <div class="card shadow-sm">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table mb-0">
          <thead class="table-light">
            <tr>
              <th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th>Created</th><th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$users): ?>
              <tr><td colspan="8" class="p-3 text-muted">No users found.</td></tr>
            <?php else: foreach ($users as $u): ?>
              <tr>
                <td>#<?= (int)$u['id'] ?></td>
                <td><?= e($u['full_name']) ?></td>
                <td><?= e($u['email']) ?></td>
                <td><?= e((string)($u['phone'] ?? '')) ?></td>
                <td><span class="badge text-bg-info"><?= e($u['role']) ?></span></td>
                <td><span class="badge text-bg-secondary"><?= e($u['status']) ?></span></td>
                <td class="small text-muted"><?= e((string)$u['created_at']) ?></td>
                <td class="text-end">
                  <div class="d-inline-flex gap-2">
                    <form method="post" class="d-inline">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="status">
                      <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                      <select class="form-select form-select-sm" name="status" onchange="this.form.submit()" <?= $u['role']==='admin' ? 'disabled' : '' ?>>
                        <option value="active" <?= $u['status']==='active'?'selected':'' ?>>active</option>
                        <option value="inactive" <?= $u['status']==='inactive'?'selected':'' ?>>inactive</option>
                        <option value="blocked" <?= $u['status']==='blocked'?'selected':'' ?>>blocked</option>
                      </select>
                    </form>

                    <?php if ($u['role'] !== 'admin'): ?>
                      <form method="post" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger" type="submit" onclick="return confirm('Delete this user?');">Delete</button>
                      </form>
                    <?php endif; ?>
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

