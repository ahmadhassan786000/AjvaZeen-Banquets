<?php
$layout = 'customer'; $page_title = 'Booking Details'; $cu = current_user();
$b = booking_for_user(req_int('id'), $cu['id']);
if (!$b) { http_response_code(404); flash('danger', 'Booking not found.'); redirect('customer/bookings'); }
if (is_post() && post('action') === 'cancel') {
    list($ok, $msg) = booking_set_status($b['id'], 'cancelled', $cu['id'], ROLE_CUSTOMER, 'Cancelled by customer: ' . mb_substr(post('reason'), 0, 150));
    flash($ok ? 'success' : 'danger', $msg); redirect('customer/booking?id=' . $b['id']);
}
$a = booking_amounts($b);
$svc = db_all('SELECT * FROM booking_services WHERE booking_id=? ORDER BY id', 'i', array($b['id']));
$cv = db_all('SELECT * FROM booking_convenience_services WHERE booking_id=? ORDER BY id', 'i', array($b['id']));
$pay = db_all('SELECT * FROM payments WHERE booking_id=? ORDER BY id DESC', 'i', array($b['id']));
$hist = db_all('SELECT * FROM booking_status_history WHERE booking_id=? ORDER BY id', 'i', array($b['id']));
$days = (strtotime($b['event_date']) - strtotime(date('Y-m-d'))) / 86400;
$can_cancel = $b['status'] === 'pending' || ($b['status'] === 'confirmed' && $days >= (int)setting('cancellation_days', 7));
include APP_PATH . '/includes/header.php'; ?>
<div class="d-flex flex-wrap gap-2 justify-content-between mb-3 no-print"><a href="<?= e(url('customer/bookings')) ?>" class="btn btn-light btn-sm">&larr; My Bookings</a>
 <div class="d-flex gap-2 flex-wrap"><a class="btn btn-outline-royal btn-sm" target="_blank" href="<?= e(url('customer/booking-print?id=' . (int)$b['id'])) ?>"><i class="bi bi-printer"></i> Print / Download Summary</a>
 <a class="btn btn-outline-royal btn-sm" href="<?= e(url('customer/payments?booking=' . (int)$b['id'])) ?>"><i class="bi bi-credit-card"></i> View / Add Payment</a>
 <?php if (in_array($b['status'], array('pending', 'confirmed'))): ?><a class="btn btn-outline-royal btn-sm" href="<?= e(url('customer/simulator?booking=' . (int)$b['id'])) ?>"><i class="bi bi-graph-up-arrow"></i> Simulate Changes</a><?php endif; ?>
 <?php if ($b['status'] === 'completed'): ?><a class="btn btn-gold btn-sm" href="<?= e(url('customer/feedback?booking=' . (int)$b['id'])) ?>">Leave Feedback</a><?php endif; ?></div></div>
