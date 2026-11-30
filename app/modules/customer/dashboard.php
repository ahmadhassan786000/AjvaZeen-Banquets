<?php
require APP_PATH . '/middleware/auth.php';
$user = current_user();
$uid = $user['id'];
$cnt = fn($st = null) => (int)db_val("SELECT COUNT(*) FROM bookings WHERE user_id = ?" . ($st ? " AND status = '$st'" : ''), [$uid]);
$stats = ['total' => $cnt(), 'pending' => $cnt('pending'), 'confirmed' => $cnt('confirmed'), 'completed' => $cnt('completed')];
$upcoming = db_all("SELECT b.*, bq.name AS banquet_name FROM bookings b JOIN banquets bq ON bq.id = b.banquet_id WHERE b.user_id = ? AND b.status IN ('pending','confirmed') AND b.event_date >= CURDATE() ORDER BY b.event_date, b.start_time LIMIT 3", [$uid]);
$recent = db_all("SELECT b.*, bq.name AS banquet_name FROM bookings b JOIN banquets bq ON bq.id = b.banquet_id WHERE b.user_id = ? ORDER BY b.created_at DESC LIMIT 5", [$uid]);
$payments = db_all("SELECT p.*, b.reference FROM payments p JOIN bookings b ON b.id = p.booking_id WHERE p.user_id = ? ORDER BY p.created_at DESC LIMIT 5", [$uid]);
$openComplaints = (int)db_val("SELECT COUNT(*) FROM complaints WHERE user_id = ? AND status IN ('open','in_progress')", [$uid]);

// One in-app reminder per confirmed booking happening within 3 days
foreach (db_all("SELECT id, reference, event_date FROM bookings WHERE user_id = ? AND status = 'confirmed' AND event_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY)", [$uid]) as $r) {
    $link = 'customer/booking/' . $r['id'];
    if (!db_val("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND link = ? AND type = 'warning' AND title = 'Event reminder'", [$uid, $link]))
        notify($uid, 'Event reminder', 'Your event ' . $r['reference'] . ' is on ' . fmt_date($r['event_date']) . '. Check the weather and your balance.', $link, 'warning');
}
$page_title = 'Dashboard'; $layout = 'customer';
include APP_PATH . '/includes/header.php';
?>
<div class="welcome-card mb-4 d-flex flex-wrap align-items-center gap-3">
  <img src="<?= e(user_avatar($user)) ?>" class="avatar-lg" alt="">
  <div class="flex-grow-1"><h1 class="font-display h2 mb-1">Welcome back, <?= e($user['full_name']) ?>!</h1><p class="mb-0 text-white-50">Plan your next event with us. <?= e($user['email']) ?> &middot; <?= e($user['phone']) ?></p></div>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-gold" href="<?= url('customer/banquets') ?>">Explore Banquets</a><a class="btn btn-light" href="<?= url('customer/reserve') ?>">Create Reservation</a>
    <a class="btn btn-outline-light" href="<?= url('customer/builder') ?>">Customize Services</a><a class="btn btn-outline-light" href="<?= url('customer/weather') ?>">Check Weather</a>
  </div>
</div>
<div class="row g-3 mb-4">
  <?php foreach ([['bi-calendar-check','Total bookings',$stats['total']],['bi-hourglass-split','Pending',$stats['pending']],['bi-patch-check','Confirmed',$stats['confirmed']],['bi-flag','Completed',$stats['completed']],['bi-exclamation-octagon','Open complaints',$openComplaints]] as $s): ?>
    <div class="col-6 col-lg"><div class="stat-card d-flex align-items-center gap-3"><div class="icon"><i class="bi <?= $s[0] ?>"></i></div><div><div class="num"><?= $s[2] ?></div><div class="lbl"><?= $s[1] ?></div></div></div></div>
  <?php endforeach; ?>
</div>
<div class="row g-4">
  <div class="col-lg-6"><div class="card h-100"><div class="card-header d-flex justify-content-between">Upcoming events <a class="small" href="<?= url('customer/bookings') ?>">View all</a></div><div class="card-body">
    <?php foreach ($upcoming as $b): ?><a class="d-flex gap-3 align-items-center text-decoration-none text-dark mb-3" href="<?= url('customer/booking/' . $b['id']) ?>"><img src="<?= e(banquet_cover($b['banquet_id'])) ?>" style="width:84px;height:60px;object-fit:cover;border-radius:10px" alt="">
      <div class="flex-grow-1"><strong><?= e($b['banquet_name']) ?></strong><div class="small text-muted"><?= fmt_date($b['event_date']) ?> &middot; <?= fmt_time($b['start_time']) ?></div></div><?= status_badge($b['status']) ?></a><?php endforeach; ?>
    <?php if (!$upcoming): ?><div class="empty-state py-4"><i class="bi bi-calendar-plus"></i>No upcoming events.<br><a href="<?= url('customer/reserve') ?>">Create a reservation</a></div><?php endif; ?></div></div></div>
  <div class="col-lg-6"><div class="card h-100"><div class="card-header d-flex justify-content-between">Recent payments <a class="small" href="<?= url('customer/payments') ?>">View all</a></div><div class="table-responsive"><table class="table table-sm mb-0"><tbody>
    <?php foreach ($payments as $p): ?><tr><td><?= e($p['reference']) ?><br><small class="text-muted"><?= fmt_date($p['created_at']) ?></small></td><td><?= money($p['amount']) ?></td><td><?= status_badge($p['status']) ?></td></tr><?php endforeach; ?>
    <?php if (!$payments): ?><tr><td class="text-muted p-4">No payments yet.</td></tr><?php endif; ?></tbody></table></div></div></div>
  <div class="col-12"><div class="card"><div class="card-header">Recent reservations</div><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Reference</th><th>Banquet</th><th>Date</th><th>Total</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($recent as $b): ?><tr><td><a href="<?= url('customer/booking/' . $b['id']) ?>"><?= e($b['reference']) ?></a></td><td><?= e($b['banquet_name']) ?></td><td><?= fmt_date($b['event_date']) ?></td><td><?= money(booking_payable_total($b)) ?></td><td><?= status_badge($b['status']) ?></td></tr><?php endforeach; ?>
    <?php if (!$recent): ?><tr><td colspan="5" class="text-muted p-4">No reservations yet.</td></tr><?php endif; ?></tbody></table></div></div></div>
</div>
<?php include APP_PATH . '/includes/footer.php';
