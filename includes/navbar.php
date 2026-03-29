<?php
declare(strict_types=1);

// Requires functions.php for e(), is_logged_in(), is_admin(), current_user()
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container">
    <a class="navbar-brand fw-semibold" href="/gharsahayogi/index.php">Gharsahayogi</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link" href="/gharsahayogi/index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="/gharsahayogi/services.php">Services</a></li>
        <li class="nav-item"><a class="nav-link" href="/gharsahayogi/categories.php">Categories</a></li>
        <li class="nav-item"><a class="nav-link" href="/gharsahayogi/providers.php">Providers</a></li>
        <li class="nav-item"><a class="nav-link" href="/gharsahayogi/contact.php">Contact</a></li>
        <li class="nav-item"><a class="nav-link" href="/gharsahayogi/about.php">About</a></li>
      </ul>

      <ul class="navbar-nav ms-auto">
        <?php if (is_logged_in()): ?>
          <li class="nav-item">
            <a class="nav-link" href="/gharsahayogi/dashboard.php">Dashboard</a>
          </li>
          <?php if (is_admin()): ?>
            <li class="nav-item">
              <a class="nav-link" href="/gharsahayogi/admin/dashboard.php">Admin</a>
            </li>
          <?php endif; ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
              <?= e((current_user()['full_name'] ?? 'Account')) ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="/gharsahayogi/profile.php">My Profile</a></li>
              <li><a class="dropdown-item" href="/gharsahayogi/bookings.php">My Bookings</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item text-danger" href="/gharsahayogi/logout.php">Logout</a></li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="/gharsahayogi/register.php">Register</a></li>
          <li class="nav-item"><a class="nav-link" href="/gharsahayogi/login.php">Login</a></li>
          <li class="nav-item"><a class="nav-link" href="/gharsahayogi/admin/login.php">Admin Login</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<?php if (!empty($_SESSION['_flash']['error']) || !empty($_SESSION['_flash']['success'])): ?>
  <div class="container mt-3">
    <?php $err = flash_get('error'); ?>
    <?php if ($err !== ''): ?>
      <div class="alert alert-danger"><?= e($err) ?></div>
    <?php endif; ?>
    <?php $ok = flash_get('success'); ?>
    <?php if ($ok !== ''): ?>
      <div class="alert alert-success"><?= e($ok) ?></div>
    <?php endif; ?>
  </div>
<?php endif; ?>

