<?php
$r = $ROUTE_NAME ?? '';
$unreadMsgs = (int)db_val("SELECT COUNT(*) FROM messages m JOIN conversations c ON c.id = m.conversation_id WHERE c.user_id = ? AND m.sender_role = 'admin' AND m.is_read = 0", [current_user()['id']]);
$items = [
 ['customer/dashboard','bi-grid-1x2','Dashboard'], ['customer/banquets','bi-buildings','Explore Banquets'], ['customer/bookings','bi-calendar-check','My Bookings'],
 ['customer/reserve','bi-calendar-plus','Create Reservation'], ['customer/simulator','bi-graph-up-arrow','Event Simulator'], ['customer/weather','bi-cloud-sun','Weather Alerts'],
 ['customer/builder','bi-sliders','Custom Services'], ['customer/convenience','bi-bus-front','Convenience Services'], ['customer/payments','bi-credit-card','Payments'],
 ['customer/messages','bi-chat-dots','Messages', $unreadMsgs], ['customer/complaints','bi-exclamation-octagon','Complaints'], ['customer/feedback','bi-star','Feedback & Reviews'],
 ['customer/notifications','bi-bell','Notifications'], ['customer/profile','bi-person-circle','My Profile'],
];
?>
<aside class="side-nav" id="sideNav">
  <a class="side-brand" href="<?= url() ?>"><?= site_logo_html(true) ?></a>
  <ul class="side-menu">
    <?php foreach ($items as $it): $active = str_starts_with($r, $it[0]) || str_starts_with($r, rtrim($it[0], 's') . '/') || ($it[0] === 'customer/dashboard' && $r === 'customer'); ?>
      <li><a href="<?= url($it[0]) ?>" class="<?= $active ? 'active' : '' ?>"><i class="bi <?= $it[1] ?>"></i><span><?= $it[2] ?></span><?php if (!empty($it[3])): ?><b class="count-pill"><?= (int)$it[3] ?></b><?php endif; ?></a></li>
    <?php endforeach; ?>
    <li><a href="<?= url('logout') ?>"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a></li>
  </ul>
</aside>
