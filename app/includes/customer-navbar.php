<?php
/*
 * Top navigation for logged-in customers.
 *
 * - The menu is described ONCE in customer_nav_menu() (label, Lucide icon, URL path, and the route prefixes that make an
 *   entry "active"). Both the desktop bar and the mobile menu are rendered from that single list.
 * - The active entry is decided on the server from the current route ($ROUTE_NAME), so it survives refreshes and works for
 *   nested pages too (e.g. customer/booking/12 keeps "My Bookings" active, customer/messages/3 keeps "Messages").
 * - A dropdown's button shows the label + icon of the page you are on; when you are elsewhere it shows its own name.
 */
if (!function_exists('customer_nav_menu')) {
    function customer_nav_menu(): array {
        return [
            ['type' => 'link', 'label' => 'Home', 'icon' => 'house', 'path' => 'customer/dashboard',
             'match' => ['', 'home', 'customer', 'customer/dashboard'], 'exact' => true],
            ['type' => 'link', 'label' => 'Banquets', 'icon' => 'building-2', 'path' => 'customer/banquets',
             'match' => ['customer/banquets', 'customer/banquet', 'banquets', 'banquet']],
            ['type' => 'menu', 'id' => 'plan', 'label' => 'Plan Event', 'icon' => 'calendar-plus', 'items' => [
                ['label' => 'Create Reservation',    'icon' => 'calendar-plus',      'path' => 'customer/reserve',     'match' => ['customer/reserve']],
                ['label' => 'Event Simulator',       'icon' => 'trending-up',        'path' => 'customer/simulator',   'match' => ['customer/simulator']],
                ['label' => 'Weather Risk Checker',  'icon' => 'cloud-sun',          'path' => 'customer/weather',     'match' => ['customer/weather']],
                ['label' => 'Custom Services',       'icon' => 'sliders-horizontal', 'path' => 'customer/builder',     'match' => ['customer/builder']],
                ['label' => 'Convenience Services',  'icon' => 'bus',                'path' => 'customer/convenience', 'match' => ['customer/convenience', 'convenience-services']],
            ]],
            ['type' => 'menu', 'id' => 'bookings', 'label' => 'My Bookings', 'icon' => 'calendar-check', 'items' => [
                ['label' => 'My Dashboard',          'icon' => 'layout-dashboard',   'path' => 'customer/overview',    'match' => ['customer/overview']],
                ['label' => 'My Bookings',           'icon' => 'calendar-check',     'path' => 'customer/bookings',    'match' => ['customer/bookings', 'customer/booking']],
                ['label' => 'Messages',              'icon' => 'message-square',     'path' => 'customer/messages',    'match' => ['customer/messages'], 'badge' => 'messages'],
                ['label' => 'Payments',              'icon' => 'credit-card',        'path' => 'customer/payments',    'match' => ['customer/payments']],
                ['label' => 'Feedback & Reviews',    'icon' => 'star',               'path' => 'customer/feedback',    'match' => ['customer/feedback']],
                ['label' => 'Complaints',            'icon' => 'message-square-warning', 'path' => 'customer/complaints', 'match' => ['customer/complaints', 'customer/complaint']],
            ]],
            ['type' => 'menu', 'id' => 'services', 'label' => 'Services', 'icon' => 'concierge-bell', 'items' => [
                ['label' => 'Services',              'icon' => 'concierge-bell',     'path' => 'services',             'match' => ['services']],
                ['label' => 'Packages',              'icon' => 'package',            'path' => 'packages',             'match' => ['packages']],
                ['label' => 'How It Works',          'icon' => 'list-checks',        'path' => 'how-it-works',         'match' => ['how-it-works']],
                ['label' => 'About Us',              'icon' => 'info',               'path' => 'about',                'match' => ['about']],
                ['label' => 'Contact Us',            'icon' => 'mail',               'path' => 'contact',              'match' => ['contact']],
            ]],
        ];
    }
    /** Does $route belong to this menu entry? (exact route, or a nested route below one of its prefixes) */
    function nav_route_matches(?string $route, array $item): bool {
        if ($route === null) return false;
        foreach ($item['match'] as $p) {
            if ($route === $p) return true;
            if (empty($item['exact']) && $p !== '' && str_starts_with($route, $p . '/')) return true;
        }
        return false;
    }
    function nav_active_item(?string $route, array $items): ?array {
        foreach ($items as $it) if (nav_route_matches($route, $it)) return $it;
        return null;
    }
    function nav_icon(string $name, string $class = 'cn-ico'): string {
        return '<i data-lucide="' . e($name) . '" class="' . e($class) . '" aria-hidden="true"></i>';
    }
}

$r  = $ROUTE_NAME ?? ($GLOBALS['ROUTE_NAME'] ?? null);        // null on error pages -> nothing is highlighted
$cu = current_user();
$unreadMsgs = (int)db_val("SELECT COUNT(*) FROM messages m JOIN conversations c ON c.id = m.conversation_id WHERE c.user_id = ? AND m.sender_role = 'admin' AND m.is_read = 0", [$cu['id']]);
$badges = ['messages' => $unreadMsgs];
$notifActive = nav_route_matches($r, ['match' => ['customer/notifications']]);

