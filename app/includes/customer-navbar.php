<?php
/* Top navigation for logged-in customers (replaces the old left sidebar). */
$r = $ROUTE_NAME ?? '';
$cu = current_user();
$unreadMsgs = (int)db_val("SELECT COUNT(*) FROM messages m JOIN conversations c ON c.id = m.conversation_id WHERE c.user_id = ? AND m.sender_role = 'admin' AND m.is_read = 0", [$cu['id']]);
$is = fn(array $prefixes) => (bool)array_filter($prefixes, fn($p) => $r === $p || str_starts_with($r, $p . '/'));

$planItems = [
  ['customer/reserve',     'bi-calendar-plus',   'Create Reservation'],
  ['customer/simulator',   'bi-graph-up-arrow',  'Event Simulator'],
  ['customer/weather',     'bi-cloud-sun',       'Weather Alerts'],
  ['customer/builder',     'bi-sliders',         'Custom Services'],
  ['customer/convenience', 'bi-bus-front',       'Convenience Services'],
];
$planActive = $is(array_column($planItems, 0));
$planLabel = 'Plan Event';   // on a Plan Event page the menu shows that page's name instead
foreach ($planItems as $it) if ($is([$it[0]])) { $planLabel = $it[2]; break; }
?>
<nav class="navbar navbar-expand-lg customer-nav sticky-top no-print">
  <div class="container">
    <a class="navbar-brand" href="<?= url('customer/dashboard') ?>"><?= site_logo_html(true) ?></a>
    <div class="d-flex align-items-center gap-2 order-lg-last">
      <div class="d-none d-lg-flex align-items-center gap-2">
      <div class="dropdown">
        <button class="btn btn-light position-relative nav-icon-btn" id="notifBtn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-label="Notifications">
          <i class="bi bi-bell"></i><span class="notif-dot" id="notifCount" hidden>0</span>
        </button>
        <div class="dropdown-menu dropdown-menu-end notif-menu p-0">
          <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom"><strong>Notifications</strong><button class="btn btn-link btn-sm p-0" id="markAllRead">Mark all read</button></div>
          <div id="notifList" class="notif-list"><div class="p-3 text-muted small">Loading...</div></div>
          <a class="d-block text-center py-2 border-top small" href="<?= url('customer/notifications') ?>">View all notifications</a>
        </div>
      </div>
      <div class="dropdown">
        <button class="btn btn-gold account-btn d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
          <img src="<?= e(user_avatar($cu)) ?>" alt="" class="avatar-xs"><span class="d-none d-sm-inline">Account</span><?php if ($unreadMsgs): ?><span style="width:9px;height:9px;border-radius:50%;background:#d6336c;display:inline-block" title="Unread messages"></span><?php endif; ?><i class="bi bi-chevron-down small"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end account-menu">
          <li class="account-head"><strong><?= e($cu['full_name']) ?></strong><small class="d-block text-muted"><?= e($cu['email']) ?></small></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item" href="<?= url('customer/overview') ?>"><i class="bi bi-grid-1x2 me-2"></i>My dashboard</a></li>
          <li><a class="dropdown-item d-flex align-items-center" href="<?= url('customer/messages') ?>"><i class="bi bi-chat-dots me-2"></i>Messages<?php if ($unreadMsgs): ?> <b class="count-pill ms-auto"><?= $unreadMsgs ?></b><?php endif; ?></a></li>
          <li><a class="dropdown-item" href="<?= url('customer/profile') ?>"><i class="bi bi-person me-2"></i>My profile</a></li>
          <li><a class="dropdown-item" href="<?= url('customer/payments') ?>"><i class="bi bi-credit-card me-2"></i>Payments</a></li>
          <li><a class="dropdown-item" href="<?= url('customer/feedback') ?>"><i class="bi bi-star me-2"></i>Feedback &amp; Reviews</a></li>
          <li><a class="dropdown-item" href="<?= url('customer/complaints') ?>"><i class="bi bi-exclamation-octagon me-2"></i>Complaints</a></li>
          <li><a class="dropdown-item" href="<?= url('customer/notifications') ?>"><i class="bi bi-bell me-2"></i>Notifications</a></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item" href="<?= url('how-it-works') ?>"><i class="bi bi-signpost-split me-2"></i>How It Works</a></li>
          <li><a class="dropdown-item" href="<?= url('about') ?>"><i class="bi bi-info-circle me-2"></i>About Us</a></li>
          <li><a class="dropdown-item" href="<?= url('contact') ?>"><i class="bi bi-envelope me-2"></i>Contact Us</a></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item text-danger" href="<?= url('logout') ?>"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
        </ul>
      </div>
      </div>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#custNav" aria-controls="custNav" aria-expanded="false" aria-label="Toggle navigation"><i class="bi bi-list"></i></button>
    </div>
    <div class="collapse navbar-collapse" id="custNav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
        <li class="nav-item"><a class="nav-link <?= in_array($r, ['', 'home', 'customer', 'customer/dashboard'], true) ? 'active' : '' ?>" href="<?= url('customer/dashboard') ?>">Home</a></li>
        <li class="nav-item"><a class="nav-link <?= $is(['customer/banquets', 'customer/banquet']) ? 'active' : '' ?>" href="<?= url('customer/banquets') ?>">Banquets</a></li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle <?= $planActive ? 'active' : '' ?>" href="#" data-bs-toggle="dropdown" aria-expanded="false"><?= e($planLabel) ?></a>
          <ul class="dropdown-menu">
            <?php foreach ($planItems as $it): ?>
              <li><a class="dropdown-item <?= $is([$it[0]]) ? 'active' : '' ?>" href="<?= url($it[0]) ?>"><i class="bi <?= $it[1] ?> me-2"></i><?= e($it[2]) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </li>
        <li class="nav-item"><a class="nav-link <?= $is(['customer/bookings', 'customer/booking']) ? 'active' : '' ?>" href="<?= url('customer/bookings') ?>">My Bookings</a></li>
        <li class="nav-item"><a class="nav-link <?= $is(['services', 'convenience-services']) ? 'active' : '' ?>" href="<?= url('services') ?>">Services</a></li>
        <li class="nav-item"><a class="nav-link <?= $is(['packages']) ? 'active' : '' ?>" href="<?= url('packages') ?>">Packages</a></li>
      </ul>
      <?php /* Mobile: everything that lives in the bell / account buttons on desktop is inside this menu */ ?>
      <div class="mobile-account d-lg-none">
        <ul class="navbar-nav">
          <li class="nav-item"><a class="nav-link" href="<?= url('customer/notifications') ?>"><i class="bi bi-bell me-2"></i>Notifications <b class="count-pill notif-count-m" hidden>0</b></a></li>
          <li class="nav-item"><a class="nav-link <?= $is(['customer/messages']) ? 'active' : '' ?>" href="<?= url('customer/messages') ?>"><i class="bi bi-chat-dots me-2"></i>Messages<?php if ($unreadMsgs): ?> <b class="count-pill"><?= $unreadMsgs ?></b><?php endif; ?></a></li>
          <li class="nav-item"><a class="nav-link" href="<?= url('customer/overview') ?>"><i class="bi bi-grid-1x2 me-2"></i>My dashboard</a></li>
          <li class="nav-item"><a class="nav-link <?= $is(['customer/profile']) ? 'active' : '' ?>" href="<?= url('customer/profile') ?>"><i class="bi bi-person me-2"></i>My profile</a></li>
          <li class="nav-item"><a class="nav-link <?= $is(['customer/payments']) ? 'active' : '' ?>" href="<?= url('customer/payments') ?>"><i class="bi bi-credit-card me-2"></i>Payments</a></li>
          <li class="nav-item"><a class="nav-link <?= $is(['customer/feedback']) ? 'active' : '' ?>" href="<?= url('customer/feedback') ?>"><i class="bi bi-star me-2"></i>Feedback &amp; Reviews</a></li>
          <li class="nav-item"><a class="nav-link <?= $is(['customer/complaints']) ? 'active' : '' ?>" href="<?= url('customer/complaints') ?>"><i class="bi bi-exclamation-octagon me-2"></i>Complaints</a></li>
          <li class="nav-item mobile-sep"></li>
          <li class="nav-item"><a class="nav-link" href="<?= url('how-it-works') ?>"><i class="bi bi-signpost-split me-2"></i>How It Works</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= url('about') ?>"><i class="bi bi-info-circle me-2"></i>About Us</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= url('contact') ?>"><i class="bi bi-envelope me-2"></i>Contact Us</a></li>
          <li class="nav-item mobile-sep"></li>
          <li class="nav-item"><a class="nav-link mobile-logout" href="<?= url('logout') ?>"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
        </ul>
      </div>
    </div>
  </div>
</nav>
