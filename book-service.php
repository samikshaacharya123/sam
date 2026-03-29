<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Book Service - Gharsahayogi';
$pdo = db();
$uid = (int)current_user_id();

$providerId = isset($_GET['provider_id']) && is_numeric($_GET['provider_id']) ? (int)$_GET['provider_id'] : 0;
$serviceId = isset($_GET['service_id']) && is_numeric($_GET['service_id']) ? (int)$_GET['service_id'] : 0;

// If service_id provided, resolve provider_id from service
if ($serviceId > 0 && $providerId <= 0) {
    $r = $pdo->prepare(
        "SELECT s.id, s.provider_id
         FROM services s
         JOIN providers p ON p.id = s.provider_id
         WHERE s.id = :sid AND s.service_status = 'active' AND p.approval_status = 'approved'
         LIMIT 1"
    );
    $r->execute([':sid' => $serviceId]);
    $row = $r->fetch();
    if ($row) {
        $providerId = (int)$row['provider_id'];
    }
}

if ($providerId <= 0) {
    flash_set('error', 'Please choose a provider to book.');
    redirect('/gharsahayogi/providers.php');
}

// Load provider
$pStmt = $pdo->prepare(
    "SELECT p.id, p.full_name, p.availability_status, p.price_range, p.category_id, c.category_name
     FROM providers p
     JOIN categories c ON c.id = p.category_id
     WHERE p.id = :pid AND p.approval_status = 'approved'
     LIMIT 1"
);
$pStmt->execute([':pid' => $providerId]);
$provider = $pStmt->fetch();

if (!$provider) {
    flash_set('error', 'Provider not found or not approved.');
    redirect('/gharsahayogi/providers.php');
}

// Load services for provider
$sStmt = $pdo->prepare(
    "SELECT id, service_title, base_price
     FROM services
     WHERE provider_id = :pid AND service_status = 'active'
     ORDER BY service_title ASC"
);
$sStmt->execute([':pid' => $providerId]);
$services = $sStmt->fetchAll();

if (!$services) {
    flash_set('error', 'This provider has no active services to book.');
    redirect('/gharsahayogi/provider-details.php?id=' . (int)$providerId);
}

