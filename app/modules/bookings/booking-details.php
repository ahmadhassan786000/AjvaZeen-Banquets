<?php
require APP_PATH . '/middleware/auth.php';
$user = current_user();
$id = (int)($route_params[0] ?? 0);
$b = load_booking($id, $user['id']);
if (!$b) not_found();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (post('action') === 'cancel') {
        if (!booking_can_cancel($b)) {
            flash('danger', 'This booking can no longer be cancelled online. Please message our team.');
        } else {
            $reason = mb_substr(post('reason', 'Cancelled by customer'), 0, 250);
            db_exec("UPDATE bookings SET status = 'cancelled', cancellation_reason = ? WHERE id = ? AND user_id = ?", [$reason, $id, $user['id']]);
            booking_cancel_cleanup($id);
            notify_admins('Booking cancelled', $b['reference'] . ' was cancelled by ' . $b['customer_name'], 'admin/booking/' . $id, 'warning');
            notify($user['id'], 'Booking cancelled', 'Your booking ' . $b['reference'] . ' has been cancelled.', 'customer/booking/' . $id, 'info');
            $refund = refund_open_for_booking($id, true);
            flash('success', 'Booking cancelled.' . ($refund ? ' Please open Payments and submit your bank details to receive your refund.' : ''));
        }
        redirect('customer/booking/' . $id);
    }
}
$items = load_booking_items($id);
$payments = db_all("SELECT * FROM payments WHERE booking_id = ? ORDER BY created_at DESC", [$id]);
$paid = booking_amount_paid($id); $balance = booking_is_closed($b['status']) ? 0 : booking_balance($b); $refund = booking_is_closed($b['status']) ? refund_for_booking($id) : null;
$page_title = 'Booking ' . $b['reference']; $layout = 'customer';
include APP_PATH . '/includes/header.php';
page_head('Booking ' . $b['reference'], $b['banquet_name'], '<a class="btn btn-outline-royal me-1" target="_blank" href="' . url('customer/booking/' . $id . '/print') . '"><i class="bi bi-printer"></i> Print / Save PDF</a><a class="btn btn-royal" href="' . url('customer/payments?booking=' . $id) . '"><i class="bi bi-credit-card"></i> Payments</a>');
?>
<?php if ($refund && in_array($refund['status'], ['awaiting_details', 'requested', 'refunded'], true)): ?>
<div class="alert alert-<?= $refund['status'] === 'refunded' ? 'success' : 'warning' ?> d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4" role="status"><span><i class="bi bi-cash-coin"></i> <strong>Refund:</strong> <?= e(REFUND_STATUS_LABELS[$refund['status']]) ?><?= $refund['status'] === 'awaiting_details' ? ' - please send your bank details so we can return ' . e(money($paid)) . '.' : '' ?></span><a class="btn btn-sm btn-royal" href="<?= url('customer/payments?booking=' . $id) ?>"><?= $refund['status'] === 'awaiting_details' ? 'Submit bank details' : 'View refund' ?></a></div>
<?php endif; ?>
<div class="row g-4">
<div class="col-lg-8">
  <div class="card mb-4"><div class="card-header d-flex justify-content-between">Event details <?= status_badge($b['status']) ?></div><div class="card-body"><div class="row g-3 small">
    <div class="col-md-6"><strong>Banquet</strong><br><?= e($b['banquet_name']) ?><br><?= e($b['address'] . ', ' . $b['city']) ?></div>
    <div class="col-md-6"><strong>Event</strong><br><?= e($b['category_name'] ?: '-') ?> &middot; <?= (int)$b['guests'] ?> guests<br><?= fmt_date($b['event_date']) ?>, <?= fmt_time($b['start_time']) ?> - <?= fmt_time($b['end_time']) ?></div>
    <div class="col-md-6"><strong>Customer</strong><br><?= e($b['customer_name']) ?><br><?= e($b['customer_phone']) ?><br><?= e($b['customer_email']) ?></div>
    <div class="col-md-6"><strong>Special requirements</strong><br><?= $b['special_requirements'] ? nl2br(e($b['special_requirements'])) : '<span class="text-muted">None</span>' ?></div>
    <?php if ($b['cancellation_reason']): ?><div class="col-12"><strong>Reason</strong><br><?= e($b['cancellation_reason']) ?></div><?php endif; ?>
  </div></div></div>

  <div class="card mb-4"><div class="card-header">Selected services</div><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Service</th><th>Qty</th><th>Unit</th><th class="text-end">Total</th></tr></thead><tbody>
    <?php foreach ($items['services'] as $s): ?><tr><td><?= e($s['service_name']) ?> <?= $s['source'] === 'package' ? '<span class="badge bg-light text-dark">in package</span>' : '' ?></td><td><?= (int)$s['quantity'] ?></td><td><?= money($s['unit_price']) ?></td><td class="text-end"><?= money($s['line_total']) ?></td></tr><?php endforeach; ?>
    <?php if (!$items['services']): ?><tr><td colspan="4" class="text-muted">No additional services selected.</td></tr><?php endif; ?></tbody></table></div></div>

  <div class="card mb-4"><div class="card-header">Convenience services</div><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Service</th><th>Qty</th><th>Price</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($items['convenience'] as $c): ?><tr><td><?= e($c['service_name']) ?><?= $c['instructions'] ? '<br><small class="text-muted">' . e($c['instructions']) . '</small>' : '' ?><?= $c['admin_note'] ? '<br><small class="text-primary">Team note: ' . e($c['admin_note']) . '</small>' : '' ?></td><td><?= (int)$c['quantity'] ?></td>
      <td><?= ($c['is_quotation'] && $c['line_total'] == 0) ? '<span class="text-muted">Awaiting quotation</span>' : money($c['line_total']) ?></td><td><?= status_badge($c['status']) ?></td></tr><?php endforeach; ?>
    <?php if (!$items['convenience']): ?><tr><td colspan="4" class="text-muted">None requested. <a href="<?= url('customer/convenience') ?>">Request a service</a></td></tr><?php endif; ?></tbody></table></div></div>

  <div class="card"><div class="card-header">Payment history</div><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Date</th><th>Method</th><th>Reference</th><th>Amount</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($payments as $p): ?><tr><td><?= fmt_datetime($p['created_at']) ?></td><td><?= e(ucwords(str_replace('_', ' ', $p['method']))) ?></td><td><?= e($p['transaction_ref'] ?: '-') ?></td><td><?= money($p['amount']) ?></td><td><?= status_badge($p['status']) ?></td></tr><?php endforeach; ?>
    <?php if (!$payments): ?><tr><td colspan="5" class="text-muted">No payments submitted yet.</td></tr><?php endif; ?></tbody></table></div></div>
