<?php
require_once __DIR__ . '/helpers.php';
$pageTitle = $pageTitle ?? (SITE_NAME . ' — ' . SITE_TAGLINE);
$pageDescription = $pageDescription ?? 'Serene boutique hotel booking experience crafted with quiet luxury and effortless reservations.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($pageDescription) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <header class="site-header">
    <div class="container nav-bar">
      <a href="index.php" class="brand" aria-label="<?= e(SITE_NAME) ?> home">
        <span class="brand__mark" aria-hidden="true">V</span>
        <span class="brand__text">
          <span class="brand__name"><?= e(SITE_NAME) ?></span>
          <span class="brand__sub">Tamil Nadu</span>
        </span>
      </a>

      <nav aria-label="Primary navigation">
        <ul class="nav-links">
          <li><a href="index.php" class="nav-link <?= is_active_page('index.php') ?>">Home</a></li>
          <li><a href="rooms.php" class="nav-link <?= is_active_page('rooms.php') ?>">Rooms &amp; Suites</a></li>
          <li><a href="booking.php" class="nav-link <?= is_active_page('booking.php') ?>">Reservations</a></li>
          <li><a href="contact.php" class="nav-link <?= is_active_page('contact.php') ?>">Contact</a></li>
        </ul>
      </nav>

      <div class="nav-actions">
        <a href="booking.php" class="btn btn--primary btn--sm">Book Now</a>
        <button type="button" class="nav-toggle" aria-label="Toggle navigation menu" aria-expanded="false">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
            <line x1="3" y1="6" x2="21" y2="6"></line>
            <line x1="3" y1="12" x2="21" y2="12"></line>
            <line x1="3" y1="18" x2="21" y2="18"></line>
          </svg>
        </button>
      </div>
    </div>
  </header>
  <main>
