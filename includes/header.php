<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/flash.php';
require_once __DIR__ . '/helpers.php';

$pageTitle = (isset($pageTitle) && is_string($pageTitle) && $pageTitle !== '')
    ? $pageTitle
    : 'pecelLele Inventaris';
$activeNav = (isset($activeNav) && is_string($activeNav)) ? $activeNav : '';

$admin = current_admin();
$adminName = $admin['name'] ?? 'Admin';
$adminInitials = admin_initials($adminName);

$navItems = [
    'dashboard'  => ['href' => app_url('index.php'),            'label' => 'Dashboard', 'icon' => 'bi-grid-1x2'],
    'items'      => ['href' => app_url('pages/items.php'),      'label' => 'Barang',    'icon' => 'bi-box-seam'],
    'categories' => ['href' => app_url('pages/categories.php'), 'label' => 'Kategori',  'icon' => 'bi-tags'],
    'suppliers'  => ['href' => app_url('pages/suppliers.php'),  'label' => 'Supplier',  'icon' => 'bi-truck'],
];
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;500;600;700;800&family=Varela+Round&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(app_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
  <a class="skip-link" href="#main">Langsung ke konten utama</a>

  <header class="site-header">
    <div class="container-xxl header-inner">
      <a class="brand" href="<?= e(app_url('index.php')) ?>" aria-label="pecelLele Inventaris — ke Dashboard">
        <span class="brand-mark"><i class="bi bi-box-seam" aria-hidden="true"></i></span>
        <span class="brand-copy">
          <span class="brand-name">pecelLele</span>
          <span class="brand-sub">Inventaris</span>
        </span>
      </a>

      <nav class="pill-nav" id="mainNav" aria-label="Navigasi utama">
        <?php foreach ($navItems as $key => $nav): ?>
          <a href="<?= e($nav['href']) ?>"<?= $activeNav === $key ? ' aria-current="page"' : '' ?>>
            <i class="bi <?= e($nav['icon']) ?>" aria-hidden="true"></i><span><?= e($nav['label']) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>

      <div class="header-actions">
        <div class="user-chip d-none d-lg-inline-flex">
          <span class="avatar" aria-hidden="true"><?= e($adminInitials) ?></span>
          <span><?= e($adminName) ?></span>
        </div>
        <form method="post" action="<?= e(app_url('auth/logout.php')) ?>" class="d-inline">
          <?= csrf_field() ?>
          <button type="submit" class="btn-logout" aria-label="Keluar dari akun">
            <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
            <span class="d-none d-sm-inline">Keluar</span>
          </button>
        </form>
      </div>
    </div>
  </header>

  <main class="container-xxl main-wrap" id="main" tabindex="-1">