</div>
<div class="col-lg-4">
  <div class="card mb-4"><div class="card-header">Price breakdown</div><div class="card-body">
    <div class="cost-row"><span>Banquet charges</span><span><?= money($b['banquet_total']) ?></span></div>
    <?php if ($b['package_name']): ?><div class="cost-row"><span>Package: <?= e($b['package_name']) ?></span><span><?= money($b['package_charge']) ?></span></div><?php endif; ?>
    <div class="cost-row"><span>Additional services</span><span><?= money($b['services_subtotal']) ?></span></div>
    <?php if ($b['discount_amount'] > 0): ?><div class="cost-row text-success"><span>Discount</span><span>- <?= money($b['discount_amount']) ?></span></div><?php endif; ?>
    <div class="cost-row"><span>Convenience services</span><span><?= money($b['convenience_total']) ?></span></div>
    <div class="cost-row total"><span>Estimated total</span><span><?= money($b['total_amount']) ?></span></div>
    <?php if ($b['confirmed_amount'] !== null): ?><div class="cost-row total"><span>Confirmed amount</span><span><?= money($b['confirmed_amount']) ?></span></div><?php endif; ?>
    <div class="cost-row muted"><span>Advance required</span><span><?= money($b['advance_required']) ?></span></div>
    <div class="cost-row"><span>Amount paid (verified)</span><span><?= money($paid) ?></span></div>
    <div class="cost-row total"><span>Remaining balance</span><span><?= money($balance) ?></span></div>
  </div></div>
  <div class="card"><div class="card-header">Cancellation policy</div><div class="card-body small"><?= nl2br(e(setting('cancellation_policy'))) ?>
    <?php if (booking_can_cancel($b)): ?>
      <form method="post" class="mt-3" data-confirm="Cancel this booking? This cannot be undone."><?= csrf_field() ?><input type="hidden" name="action" value="cancel">
        <input class="form-control form-control-sm mb-2" name="reason" maxlength="250" placeholder="Reason (optional)"><button class="btn btn-outline-danger btn-sm w-100" type="submit">Cancel booking</button></form>
    <?php elseif (in_array($b['status'], ['pending', 'confirmed'], true)): ?><div class="alert alert-warning small mt-3 mb-0">Online cancellation is closed for this booking. <a href="<?= url('customer/messages') ?>">Message our team</a>.</div><?php endif; ?>
  </div></div>
</div></div>
<?php include APP_PATH . '/includes/footer.php';
