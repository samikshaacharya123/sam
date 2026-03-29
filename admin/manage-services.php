<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pageTitle = 'Manage Services - Admin';
$pdo = db();
$adminId = (int)current_user_id();

$errors = [];
$editId = isset($_GET['edit']) && is_numeric($_GET['edit']) ? (int)$_GET['edit'] : 0;

$categories = $pdo->query("SELECT id, category_name FROM categories ORDER BY category_name ASC")->fetchAll();
$providers = $pdo->query("SELECT id, full_name FROM providers ORDER BY full_name ASC")->fetchAll();

$form = [
    'category_id' => $categories ? (string)$categories[0]['id'] : '0',
    'provider_id' => $providers ? (string)$providers[0]['id'] : '0',
    'service_title' => '',
    'service_description' => '',
    'base_price' => '0.00',
    'service_status' => 'active',
];

if ($editId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id=:id LIMIT 1");
    $stmt->execute([':id' => $editId]);
    $row = $stmt->fetch();
    if ($row) {
        $form = [
            'category_id' => (string)$row['category_id'],
            'provider_id' => (string)$row['provider_id'],
            'service_title' => (string)$row['service_title'],
            'service_description' => (string)($row['service_description'] ?? ''),
            'base_price' => (string)$row['base_price'],
            'service_status' => (string)$row['service_status'],
        ];
    } else {
        flash_set('error', 'Service not found.');
        redirect('/gharsahayogi/admin/manage-services.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['_csrf'] ?? null;
    if (!csrf_verify(is_string($token) ? $token : null)) {
        flash_set('error', 'Security check failed.');
        redirect('/gharsahayogi/admin/manage-services.php');
    }

    $action = sanitize_string($_POST['action'] ?? '');

    if ($action === 'save') {
        $id = isset($_POST['id']) && is_numeric($_POST['id']) ? (int)$_POST['id'] : 0;
        $categoryId = isset($_POST['category_id']) && is_numeric($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
        $providerId = isset($_POST['provider_id']) && is_numeric($_POST['provider_id']) ? (int)$_POST['provider_id'] : 0;
        $title = sanitize_string($_POST['service_title'] ?? '');
        $desc = sanitize_string($_POST['service_description'] ?? '');
        $price = sanitize_string($_POST['base_price'] ?? '0');
        $status = sanitize_string($_POST['service_status'] ?? 'active');

        $form = [
            'category_id' => (string)$categoryId,
            'provider_id' => (string)$providerId,
            'service_title' => $title,
            'service_description' => $desc,
            'base_price' => $price,
            'service_status' => $status,
        ];

        if ($categoryId <= 0) $errors[] = 'Category is required.';
        if ($providerId <= 0) $errors[] = 'Provider is required.';
        if ($title === '' || mb_strlen($title) < 3) $errors[] = 'Service title must be at least 3 characters.';
        if (!is_numeric($price) || (float)$price < 0) $errors[] = 'Base price must be a valid number >= 0.';
        if (!in_array($status, ['active','inactive'], true)) $errors[] = 'Invalid service status.';

        // Ensure provider category matches (optional strictness). We'll allow mismatch but warn via error.
        if (!$errors) {
            $pc = $pdo->prepare("SELECT category_id FROM providers WHERE id=:pid LIMIT 1");
            $pc->execute([':pid' => $providerId]);
            $prow = $pc->fetch();
            if ($prow && (int)$prow['category_id'] !== $categoryId) {
                $errors[] = 'Selected provider belongs to a different category. Please match category and provider.';
            }
        }

        if (!$errors) {
            if ($id > 0) {
                $stmt = $pdo->prepare(
                    "UPDATE services SET category_id=:cid, provider_id=:pid, service_title=:t, service_description=:d,
                     base_price=:p, service_status=:s
                     WHERE id=:id"
                );
                $stmt->execute([
                    ':cid' => $categoryId,
                    ':pid' => $providerId,
                    ':t' => $title,
                    ':d' => ($desc !== '' ? $desc : null),
                    ':p' => (float)$price,
                    ':s' => $status,
                    ':id' => $id,
                ]);
                log_admin_action($adminId, 'service_update', "Updated service #{$id} ({$title}).");
                flash_set('success', 'Service updated.');
            } else {
                $stmt = $pdo->prepare(
                    "INSERT INTO services (category_id, provider_id, service_title, service_description, base_price, service_status)
                     VALUES (:cid, :pid, :t, :d, :p, :s)"
                );
                $stmt->execute([
                    ':cid' => $categoryId,
                    ':pid' => $providerId,
                    ':t' => $title,
                    ':d' => ($desc !== '' ? $desc : null),
                    ':p' => (float)$price,
                    ':s' => $status,
                ]);
                $newId = (int)$pdo->lastInsertId();
                log_admin_action($adminId, 'service_create', "Created service #{$newId} ({$title}).");
                flash_set('success', 'Service created.');
            }
            redirect('/gharsahayogi/admin/manage-services.php');
        }
    }

    if ($action === 'delete') {
        $id = isset($_POST['id']) && is_numeric($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id <= 0) {
            flash_set('error', 'Invalid service.');
            redirect('/gharsahayogi/admin/manage-services.php');
        }
        try {
            $stmt = $pdo->prepare("DELETE FROM services WHERE id=:id");
            $stmt->execute([':id' => $id]);
            log_admin_action($adminId, 'service_delete', "Deleted service #{$id}.");
            flash_set('success', 'Service deleted.');
        } catch (Throwable $e) {
            flash_set('error', 'Cannot delete service because bookings reference it.');
        }
        redirect('/gharsahayogi/admin/manage-services.php');
    }
}

$q = sanitize_string($_GET['q'] ?? '');
$params = [];
$where = "1=1";
if ($q !== '') {
    $where = "(s.service_title LIKE :q OR p.full_name LIKE :q OR c.category_name LIKE :q)";
    $params[':q'] = '%' . $q . '%';
}

$list = $pdo->prepare(
    "SELECT s.id, s.service_title, s.base_price, s.service_status, s.created_at,
            p.full_name AS provider_name, c.category_name
     FROM services s
     JOIN providers p ON p.id=s.provider_id
     JOIN categories c ON c.id=s.category_id
     WHERE {$where}
     ORDER BY s.created_at DESC"
);
$list->execute($params);
$services = $list->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-5">
  <div class="d-flex justify-content-between align-items-end mb-3">
    <div>
      <h1 class="h4 mb-1">Manage Services</h1>
      <div class="text-muted small">CRUD services offered by providers.</div>
    </div>
    <form class="d-flex gap-2" method="get">
      <input class="form-control" name="q" placeholder="Search services" value="<?= e($q) ?>">
      <button class="btn btn-primary" type="submit">Search</button>
    </form>
  </div>

  <div class="row g-3">
    <div class="col-lg-5">
      <div class="card shadow-sm">
        <div class="card-body p-4">
          <div class="fw-semibold mb-2"><?= $editId>0 ? 'Edit service' : 'Add service' ?></div>

          <?php if ($errors): ?>
            <div class="alert alert-danger">
              <ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
            </div>
          <?php endif; ?>

          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int)$editId ?>">

            <div class="row g-2">
              <div class="col-md-6">
                <label class="form-label">Category</label>
                <select class="form-select" name="category_id" required>
                  <option value="0">Select</option>
                  <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (int)$form['category_id']===(int)$c['id']?'selected':'' ?>><?= e($c['category_name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Provider</label>
                <select class="form-select" name="provider_id" required>
                  <option value="0">Select</option>
                  <?php foreach ($providers as $p): ?>
                    <option value="<?= (int)$p['id'] ?>" <?= (int)$form['provider_id']===(int)$p['id']?'selected':'' ?>><?= e($p['full_name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div class="mt-3 mb-3">
              <label class="form-label">Service title</label>
              <input class="form-control" name="service_title" required value="<?= e($form['service_title']) ?>">
            </div>
            <div class="mb-3">
              <label class="form-label">Description (optional)</label>
              <textarea class="form-control" rows="3" name="service_description"><?= e($form['service_description']) ?></textarea>
            </div>
            <div class="row g-2">
              <div class="col-md-6">
                <label class="form-label">Base price</label>
                <input class="form-control" name="base_price" value="<?= e($form['base_price']) ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label">Status</label>
                <select class="form-select" name="service_status">
                  <option value="active" <?= $form['service_status']==='active'?'selected':'' ?>>active</option>
                  <option value="inactive" <?= $form['service_status']==='inactive'?'selected':'' ?>>inactive</option>
                </select>
              </div>
            </div>

            <button class="btn btn-primary w-100 mt-3" type="submit"><?= $editId>0 ? 'Update service' : 'Create service' ?></button>
            <?php if ($editId>0): ?>
              <a class="btn btn-outline-secondary w-100 mt-2" href="/gharsahayogi/admin/manage-services.php">Cancel edit</a>
            <?php endif; ?>
          </form>
        </div>
      </div>
      <div class="small text-muted mt-2">Rule: service category must match provider category.</div>
    </div>

    <div class="col-lg-7">
      <div class="card shadow-sm">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table mb-0">
              <thead class="table-light">
                <tr>
                  <th>ID</th><th>Service</th><th>Provider</th><th>Category</th><th class="text-end">Price</th><th>Status</th><th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!$services): ?>
                  <tr><td colspan="7" class="p-3 text-muted">No services found.</td></tr>
                <?php else: foreach ($services as $s): ?>
                  <tr>
                    <td>#<?= (int)$s['id'] ?></td>
                    <td class="fw-semibold"><?= e($s['service_title']) ?></td>
                    <td><?= e($s['provider_name']) ?></td>
                    <td><?= e($s['category_name']) ?></td>
                    <td class="text-end">Rs. <?= e(number_format((float)$s['base_price'], 2)) ?></td>
                    <td><span class="badge text-bg-secondary"><?= e($s['service_status']) ?></span></td>
                    <td class="text-end">
                      <div class="d-inline-flex gap-2">
                        <a class="btn btn-sm btn-outline-primary" href="/gharsahayogi/admin/manage-services.php?edit=<?= (int)$s['id'] ?>">Edit</a>
                        <form method="post" class="d-inline">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="delete">
                          <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                          <button class="btn btn-sm btn-outline-danger" type="submit" onclick="return confirm('Delete this service? This may fail if bookings exist.');">Delete</button>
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
      <div class="small text-muted mt-2">Note: deletion may be blocked if bookings reference the service (FK RESTRICT).</div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

?>
