<?php
/* Layout opener. Expects $page_title and $layout ('public' | 'customer' | 'admin' | 'auth') */
$layout = $layout ?? 'public';
$siteName = setting('site_name', APP_NAME);
$u = current_user();
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <meta name="base-url" content="<?= e(BASE_URL) ?>">
  <title><?= e(($page_title ?? 'Welcome') . ' | ' . $siteName) ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= asset('images/logo/favicon.svg') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= asset('css/style.css') ?>" rel="stylesheet">
  <?php if (in_array($layout, ['public', 'auth', 'customer'], true)): ?><link href="<?= asset('css/public.css') ?>" rel="stylesheet"><?php endif; ?>
  <?php if ($layout === 'customer' || ($layout === 'public' && is_customer_logged_in())): ?><link href="<?= asset('css/customer.css') ?>" rel="stylesheet"><?php endif; ?>
  <?php if ($layout === 'admin'): ?><link href="<?= asset('css/customer.css') ?>" rel="stylesheet"><link href="<?= asset('css/admin.css') ?>" rel="stylesheet"><?php endif; ?>
</head>
<body class="layout-<?= e($layout) ?><?= ($layout === 'admin' && in_array($ROUTE_NAME ?? '', ['admin', 'admin/dashboard'], true)) ? ' page-admin-dashboard' : '' ?>">
<?php if ($layout === 'public'): ?>
  <?php include APP_PATH . '/includes/' . (is_customer_logged_in() ? 'customer' : 'public') . '-navbar.php'; ?>
  <main>
  <?php if (empty($flash_in_content)): ?><div class="container"><?php include APP_PATH . '/includes/alerts.php'; ?></div><?php endif; ?>
<?php elseif ($layout === 'auth'): ?>
  <main class="auth-wrap">
<?php elseif ($layout === 'customer'): ?>
  <?php include APP_PATH . '/includes/customer-navbar.php'; ?>
  <main class="content-area customer-content container">
    <?php include APP_PATH . '/includes/alerts.php'; ?>
<?php else: ?>
  <div class="app-shell">
    <?php include APP_PATH . '/includes/admin-sidebar.php'; ?>
    <div class="app-main">
      <button class="btn btn-light shadow-sm mobile-menu-btn d-lg-none" id="sideToggle" aria-label="Open menu"><i class="bi bi-list"></i></button>
      <main class="content-area">
        <?php include APP_PATH . '/includes/alerts.php'; ?>
<?php endif; ?>
