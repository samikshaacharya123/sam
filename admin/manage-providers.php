<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pageTitle = 'Manage Providers - Admin';
$pdo = db();
$adminId = (int)current_user_id();

$errors = [];
$editId = isset($_GET['edit']) && is_numeric($_GET['edit']) ? (int)$_GET['edit'] : 0;

$categories = $pdo->query("SELECT id, category_name FROM categories ORDER BY category_name ASC")->fetchAll();

$form = [
    'full_name' => '',
    'email' => '',
    'phone' => '',
    'category_id' => $categories ? (string)$categories[0]['id'] : '0',
    'experience_years' => '0',
    'address' => '',
    'description' => '',
    'price_range' => '',
    'availability_status' => 'available',
    'approval_status' => 'pending',
    'profile_image' => null,
];

if ($editId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM providers WHERE id=:id LIMIT 1");
    $stmt->execute([':id' => $editId]);
    $row = $stmt->fetch();
    if ($row) {
        $form = [
            'full_name' => (string)$row['full_name'],
            'email' => (string)$row['email'],
            'phone' => (string)$row['phone'],
            'category_id' => (string)$row['category_id'],
            'experience_years' => (string)$row['experience_years'],
            'address' => (string)($row['address'] ?? ''),
            'description' => (string)($row['description'] ?? ''),
            'price_range' => (string)($row['price_range'] ?? ''),
            'availability_status' => (string)$row['availability_status'],
            'approval_status' => (string)$row['approval_status'],
            'profile_image' => (string)($row['profile_image'] ?? ''),
        ];
    } else {
        flash_set('error', 'Provider not found.');
        redirect('/gharsahayogi/admin/manage-providers.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['_csrf'] ?? null;
    if (!csrf_verify(is_string($token) ? $token : null)) {
        flash_set('error', 'Security check failed.');
        redirect('/gharsahayogi/admin/manage-providers.php');
    }

    $action = sanitize_string($_POST['action'] ?? '');

    if ($action === 'save') {
        $id = isset($_POST['id']) && is_numeric($_POST['id']) ? (int)$_POST['id'] : 0;

        $fullName = sanitize_string($_POST['full_name'] ?? '');
        $email = sanitize_email($_POST['email'] ?? '');
        $phone = sanitize_phone($_POST['phone'] ?? '');
        $categoryId = isset($_POST['category_id']) && is_numeric($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
        $exp = isset($_POST['experience_years']) && is_numeric($_POST['experience_years']) ? (int)$_POST['experience_years'] : 0;
        $address = sanitize_string($_POST['address'] ?? '');
        $description = sanitize_string($_POST['description'] ?? '');
        $priceRange = sanitize_string($_POST['price_range'] ?? '');
        $availability = sanitize_string($_POST['availability_status'] ?? 'available');
        $approval = sanitize_string($_POST['approval_status'] ?? 'pending');

        $form = [
            'full_name' => $fullName,
            'email' => $email,
            'phone' => $phone,
            'category_id' => (string)$categoryId,
            'experience_years' => (string)$exp,
            'address' => $address,
            'description' => $description,
            'price_range' => $priceRange,
            'availability_status' => $availability,
            'approval_status' => $approval,
            'profile_image' => $form['profile_image'] ?? null,
        ];

        if ($fullName === '' || mb_strlen($fullName) < 3) $errors[] = 'Provider name must be at least 3 characters.';
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
        if ($phone === '' || mb_strlen($phone) < 7) $errors[] = 'Valid phone is required.';
        if ($categoryId <= 0) $errors[] = 'Please select a category.';
        if ($exp < 0 || $exp > 60) $errors[] = 'Experience years must be 0-60.';
        if (!in_array($availability, ['available','busy','unavailable'], true)) $errors[] = 'Invalid availability status.';
        if (!in_array($approval, ['pending','approved','rejected'], true)) $errors[] = 'Invalid approval status.';

        if (!$errors) {
            // Handle optional profile image upload
            $uploaded = handle_image_upload('profile_image', __DIR__ . '/../uploads/providers');
            if ($uploaded !== null) {
                $form['profile_image'] = $uploaded;
            }

            if ($id > 0) {
                $stmt = $pdo->prepare(
                    "UPDATE providers SET
                        full_name=:n, email=:e, phone=:p, category_id=:cid, experience_years=:exp,
                        address=:addr, description=:desc, price_range=:pr, profile_image=:img,
                        availability_status=:av, approval_status=:ap, updated_at=NOW()
                     WHERE id=:id"
                );
                $stmt->execute([
                    ':n' => $fullName,
                    ':e' => $email,
                    ':p' => $phone,
                    ':cid' => $categoryId,
                    ':exp' => $exp,
                    ':addr' => ($address !== '' ? $address : null),
                    ':desc' => ($description !== '' ? $description : null),
                    ':img' => (!empty($form['profile_image']) ? $form['profile_image'] : null),
                    ':pr' => ($priceRange !== '' ? $priceRange : null),
                    ':av' => $availability,
                    ':ap' => $approval,
                    ':id' => $id,
                ]);
                log_admin_action($adminId, 'provider_update', "Updated provider #{$id} ({$fullName}).");
                flash_set('success', 'Provider updated.');
            } else {
                $stmt = $pdo->prepare(
                    "INSERT INTO providers
                        (full_name, email, phone, category_id, experience_years, address, description, price_range, profile_image, availability_status, approval_status)
                     VALUES
                        (:n, :e, :p, :cid, :exp, :addr, :desc, :pr, :img, :av, :ap)"
                );
                $stmt->execute([
                    ':n' => $fullName,
                    ':e' => $email,
                    ':p' => $phone,
                    ':cid' => $categoryId,
                    ':exp' => $exp,
                    ':addr' => ($address !== '' ? $address : null),
                    ':img' => (!empty($form['profile_image']) ? $form['profile_image'] : null),
                    ':desc' => ($description !== '' ? $description : null),
                    ':pr' => ($priceRange !== '' ? $priceRange : null),
                    ':av' => $availability,
                    ':ap' => $approval,
                ]);
                $newId = (int)$pdo->lastInsertId();
                log_admin_action($adminId, 'provider_create', "Created provider #{$newId} ({$fullName}).");
                flash_set('success', 'Provider created.');
            }

            redirect('/gharsahayogi/admin/manage-providers.php');
        }
    }

    if ($action === 'delete') {
        $id = isset($_POST['id']) && is_numeric($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id <= 0) {
            flash_set('error', 'Invalid provider.');
            redirect('/gharsahayogi/admin/manage-providers.php');
        }
        // Deleting provider cascades services, but bookings restrict (FK RESTRICT) so may fail.
        try {
            $stmt = $pdo->prepare("DELETE FROM providers WHERE id=:id");
            $stmt->execute([':id' => $id]);
            log_admin_action($adminId, 'provider_delete', "Deleted provider #{$id}.");
            flash_set('success', 'Provider deleted.');
        } catch (Throwable $e) {
            flash_set('error', 'Cannot delete provider because bookings reference it.');
        }
        redirect('/gharsahayogi/admin/manage-providers.php');
    }

    if ($action === 'set_approval') {
        $id = isset($_POST['id']) && is_numeric($_POST['id']) ? (int)$_POST['id'] : 0;
        $status = sanitize_string($_POST['status'] ?? '');
        if ($id <= 0 || !in_array($status, ['pending','approved','rejected'], true)) {
            flash_set('error', 'Invalid approval update.');
            redirect('/gharsahayogi/admin/manage-providers.php');
        }
        $stmt = $pdo->prepare("UPDATE providers SET approval_status=:s, updated_at=NOW() WHERE id=:id");
        $stmt->execute([':s' => $status, ':id' => $id]);
        log_admin_action($adminId, 'provider_approval', "Set provider #{$id} approval to {$status}.");
        flash_set('success', 'Provider approval updated.');
        redirect('/gharsahayogi/admin/manage-providers.php');
    }
}

$q = sanitize_string($_GET['q'] ?? '');
$filterApproval = sanitize_string($_GET['approval'] ?? 'all');

$where = "1=1";
$params = [];
if ($q !== '') {
    $where .= " AND (p.full_name LIKE :q OR p.email LIKE :q OR p.phone LIKE :q OR c.category_name LIKE :q)";
    $params[':q'] = '%' . $q . '%';
}
if (in_array($filterApproval, ['pending','approved','rejected'], true)) {
    $where .= " AND p.approval_status = :ap";
    $params[':ap'] = $filterApproval;
}

$list = $pdo->prepare(
    "SELECT p.id, p.full_name, p.email, p.phone, p.experience_years, p.price_range, p.availability_status, p.approval_status, p.average_rating,
            c.category_name
     FROM providers p
     JOIN categories c ON c.id=p.category_id
     WHERE {$where}
     ORDER BY p.created_at DESC"
);
$list->execute($params);
$providers = $list->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-5">
  <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-3">
    <div>
      <h1 class="h4 mb-1">Manage Providers</h1>
      <div class="text-muted small">CRUD providers and approve/reject listings.</div>
    </div>
    <form class="d-flex flex-wrap gap-2" method="get">
      <input class="form-control" name="q" placeholder="Search providers" value="<?= e($q) ?>" style="min-width: 220px;">
      <select class="form-select" name="approval" style="max-width: 220px;">
        <option value="all" <?= $filterApproval==='all'?'selected':'' ?>>All approvals</option>
        <option value="pending" <?= $filterApproval==='pending'?'selected':'' ?>>Pending</option>
        <option value="approved" <?= $filterApproval==='approved'?'selected':'' ?>>Approved</option>
        <option value="rejected" <?= $filterApproval==='rejected'?'selected':'' ?>>Rejected</option>
      </select>
      <button class="btn btn-primary" type="submit">Filter</button>
    </form>
  </div>

  <div class="row g-3">
    <div class="col-lg-5">
      <div class="card shadow-sm">
        <div class="card-body p-4">
          <div class="fw-semibold mb-2"><?= $editId>0 ? 'Edit provider' : 'Add provider' ?></div>

          <?php if ($errors): ?>
            <div class="alert alert-danger">
              <ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
            </div>
          <?php endif; ?>

          <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int)$editId ?>">

            <div class="mb-3">
              <label class="form-label">Provider name</label>
              <input class="form-control" name="full_name" required value="<?= e($form['full_name']) ?>">
            </div>
            <div class="row g-2">
              <div class="col-md-6">
                <label class="form-label">Email</label>
                <input class="form-control" name="email" type="email" required value="<?= e($form['email']) ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label">Phone</label>
                <input class="form-control" name="phone" required value="<?= e($form['phone']) ?>">
              </div>
            </div>

            <div class="row g-2 mt-1">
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
                <label class="form-label">Experience (years)</label>
                <input class="form-control" name="experience_years" type="number" min="0" max="60" value="<?= e($form['experience_years']) ?>">
              </div>
            </div>

            <div class="mt-3 mb-3">
              <label class="form-label">Address (optional)</label>
              <textarea class="form-control" rows="2" name="address"><?= e($form['address']) ?></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label">Description (optional)</label>
              <textarea class="form-control" rows="3" name="description"><?= e($form['description']) ?></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label">Profile image (optional)</label>
              <input type="file" name="profile_image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
              <div class="form-text">Saved under <code>/uploads/providers/</code>.</div>
              <?php if (!empty($form['profile_image'])): ?>
                <div class="mt-2">
                  <div class="small text-muted mb-1">Current image:</div>
                  <img src="/gharsahayogi/uploads/providers/<?= e($form['profile_image']) ?>"
                       alt="<?= e($form['full_name']) ?>"
                       class="rounded-circle"
                       style="width:48px;height:48px;object-fit:cover;">
                </div>
              <?php endif; ?>
            </div>
            <div class="row g-2">
              <div class="col-md-6">
                <label class="form-label">Price range (optional)</label>
                <input class="form-control" name="price_range" value="<?= e($form['price_range']) ?>" placeholder="Rs. 1000 - Rs. 3000">
              </div>
              <div class="col-md-6">
                <label class="form-label">Availability</label>
                <select class="form-select" name="availability_status">
                  <option value="available" <?= $form['availability_status']==='available'?'selected':'' ?>>available</option>
                  <option value="busy" <?= $form['availability_status']==='busy'?'selected':'' ?>>busy</option>
                  <option value="unavailable" <?= $form['availability_status']==='unavailable'?'selected':'' ?>>unavailable</option>
                </select>
              </div>
            </div>

            <div class="mt-3 mb-3">
              <label class="form-label">Approval status</label>
              <select class="form-select" name="approval_status">
                <option value="pending" <?= $form['approval_status']==='pending'?'selected':'' ?>>pending</option>
                <option value="approved" <?= $form['approval_status']==='approved'?'selected':'' ?>>approved</option>
                <option value="rejected" <?= $form['approval_status']==='rejected'?'selected':'' ?>>rejected</option>
              </select>
            </div>

            <button class="btn btn-primary w-100" type="submit"><?= $editId>0 ? 'Update provider' : 'Create provider' ?></button>
            <?php if ($editId>0): ?>
              <a class="btn btn-outline-secondary w-100 mt-2" href="/gharsahayogi/admin/manage-providers.php">Cancel edit</a>
            <?php endif; ?>
          </form>
        </div>
      </div>
    </div>

    <div class="col-lg-7">
      <div class="card shadow-sm">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table mb-0">
              <thead class="table-light">
                <tr>
                  <th>ID</th><th>Provider</th><th>Category</th><th>Rating</th><th>Availability</th><th>Approval</th><th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!$providers): ?>
                  <tr><td colspan="7" class="p-3 text-muted">No providers found.</td></tr>
                <?php else: foreach ($providers as $p): ?>
                  <tr>
                    <td>#<?= (int)$p['id'] ?></td>
                    <td>
                      <div class="fw-semibold"><?= e($p['full_name']) ?></div>
                      <div class="small text-muted"><?= e($p['email']) ?> • <?= e($p['phone']) ?></div>
                    </td>
                    <td><?= e($p['category_name']) ?></td>
                    <td><?= e(number_format((float)$p['average_rating'], 1)) ?></td>
                    <td><span class="badge text-bg-secondary"><?= e($p['availability_status']) ?></span></td>
                    <td><span class="badge text-bg-info"><?= e($p['approval_status']) ?></span></td>
                    <td class="text-end">
                      <div class="d-inline-flex gap-2">
                        <a class="btn btn-sm btn-outline-primary" href="/gharsahayogi/admin/manage-providers.php?edit=<?= (int)$p['id'] ?>">Edit</a>
                        <form method="post" class="d-inline">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="set_approval">
                          <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                          <input type="hidden" name="status" value="approved">
                          <button class="btn btn-sm btn-outline-success" type="submit">Approve</button>
                        </form>
                        <form method="post" class="d-inline">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="set_approval">
                          <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                          <input type="hidden" name="status" value="rejected">
                          <button class="btn btn-sm btn-outline-warning" type="submit">Reject</button>
                        </form>
                        <form method="post" class="d-inline">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="delete">
                          <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                          <button class="btn btn-sm btn-outline-danger" type="submit" onclick="return confirm('Delete provider? This may fail if bookings exist.');">Delete</button>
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
      <div class="small text-muted mt-2">Note: provider deletion may be blocked if bookings reference the provider (FK RESTRICT).</div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