<div class="row g-4"><div class="col-lg-8">
 <div class="card mb-4"><div class="card-body"><div class="d-flex justify-content-between"><h4 class="font-serif mb-0"><?= e($b['booking_ref']) ?></h4><?= status_badge($b['status']) ?></div><hr>
  <div class="row g-3 small"><div class="col-md-6"><strong>Banquet</strong><br><?= e($b['banquet_name']) ?><br><?= e($b['banquet_address']) ?>, <?= e($b['city']) ?></div>
  <div class="col-md-6"><strong>Event</strong><br><?= e($b['category_name']) ?> — <?= e($b['event_date']) ?>, <?= e(substr($b['start_time'], 0, 5)) ?>–<?= e(substr($b['end_time'], 0, 5)) ?><br><?= (int)$b['guests'] ?> guests</div>
  <div class="col-md-6"><strong>Customer</strong><br><?= e($b['contact_name']) ?><br><?= e($b['contact_phone']) ?> · <?= e($b['contact_email']) ?></div>
  <div class="col-md-6"><strong>Special requirements</strong><br><?= e($b['special_requirements'] ?: '—') ?></div></div>
  <?php if ($b['status_note']) echo '<div class="alert alert-secondary mt-3 py-2 small mb-0">Note: ' . e($b['status_note']) . '</div>'; ?></div></div>
 <div class="card mb-4"><div class="card-body"><h5>Price Breakdown</h5><table class="table table-sm price-table"><tbody>
  <tr><td>Banquet charge</td><td class="text-end"><?= money($b['banquet_charge']) ?></td></tr>
  <?php foreach ($svc as $s) echo '<tr><td>' . e($s['service_name']) . ' <small class="text-muted">' . ($s['price_type'] === 'fixed' ? '' : '(' . (int)$s['quantity'] . ' × ' . money($s['unit_price']) . ')') . '</small></td><td class="text-end">' . money($s['line_total']) . '</td></tr>';
  if ($b['discount_total'] > 0) echo '<tr class="text-success"><td>Package discount</td><td class="text-end">− ' . money($b['discount_total']) . '</td></tr>';
  foreach ($cv as $c) echo '<tr><td>' . e($c['service_name']) . ' <small class="text-muted">(convenience · ' . e($c['status']) . ')</small></td><td class="text-end">' . ($c['status'] === 'rejected' ? '<s>' . ($c['line_total'] === null ? '' : money($c['line_total'])) . '</s>' : ($c['line_total'] === null ? '<em>Quotation pending</em>' : money($c['line_total']))) . '</td></tr>'; ?>
  </tbody><tfoot><tr class="fw-bold"><td>Estimated total</td><td class="text-end"><?= money($b['total_amount']) ?></td></tr><?php if ($a['confirmed'] !== null) echo '<tr class="fw-bold text-success"><td>Confirmed amount</td><td class="text-end">' . money($a['confirmed']) . '</td></tr>'; ?></tfoot></table></div></div>
 <div class="card mb-4"><div class="card-body"><h5>Payment History</h5><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Date</th><th>Amount</th><th>Method</th><th>Reference</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($pay as $p) echo '<tr><td>' . e($p['paid_on']) . '</td><td>' . money($p['amount']) . '</td><td>' . e(ucwords(str_replace('_', ' ', $p['method']))) . '</td><td>' . e($p['transaction_ref']) . '</td><td>' . status_badge($p['status']) . '</td></tr>'; if (!$pay) echo '<tr><td colspan="5" class="text-muted">No payments recorded.</td></tr>'; ?></tbody></table></div></div></div>
</div><div class="col-lg-4">
 <div class="card mb-4"><div class="card-body"><h5>Payment Summary</h5><ul class="list-unstyled mb-0">
  <li class="d-flex justify-content-between"><span><?= $a['confirmed'] === null ? 'Estimated total' : 'Confirmed total' ?></span><strong><?= money($a['effective']) ?></strong></li>
  <li class="d-flex justify-content-between"><span>Required advance (<?= e(rtrim(rtrim($b['advance_percent'], '0'), '.')) ?>%)</span><strong><?= money($a['advance']) ?></strong></li>
  <li class="d-flex justify-content-between"><span>Verified payments</span><strong class="text-success"><?= money($a['paid']) ?></strong></li>
  <li class="d-flex justify-content-between"><span>Awaiting verification</span><span><?= money($a['pending']) ?></span></li>
  <li class="d-flex justify-content-between border-top pt-2 mt-2"><span>Remaining balance</span><strong><?= money($a['remaining']) ?></strong></li></ul><div class="mt-2"><?= e($a['pay_status']) ?></div></div></div>
 <div class="card mb-4"><div class="card-body"><h5>Status History</h5><ul class="small list-unstyled mb-0"><?php foreach ($hist as $h) echo '<li class="mb-1">' . status_badge($h['new_status']) . ' ' . e(substr($h['created_at'], 0, 16)) . '<br><span class="text-muted">' . e($h['note']) . '</span></li>'; ?></ul></div></div>
 <div class="card"><div class="card-body"><h5>Cancellation Policy</h5><p class="small"><?= nl2br(e(setting('cancellation_policy'))) ?></p>
  <?php if ($can_cancel): ?><form method="post" data-confirm="This will cancel the booking <?= e($b['booking_ref']) ?>."><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input name="reason" class="form-control form-control-sm mb-2" placeholder="Reason (optional)" maxlength="150"><button class="btn btn-outline-danger btn-sm w-100">Cancel Booking</button></form>
  <?php elseif (in_array($b['status'], array('pending', 'confirmed'))): echo '<div class="small text-muted">Online cancellation is no longer available for this booking. Please message the admin team.</div>'; endif; ?></div></div>
</div></div>
<?php include APP_PATH . '/includes/footer.php'; ?>
