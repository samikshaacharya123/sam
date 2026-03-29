<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'About - Gharsahayogi';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-9">
      <div class="card shadow-sm">
        <div class="card-body p-4">
          <h1 class="h4 mb-2">About Gharsahayogi</h1>
          <p class="text-muted">
            Gharsahayogi is a DBMS-based household service platform that connects users with trusted service providers
            for cleaning, plumbing, electrical work, gardening, and more.
          </p>
          <hr>
          <div class="row g-3">
            <div class="col-md-6">
              <div class="fw-semibold">Core features</div>
              <ul class="text-muted mb-0">
                <li>User registration & login</li>
                <li>Browse categories, providers, services</li>
                <li>Booking workflow with statuses</li>
                <li>Ratings & reviews after completion</li>
                <li>Admin moderation + audit logs</li>
              </ul>
            </div>
            <div class="col-md-6">
              <div class="fw-semibold">Tech stack</div>
              <ul class="text-muted mb-0">
                <li>PHP + PDO (prepared statements)</li>
                <li>MySQL (phpMyAdmin import)</li>
                <li>HTML/CSS/JS + Bootstrap</li>
                <li>XAMPP for local development</li>
              </ul>
            </div>
          </div>
          <div class="mt-4">
            <a class="btn btn-primary" href="/gharsahayogi/services.php">Explore services</a>
            <a class="btn btn-outline-primary" href="/gharsahayogi/contact.php">Contact</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

