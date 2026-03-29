<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Contact - Gharsahayogi';
$pdo = db();

$errors = [];
$old = [
    'name' => '',
    'email' => '',
    'subject' => '',
    'message' => '',
];

if (is_logged_in()) {
    $u = current_user();
    $old['name'] = (string)($u['full_name'] ?? '');
    $old['email'] = (string)($u['email'] ?? '');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['_csrf'] ?? null;
    if (!csrf_verify(is_string($token) ? $token : null)) {
        $errors[] = 'Security check failed. Please refresh and try again.';
    }

    $name = sanitize_string($_POST['name'] ?? '');
    $email = sanitize_email($_POST['email'] ?? '');
    $subject = sanitize_string($_POST['subject'] ?? '');
    $message = sanitize_string($_POST['message'] ?? '');

    $old = compact('name', 'email', 'subject', 'message');

    if ($name === '' || mb_strlen($name) < 3) $errors[] = 'Name must be at least 3 characters.';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if ($subject === '' || mb_strlen($subject) < 3) $errors[] = 'Subject must be at least 3 characters.';
    if ($message === '' || mb_strlen($message) < 10) $errors[] = 'Message must be at least 10 characters.';

    if (!$errors) {
        $stmt = $pdo->prepare(
            "INSERT INTO contact_messages (name, email, subject, message)
             VALUES (:n, :e, :s, :m)"
        );
        $stmt->execute([
            ':n' => $name,
            ':e' => $email,
            ':s' => $subject,
            ':m' => $message,
        ]);

        log_activity(current_user_id(), 'contact_message', 'Submitted a contact message.');
        flash_set('success', 'Message submitted. We will get back to you soon.');
        redirect('/gharsahayogi/contact.php');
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
          <h1 class="h4 mb-1">Contact us</h1>
          <div class="text-muted small">Send a message to the Gharsahayogi team.</div>
        </div>
      </div>

      <?php if ($errors): ?>
        <div class="alert alert-danger">
          <ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>

      <div class="card shadow-sm">
        <div class="card-body p-4">
          <form method="post" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Name</label>
                <input class="form-control" name="name" required value="<?= e($old['name']) ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label">Email</label>
                <input class="form-control" name="email" type="email" required value="<?= e($old['email']) ?>">
              </div>
            </div>
            <div class="mt-3 mb-3">
              <label class="form-label">Subject</label>
              <input class="form-control" name="subject" required value="<?= e($old['subject']) ?>">
            </div>
            <div class="mb-3">
              <label class="form-label">Message</label>
              <textarea class="form-control" rows="5" name="message" required><?= e($old['message']) ?></textarea>
            </div>
            <button class="btn btn-primary w-100" type="submit">Send message</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

