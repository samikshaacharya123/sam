<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pageTitle = 'Manage Categories - Admin';
$pdo = db();
$adminId = (int)current_user_id();

$errors = [];
$editId = isset($_GET['edit']) && is_numeric($_GET['edit']) ? (int)$_GET['edit'] : 0;

$form = [
    'category_name' => '',
    'description' => '',
    'icon' => '',
];

if ($editId > 0) {
    $stmt = $pdo->prepare("SELECT id, category_name, description, icon FROM categories WHERE id=:id LIMIT 1");
    $stmt->execute([':id' => $editId]);
    $row = $stmt->fetch();
    if ($row) {
        $form['category_name'] = (string)$row['category_name'];
        $form['description'] = (string)($row['description'] ?? '');
        $form['icon'] = (string)($row['icon'] ?? '');
    } else {
        flash_set('error', 'Category not found.');
        redirect('/gharsahayogi/admin/manage-categories.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['_csrf'] ?? null;
    if (!csrf_verify(is_string($token) ? $token : null)) {
        flash_set('error', 'Security check failed.');
        redirect('/gharsahayogi/admin/manage-categories.php');
    }

    $action = sanitize_string($_POST['action'] ?? '');

    if ($action === 'save') {
        $id = isset($_POST['id']) && is_numeric($_POST['id']) ? (int)$_POST['id'] : 0;
        $name = sanitize_string($_POST['category_name'] ?? '');
        $desc = sanitize_string($_POST['description'] ?? '');
        $icon = sanitize_string($_POST['icon'] ?? '');

        $form = ['category_name' => $name, 'description' => $desc, 'icon' => $icon];

        if ($name === '' || mb_strlen($name) < 3) {
            $errors[] = 'Category name must be at least 3 characters.';
        }

        if (!$errors) {
            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE categories SET category_name=:n, description=:d, icon=:i WHERE id=:id");
                $stmt->execute([':n' => $name, ':d' => ($desc !== '' ? $desc : null), ':i' => ($icon !== '' ? $icon : null), ':id' => $id]);
                log_admin_action($adminId, 'category_update', "Updated category #{$id} ({$name}).");
                flash_set('success', 'Category updated.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO categories (category_name, description, icon) VALUES (:n, :d, :i)");
                $stmt->execute([':n' => $name, ':d' => ($desc !== '' ? $desc : null), ':i' => ($icon !== '' ? $icon : null)]);
                $newId = (int)$pdo->lastInsertId();
                log_admin_action($adminId, 'category_create', "Created category #{$newId} ({$name}).");
                flash_set('success', 'Category created.');
            }
            redirect('/gharsahayogi/admin/manage-categories.php');
        }
    }

    if ($action === 'delete') {
        $id = isset($_POST['id']) && is_numeric($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id <= 0) {
            flash_set('error', 'Invalid category.');
            redirect('/gharsahayogi/admin/manage-categories.php');
        }

        // Ensure no providers/services depend on it (FK restrict)
        try {
            $stmt = $pdo->prepare("DELETE FROM categories WHERE id=:id");
            $stmt->execute([':id' => $id]);
            log_admin_action($adminId, 'category_delete', "Deleted category #{$id}.");
            flash_set('success', 'Category deleted.');
        } catch (Throwable $e) {
            flash_set('error', 'Cannot delete category because it is in use by providers/services.');
        }
        redirect('/gharsahayogi/admin/manage-categories.php');
    }
}

$q = sanitize_string($_GET['q'] ?? '');
$params = [];
$where = "1=1";
if ($q !== '') {
    $where = "(category_name LIKE :q)";
    $params[':q'] = '%' . $q . '%';
}

$list = $pdo->prepare("SELECT id, category_name, description, icon, created_at FROM categories WHERE {$where} ORDER BY category_name ASC");
$list->execute($params);
$categories = $list->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-5">
  <div class="d-flex justify-content-between align-items-end mb-3">
    <div>
      <h1 class="h4 mb-1">Manage Categories</h1>
      <div class="text-muted small">Create, edit, and delete service categories.</div>
    </div>
    <form class="d-flex gap-2" method="get">
      <input class="form-control" name="q" placeholder="Search categories" value="<?= e($q) ?>">
      <button class="btn btn-primary" type="submit">Search</button>
    </form>
  </div>

  <div class="row g-3">
    <div class="col-lg-4">
      <div class="card shadow-sm">
        <div class="card-body p-4">
          <div class="fw-semibold mb-2"><?= $editId > 0 ? 'Edit category' : 'Add new category' ?></div>

          <?php if ($errors): ?>
            <div class="alert alert-danger">
              <ul class="mb-0">
                <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int)$editId ?>">

            <div class="mb-3">
              <label class="form-label">Category name</label>
              <input class="form-control" name="category_name" required value="<?= e($form['category_name']) ?>">
            </div>
            <div class="mb-3">
              <label class="form-label">Description (optional)</label>
              <textarea class="form-control" rows="3" name="description"><?= e($form['description']) ?></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label">Icon filename (optional)</label>
              <input class="form-control" name="icon" value="<?= e($form['icon']) ?>" placeholder="e.g., cleaning.png">
            </div>

            <button class="btn btn-primary w-100" type="submit"><?= $editId > 0 ? 'Update' : 'Create' ?></button>
            <?php if ($editId > 0): ?>
              <a class="btn btn-outline-secondary w-100 mt-2" href="/gharsahayogi/admin/manage-categories.php">Cancel edit</a>
            <?php endif; ?>
          </form>
        </div>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="card shadow-sm">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table mb-0">
              <thead class="table-light">
                <tr>
                  <th>ID</th><th>Name</th><th>Description</th><th>Icon</th><th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!$categories): ?>
                  <tr><td colspan="5" class="p-3 text-muted">No categories found.</td></tr>
                <?php else: foreach ($categories as $c): ?>
                  <tr>
                    <td>#<?= (int)$c['id'] ?></td>
                    <td class="fw-semibold"><?= e($c['category_name']) ?></td>
                    <td class="text-muted small"><?= e(mb_strimwidth((string)($c['description'] ?? ''), 0, 80, '…')) ?></td>
                    <td class="small text-muted"><?= e((string)($c['icon'] ?? '')) ?></td>
                    <td class="text-end">
                      <div class="d-inline-flex gap-2">
                        <a class="btn btn-sm btn-outline-primary" href="/gharsahayogi/admin/manage-categories.php?edit=<?= (int)$c['id'] ?>">Edit</a>
                        <form method="post" class="d-inline">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="delete">
                          <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                          <button class="btn btn-sm btn-outline-danger" type="submit" onclick="return confirm('Delete this category?');">Delete</button>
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
      <div class="small text-muted mt-2">Note: Deletion is blocked if providers/services reference the category (FK RESTRICT).</div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

