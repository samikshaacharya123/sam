<?php
declare(strict_types=1);

// Pages should include auth.php first when they need session/user.
if (session_status() !== PHP_SESSION_ACTIVE) {
    // Safe fallback for public pages
    session_start();
}

$pageTitle = $pageTitle ?? 'Gharsahayogi';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?></title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="/gharsahayogi/assets/css/style.css">
</head>
<body class="bg-light" style="font-family: Poppins, sans-serif;">

