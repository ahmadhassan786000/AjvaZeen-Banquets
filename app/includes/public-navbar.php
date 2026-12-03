<?php
$r = $ROUTE_NAME ?? '';
$nav = ['' => 'Home', 'banquets' => 'Banquets', 'services' => 'Services', 'packages' => 'Packages', 'how-it-works' => 'How It Works', 'about' => 'About Us', 'contact' => 'Contact'];
?>
<nav class="navbar navbar-expand-lg public-nav sticky-top">
  <div class="container">
    <a class="navbar-brand" href="<?= url() ?>"><?= site_logo_html(true) ?></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#pubNav" aria-controls="pubNav" aria-expanded="false" aria-label="Toggle navigation"><i class="bi bi-list"></i></button>
    <div class="collapse navbar-collapse" id="pubNav">
      <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
        <?php foreach ($nav as $path => $label): $active = ($path === '' ? ($r === '' || $r === 'home') : $r === $path); ?>
          <li class="nav-item"><a class="nav-link <?= $active ? 'active' : '' ?>" href="<?= url($path) ?>"><?= e($label) ?></a></li>
        <?php endforeach; ?>
      </ul>
      <div class="d-flex gap-2">
        <?php if (is_logged_in()): ?>
          <a class="btn btn-outline-royal btn-sm" href="<?= url(is_admin() ? 'admin/dashboard' : 'customer/dashboard') ?>"><i class="bi bi-speedometer2"></i> My Panel</a>
          <a class="btn btn-royal btn-sm" href="<?= url('logout') ?>">Logout</a>
        <?php else: ?>
          <a class="btn btn-outline-royal btn-sm" href="<?= url('login') ?>">Login</a>
          <a class="btn btn-royal btn-sm" href="<?= url('register') ?>">Register</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
