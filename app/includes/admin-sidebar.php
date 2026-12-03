<?php
$r = $ROUTE_NAME ?? '';
$newContact = (int)db_val("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'");
$openComplaints = (int)db_val("SELECT COUNT(*) FROM complaints WHERE status = 'open'");
$pendingPay = (int)db_val("SELECT COUNT(*) FROM payments WHERE status = 'pending'") + (int)db_val("SELECT COUNT(*) FROM refunds WHERE status = 'requested'");   // payments to verify + refunds to send
$pendingBk = (int)db_val("SELECT COUNT(*) FROM bookings WHERE status = 'pending'");
$unreadMsgs = (int)db_val("SELECT COUNT(*) FROM messages WHERE sender_role = 'customer' AND is_read = 0");
$pendingFb = (int)db_val("SELECT COUNT(*) FROM feedback WHERE status = 'pending'");
$pendingConv = (int)db_val("SELECT COUNT(DISTINCT booking_id) FROM booking_convenience_services WHERE status = 'pending'");
$items = [
 ['admin/dashboard','bi-grid-1x2','Dashboard'], ['admin/banquets','bi-buildings','Banquet Management'], ['admin/bookings','bi-calendar-check','Booking Management', $pendingBk],
 ['admin/customers','bi-people','Customer Management'], ['admin/services','bi-stars','Service Management'], ['admin/packages','bi-box2-heart','Package Management'], ['admin/categories','bi-tags','Category Management'],
 ['admin/convenience','bi-bus-front','Convenience Services', $pendingConv], ['admin/payments','bi-credit-card','Payment Management', $pendingPay], ['admin/feedback','bi-star','Feedback Management', $pendingFb],
 ['admin/messages','bi-chat-dots','Messages', $newContact + $unreadMsgs], ['admin/complaints','bi-exclamation-octagon','Complaint Management', $openComplaints],
 ['admin/settings','bi-gear','Website Settings'], ['admin/profile','bi-person-circle','Profile'],
];
?>
<aside class="side-nav" id="sideNav">
  <a class="side-brand" href="<?= url('admin/dashboard') ?>"><?= site_logo_html(true) ?></a>
  <ul class="side-menu">
    <?php foreach ($items as $it): $active = str_starts_with($r, $it[0]) || str_starts_with($r, rtrim($it[0], 's') . '/') || ($it[0] === 'admin/dashboard' && $r === 'admin') || ($it[0] === 'admin/banquets' && str_starts_with($r, 'admin/banquet-form')) || ($it[0] === 'admin/services' && str_starts_with($r, 'admin/service-form')) || ($it[0] === 'admin/packages' && str_starts_with($r, 'admin/package-form')) || ($it[0] === 'admin/convenience' && str_starts_with($r, 'admin/convenience-form')) || ($it[0] === 'admin/messages' && $r === 'admin/contact') || ($it[0] === 'admin/dashboard' && $r === 'admin/reports'); ?>
      <li><a href="<?= url($it[0]) ?>" class="<?= $active ? 'active' : '' ?>"><i class="bi <?= $it[1] ?>"></i><span><?= $it[2] ?></span><?php if (!empty($it[3])): ?><b class="count-pill"><?= (int)$it[3] ?></b><?php endif; ?></a></li>
    <?php endforeach; ?>
    <li><a href="<?= url('logout') ?>"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a></li>
  </ul>
</aside>
<script>
/* Keep the sidebar scroll position between page loads */
(function () {
  var nav = document.getElementById('sideNav'); if (!nav) return;
  var key = 'az_admin_side_scroll';
  try { var v = sessionStorage.getItem(key); if (v !== null) nav.scrollTop = parseInt(v, 10) || 0; } catch (e) {}
  var a = nav.querySelector('a.active');
  if (a) { var ar = a.getBoundingClientRect(), nr = nav.getBoundingClientRect(); if (ar.top < nr.top || ar.bottom > nr.bottom) a.scrollIntoView({ block: 'center' }); }
  function save() { try { sessionStorage.setItem(key, nav.scrollTop); } catch (e) {} }
  nav.addEventListener('scroll', save, { passive: true }); window.addEventListener('pagehide', save);
})();
</script>