// Account dropdown (profile page makes its button read "My Profile")
$accountItems = [['label' => 'My Profile', 'icon' => 'user', 'path' => 'customer/profile', 'match' => ['customer/profile']]];
$accountActive = nav_active_item($r, $accountItems);
?>
<nav class="navbar navbar-expand-lg customer-nav sticky-top no-print" aria-label="Main navigation">
  <div class="container">
    <a class="navbar-brand" href="<?= url('customer/dashboard') ?>"><?= site_logo_html(true) ?></a>

    <?php /* Phones/tablets: bell + menu button stay in the bar; everything else is inside the collapsible menu */ ?>
    <div class="d-flex align-items-center gap-2 order-lg-last d-lg-none">
      <a class="btn btn-light position-relative nav-icon-btn <?= $notifActive ? 'active' : '' ?>" href="<?= url('customer/notifications') ?>" aria-label="Notifications"><?= nav_icon('bell') ?><span class="notif-dot notif-count-m" hidden>0</span></a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#custNav" aria-controls="custNav" aria-expanded="false" aria-label="Toggle navigation"><i class="bi bi-list"></i></button>
    </div>

    <div class="collapse navbar-collapse" id="custNav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3 cn-main">
        <?php foreach (customer_nav_menu() as $entry): ?>
          <?php if ($entry['type'] === 'link'): $on = nav_route_matches($r, $entry); ?>
            <li class="nav-item"><a class="nav-link <?= $on ? 'active' : '' ?>" <?= $on ? 'aria-current="page"' : '' ?> href="<?= url($entry['path']) ?>"><?= nav_icon($entry['icon']) ?><span class="cn-label"><?= e($entry['label']) ?></span></a></li>
          <?php else:
            $active = nav_active_item($r, $entry['items']);
            $shown  = $active ?? $entry;                       // dynamic label: current page name, else the menu's own name
            $menuId = 'cn-menu-' . $entry['id'];
            $dot    = !empty($badges['messages']) && $entry['id'] === 'bookings'; ?>
            <li class="nav-item cn-dd" data-cn-dd>
              <button type="button" class="nav-link cn-toggle <?= $active ? 'active' : '' ?>" aria-haspopup="true" aria-expanded="false" aria-controls="<?= $menuId ?>" data-default-label="<?= e($entry['label']) ?>">
                <?= nav_icon($shown['icon']) ?><span class="cn-label"><?= e($shown['label']) ?></span><?php if ($dot): ?><span class="cn-dot" title="Unread messages"></span><?php endif; ?><?= nav_icon('chevron-down', 'cn-caret') ?>
              </button>
              <ul class="cn-menu" id="<?= $menuId ?>" role="menu">
                <?php foreach ($entry['items'] as $it): $on = nav_route_matches($r, $it); ?>
                  <li role="none"><a class="cn-item <?= $on ? 'active' : '' ?>" role="menuitem" <?= $on ? 'aria-current="page"' : '' ?> href="<?= url($it['path']) ?>">
                    <?= nav_icon($it['icon']) ?><span><?= e($it['label']) ?></span>
                    <?php if (!empty($it['badge']) && !empty($badges[$it['badge']])): ?><b class="count-pill ms-auto"><?= (int)$badges[$it['badge']] ?></b><?php endif; ?>
                  </a></li>
                <?php endforeach; ?>
              </ul>
            </li>
          <?php endif; ?>
        <?php endforeach; ?>
      </ul>

      <ul class="navbar-nav align-items-lg-center cn-right">
        <?php /* Desktop notification bell: same markup / ids as before so the existing notification script keeps working */ ?>
        <li class="nav-item d-none d-lg-block">
          <div class="dropdown">
            <button class="btn btn-light position-relative nav-icon-btn <?= $notifActive ? 'active' : '' ?>" id="notifBtn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-label="Notifications">
              <?= nav_icon('bell') ?><span class="notif-dot" id="notifCount" hidden>0</span>
            </button>
            <div class="dropdown-menu dropdown-menu-end notif-menu p-0">
              <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom"><strong>Notifications</strong><button class="btn btn-link btn-sm p-0" id="markAllRead">Mark all read</button></div>
              <div id="notifList" class="notif-list"><div class="p-3 text-muted small">Loading...</div></div>
              <a class="d-block text-center py-2 border-top small" href="<?= url('customer/notifications') ?>">View all notifications</a>
            </div>
          </div>
        </li>
        <li class="nav-item cn-dd cn-account-dd" data-cn-dd>
          <button type="button" class="nav-link cn-toggle cn-account <?= $accountActive ? 'active' : '' ?>" aria-haspopup="true" aria-expanded="false" aria-controls="cn-menu-account">
            <img src="<?= e(user_avatar($cu)) ?>" alt="" class="avatar-xs"><span class="cn-label"><?= e($accountActive['label'] ?? 'Account') ?></span><?= nav_icon('chevron-down', 'cn-caret') ?>
          </button>
          <ul class="cn-menu cn-menu-end" id="cn-menu-account" role="menu">
            <li class="cn-account-head" role="none"><img src="<?= e(user_avatar($cu)) ?>" alt="" class="avatar-md"><div><strong><?= e($cu['full_name']) ?></strong><small class="d-block"><?= e($cu['email']) ?></small></div></li>
            <li class="cn-sep" role="separator"></li>
            <?php foreach ($accountItems as $it): $on = nav_route_matches($r, $it); ?>
              <li role="none"><a class="cn-item <?= $on ? 'active' : '' ?>" role="menuitem" <?= $on ? 'aria-current="page"' : '' ?> href="<?= url($it['path']) ?>"><?= nav_icon($it['icon']) ?><span><?= e($it['label']) ?></span></a></li>
            <?php endforeach; ?>
            <li role="none"><a class="cn-item cn-logout" role="menuitem" href="<?= url('logout') ?>"><?= nav_icon('log-out') ?><span>Logout</span></a></li>
          </ul>
        </li>
      </ul>
    </div>
  </div>
</nav>
<script src="https://unpkg.com/lucide@0.469.0/dist/umd/lucide.min.js" defer></script>
<script src="<?= asset('js/nav.js') ?>" defer></script>