$errors = [];
$old = [
    'service_id' => $serviceId > 0 ? (string)$serviceId : (string)$services[0]['id'],
    'booking_date' => '',
    'booking_time' => '',
    'service_address' => (string)(current_user()['address'] ?? ''),
    'notes' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['_csrf'] ?? null;
    if (!csrf_verify(is_string($token) ? $token : null)) {
        $errors[] = 'Security check failed. Please refresh and try again.';
    }

    $selectedServiceId = isset($_POST['service_id']) && is_numeric($_POST['service_id']) ? (int)$_POST['service_id'] : 0;
    $bookingDate = sanitize_string($_POST['booking_date'] ?? '');
    $bookingTime = sanitize_string($_POST['booking_time'] ?? '');
    $serviceAddress = sanitize_string($_POST['service_address'] ?? '');
    $notes = sanitize_string($_POST['notes'] ?? '');

    $old = [
        'service_id' => (string)$selectedServiceId,
        'booking_date' => $bookingDate,
        'booking_time' => $bookingTime,
        'service_address' => $serviceAddress,
        'notes' => $notes,
    ];

    if ($selectedServiceId <= 0) {
        $errors[] = 'Please select a service.';
    }

    if ($bookingDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $bookingDate)) {
        $errors[] = 'Please select a valid booking date.';
    } else {
        $today = new DateTimeImmutable('today');
        $d = DateTimeImmutable::createFromFormat('Y-m-d', $bookingDate);
        if (!$d) {
            $errors[] = 'Invalid booking date.';
        } elseif ($d < $today) {
            $errors[] = 'Booking date cannot be in the past.';
        }
    }

    if ($bookingTime === '' || !preg_match('/^\d{2}:\d{2}$/', $bookingTime)) {
        $errors[] = 'Please select a valid booking time.';
    }

    if ($serviceAddress === '' || mb_strlen($serviceAddress) < 5) {
        $errors[] = 'Service address must be at least 5 characters.';
    }

    // Verify service belongs to provider and is active
    $price = null;
    $svcCheck = $pdo->prepare(
        "SELECT id, base_price
         FROM services
         WHERE id = :sid AND provider_id = :pid AND service_status = 'active'
         LIMIT 1"
    );
    $svcCheck->execute([':sid' => $selectedServiceId, ':pid' => $providerId]);
    $svcRow = $svcCheck->fetch();
    if (!$svcRow) {
        $errors[] = 'Selected service is not available.';
    } else {
        $price = (float)$svcRow['base_price'];
    }

    if (!$errors) {
        $insert = $pdo->prepare(
            "INSERT INTO bookings
                (user_id, provider_id, service_id, booking_date, booking_time, service_address, notes, total_amount, booking_status, payment_status)
             VALUES
                (:uid, :pid, :sid, :bdate, :btime, :addr, :notes, :amount, 'pending', 'unpaid')"
        );
        $insert->execute([
            ':uid' => $uid,
            ':pid' => $providerId,
            ':sid' => $selectedServiceId,
            ':bdate' => $bookingDate,
            ':btime' => $bookingTime . ':00',
            ':addr' => $serviceAddress,
            ':notes' => ($notes !== '' ? $notes : null),
            ':amount' => $price,
        ]);

        $bookingId = (int)$pdo->lastInsertId();
        log_activity($uid, 'booking_create', "User created booking #{$bookingId}.");
        flash_set('success', 'Booking created successfully. Status: pending.');
        redirect('/gharsahayogi/bookings.php');
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-8">
      <div class="d-flex justify-content-between align-items-end mb-3">
        <div>
          <h1 class="h4 mb-1">Book service</h1>
          <div class="text-muted small">
            Provider: <a class="text-decoration-none" href="/gharsahayogi/provider-details.php?id=<?= (int)$provider['id'] ?>"><?= e($provider['full_name']) ?></a>
            • <?= e($provider['category_name']) ?>
          </div>
        </div>
        <a class="btn btn-outline-primary" href="/gharsahayogi/provider-details.php?id=<?= (int)$provider['id'] ?>">Back</a>
      </div>

      <?php if ($errors): ?>
        <div class="alert alert-danger">
          <ul class="mb-0">
            <?php foreach ($errors as $err): ?>
              <li><?= e($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <div class="card shadow-sm">
        <div class="card-body p-4">
          <form method="post" novalidate>
            <?= csrf_field() ?>

            <div class="mb-3">
              <label class="form-label">Select service</label>
              <select class="form-select" name="service_id" required>
                <?php foreach ($services as $s): ?>
                  <option value="<?= (int)$s['id'] ?>" <?= (int)$old['service_id'] === (int)$s['id'] ? 'selected' : '' ?>>
                    <?= e($s['service_title']) ?> — Rs. <?= e(number_format((float)$s['base_price'], 2)) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Booking date</label>
                <input type="date" name="booking_date" class="form-control" required value="<?= e($old['booking_date']) ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label">Booking time</label>
                <input type="time" name="booking_time" class="form-control" required value="<?= e($old['booking_time']) ?>">
              </div>
            </div>

            <div class="mt-3 mb-3">
              <label class="form-label">Service address</label>
              <textarea name="service_address" class="form-control" rows="2" required><?= e($old['service_address']) ?></textarea>
            </div>

            <div class="mb-3">
              <label class="form-label">Notes (optional)</label>
              <textarea name="notes" class="form-control" rows="2"><?= e($old['notes']) ?></textarea>
            </div>

            <button class="btn btn-primary w-100" type="submit">Confirm booking</button>
            <div class="form-text mt-2">Booking will be created with status <strong>pending</strong>. Admin will confirm it.</div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

