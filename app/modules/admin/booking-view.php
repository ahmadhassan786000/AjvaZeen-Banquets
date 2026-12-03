<?php
require APP_PATH . '/middleware/admin-auth.php';
$admin = current_user();
$id = (int)($route_params[0] ?? 0);
$b = load_booking($id);
if (!$b) not_found();
$transitions = ['pending' => ['confirmed', 'rejected', 'cancelled'], 'confirmed' => ['completed', 'cancelled'], 'rejected' => [], 'cancelled' => [], 'completed' => []];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $new = post('new_status'); $note = mb_substr(post('note'), 0, 250);
    if (!in_array($new, $transitions[$b['status']] ?? [], true)) { flash('danger', 'That status change is not allowed from "' . $b['status'] . '".'); redirect('admin/booking/' . $id); }
    global $conn;
    $newAdvance = (float)$b['advance_required'];
    try {
        mysqli_begin_transaction($conn);
        db_row("SELECT id FROM banquets WHERE id = ? FOR UPDATE", [$b['banquet_id']]);   // serialise with other bookings of this banquet
        $fresh = db_row("SELECT status FROM bookings WHERE id = ? FOR UPDATE", [$id]);
        if ($fresh['status'] !== $b['status']) throw new RuntimeException('The booking was changed by someone else. Reload and try again.');
        if ($new === 'confirmed') {
            $start = substr($b['start_time'], 0, 5); $end = substr($b['end_time'], 0, 5);
            $c = booking_conflict($b['banquet_id'], $b['event_date'], $start, $end, $id);
            if ($c) throw new RuntimeException('Cannot confirm: ' . $c);
            $pendingConv = booking_pending_convenience($id);
            if ($pendingConv > 0) throw new RuntimeException('Cannot confirm: ' . $pendingConv . ' convenience service request' . ($pendingConv === 1 ? ' is' : 's are') . ' still pending. Approve or reject ' . ($pendingConv === 1 ? 'it' : 'them') . ' first (Convenience Services > Customer requests).');
            $amount = post('confirmed_amount') === '' ? (float)$b['total_amount'] : (float)post('confirmed_amount');
            if ($amount < 0 || !is_numeric(post('confirmed_amount', '0'))) throw new RuntimeException('Enter a valid confirmed amount.');
            $newAdvance = booking_advance_for($amount);   // the advance follows the amount that was confirmed
            db_exec("UPDATE bookings SET status = 'confirmed', confirmed_amount = ?, advance_required = ? WHERE id = ?", [$amount, $newAdvance, $id]);
        } elseif ($new === 'completed') {
            if ($b['event_date'] > date('Y-m-d')) throw new RuntimeException('An event can only be marked completed on or after its date.');
            db_exec("UPDATE bookings SET status = 'completed' WHERE id = ?", [$id]);
        } else {
            db_exec("UPDATE bookings SET status = ?, cancellation_reason = ? WHERE id = ?", [$new, $note ?: null, $id]);
            if (booking_is_closed($new)) booking_cancel_cleanup($id);   // its convenience requests are cancelled too
        }
        mysqli_commit($conn);
        $refund = booking_is_closed($new) ? refund_open_for_booking($id) : null;   // customer is asked for bank details when money was paid
        $msg = ['confirmed' => 'Your booking ' . $b['reference'] . ' is confirmed. You can now pay the advance (' . money($newAdvance) . ') in Payments to secure it.', 'rejected' => 'Your booking ' . $b['reference'] . ' could not be accepted.' . ($note ? ' Reason: ' . $note : ''),
                'cancelled' => 'Your booking ' . $b['reference'] . ' was cancelled.' . ($note ? ' Reason: ' . $note : ''), 'completed' => 'Your event ' . $b['reference'] . ' is completed. Please share your feedback!'][$new];
        notify($b['user_id'], 'Booking ' . $new, $msg, $new === 'completed' ? 'customer/feedback' : ($new === 'confirmed' ? 'customer/payments?booking=' . $id : 'customer/booking/' . $id), in_array($new, ['confirmed', 'completed'], true) ? 'success' : 'warning');
        flash('success', 'Booking marked ' . $new . '.' . ($refund ? ' ' . money(booking_amount_paid($id)) . ' was paid, so a refund request was opened and the customer was asked for bank details.' : ''));
    } catch (Throwable $ex) {
        mysqli_rollback($conn);
        flash('danger', $ex instanceof RuntimeException ? $ex->getMessage() : 'Could not update the booking.');
        if (!($ex instanceof RuntimeException)) error_log('Admin booking: ' . $ex->getMessage());
    }
    redirect('admin/booking/' . $id);
}
$bookingItems = load_booking_items($id);   // not $items: admin-sidebar.php uses that name for its menu
$payments = db_all("SELECT * FROM payments WHERE booking_id = ? ORDER BY created_at DESC", [$id]);
$paid = booking_amount_paid($id);
$pendingConvCount = booking_pending_convenience($id);
$page_title = 'Booking ' . $b['reference']; $layout = 'admin';
include APP_PATH . '/includes/header.php';
page_head('Booking ' . $b['reference'], $b['banquet_name'] . ' - ' . fmt_date($b['event_date']), '<a class="btn btn-outline-royal" href="' . url('admin/bookings') . '">Back</a>');
?>
<div class="row g-4"><div class="col-lg-8">
  <div class="card mb-4"><div class="card-header d-flex justify-content-between">Details <?= status_badge($b['status']) ?></div><div class="card-body"><div class="row g-3 small">
    <div class="col-md-6"><strong>Customer</strong><br><?= e($b['customer_name']) ?><br><?= e($b['customer_phone']) ?><br><?= e($b['customer_email']) ?><br><a href="<?= url('admin/customer/' . $b['user_id']) ?>">Customer profile</a> &middot; <a href="<?= url('admin/messages?to=' . $b['user_id'] . '&booking=' . $b['id']) ?>">Send message</a></div>
    <div class="col-md-6"><strong>Event</strong><br><?= e($b['category_name'] ?: '-') ?> &middot; <?= (int)$b['guests'] ?> guests<br><?= fmt_date($b['event_date']) ?><br><?= fmt_time($b['start_time']) ?> - <?= fmt_time($b['end_time']) ?></div>
    <div class="col-12"><strong>Special requirements</strong><br><?= $b['special_requirements'] ? nl2br(e($b['special_requirements'])) : '<span class="text-muted">None</span>' ?></div></div></div></div>
  <div class="card mb-4"><div class="card-header">Services</div><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Item</th><th>Qty</th><th>Unit</th><th class="text-end">Total</th></tr></thead><tbody>
    <tr><td>Banquet charges</td><td>1</td><td><?= money($b['banquet_total']) ?></td><td class="text-end"><?= money($b['banquet_total']) ?></td></tr>
    <?php if ($b['package_name']): ?><tr><td>Package: <?= e($b['package_name']) ?></td><td>1</td><td><?= money($b['package_charge']) ?></td><td class="text-end"><?= money($b['package_charge']) ?></td></tr><?php endif; ?>
    <?php foreach ($bookingItems["services"] as $s): ?><tr><td><?= e($s['service_name']) ?> <?= $s['source'] === 'package' ? '<span class="badge bg-light text-dark">package</span>' : '' ?></td><td><?= (int)$s['quantity'] ?></td><td><?= money($s['unit_price']) ?></td><td class="text-end"><?= money($s['line_total']) ?></td></tr><?php endforeach; ?>
    <?php if ($b['discount_amount'] > 0): ?><tr class="text-success"><td>Bulk discount</td><td></td><td></td><td class="text-end">- <?= money($b['discount_amount']) ?></td></tr><?php endif; ?>
    <?php foreach ($bookingItems["convenience"] as $c): ?><tr><td><?= e($c['service_name']) ?> <?= status_badge($c['status']) ?></td><td><?= (int)$c['quantity'] ?></td><td><?= $c['is_quotation'] && $c['line_total'] == 0 ? 'Quote pending' : money($c['unit_price']) ?></td><td class="text-end"><?= money($c['line_total']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div><div class="card-footer text-end"><a href="<?= url('admin/convenience') ?>" class="small">Manage convenience requests</a></div></div>
  <div class="card"><div class="card-header">Payments</div><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Date</th><th>Method</th><th>Ref</th><th>Amount</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($payments as $p): ?><tr><td><?= fmt_datetime($p['created_at']) ?></td><td><?= e(ucwords(str_replace('_', ' ', $p['method']))) ?></td><td><?= e($p['transaction_ref'] ?: '-') ?></td><td><?= money($p['amount']) ?></td><td><?= status_badge($p['status']) ?></td></tr><?php endforeach; ?>
    <?php if (!$payments): ?><tr><td colspan="5" class="text-muted">No payments.</td></tr><?php endif; ?></tbody></table></div><div class="card-footer d-flex flex-wrap justify-content-between gap-2"><span class="small"><?php $rf = refund_for_booking($id); if ($rf) echo 'Refund: ' . refund_badge($rf['status']); ?></span><a href="<?= url('admin/payments?booking=' . $id) ?>" class="small"><?= ($rf ?? null) ? 'Manage payments &amp; refund' : 'Manage payments' ?></a></div></div>
</div>
<div class="col-lg-4">
  <div class="card mb-4"><div class="card-header">Amounts</div><div class="card-body">
    <div class="cost-row"><span>Estimated total</span><span><?= money($b['total_amount']) ?></span></div>
    <div class="cost-row"><span>Confirmed amount</span><span><?= $b['confirmed_amount'] === null ? '<em class="text-muted">not confirmed</em>' : money($b['confirmed_amount']) ?></span></div>
    <div class="cost-row muted"><span>Advance required</span><span><?= money($b['advance_required']) ?></span></div>
    <div class="cost-row"><span>Verified payments</span><span><?= money($paid) ?></span></div>
    <div class="cost-row total"><span>Balance</span><span><?= money(booking_balance($b)) ?></span></div></div></div>
  <?php if ($transitions[$b['status']]): ?><div class="card mb-4"><div class="card-header">Actions</div><div class="card-body">
    <?php if ($b['status'] === 'pending'): ?>
      <form method="post" class="mb-3" data-confirm="Confirm this booking? The date will be blocked for other customers."><?= csrf_field() ?><input type="hidden" name="new_status" value="confirmed">
        <?php if ($pendingConvCount): ?><div class="alert alert-warning py-2 small"><i class="bi bi-exclamation-triangle"></i> <?= $pendingConvCount ?> convenience request<?= $pendingConvCount === 1 ? ' is' : 's are' ?> still pending. Approve or reject <?= $pendingConvCount === 1 ? 'it' : 'them' ?> before confirming. <a href="<?= url('admin/convenience?tab=requests&booking=' . $id) ?>">Review requests</a></div><?php endif; ?>
        <label class="form-label small" for="ca">Confirmed amount (Rs.)</label><input type="number" min="0" step="1" class="form-control mb-2" id="ca" name="confirmed_amount" value="<?= (int)$b['total_amount'] ?>"><input class="form-control mb-2" name="note" placeholder="Note (optional)" maxlength="250"><button class="btn btn-success w-100" <?= $pendingConvCount ? 'disabled title="Decide the pending convenience requests first"' : '' ?>><i class="bi bi-check-circle"></i> Approve &amp; confirm</button></form>
    <?php endif; ?>
    <?php if ($b['status'] === 'confirmed'): ?><form method="post" class="mb-3" data-confirm="Mark this event as completed?"><?= csrf_field() ?><input type="hidden" name="new_status" value="completed"><button class="btn btn-primary w-100"><i class="bi bi-flag"></i> Mark event completed</button></form><?php endif; ?>
    <?php foreach (['rejected' => ['Reject', 'btn-outline-danger', 'pending'], 'cancelled' => ['Cancel booking', 'btn-outline-secondary', null]] as $st => $cfg): if (!in_array($st, $transitions[$b['status']], true)) continue; ?>
      <form method="post" class="mb-2" data-confirm="<?= $cfg[0] ?> this booking?"><?= csrf_field() ?><input type="hidden" name="new_status" value="<?= $st ?>"><input class="form-control form-control-sm mb-1" name="note" placeholder="Reason (shown to customer)" maxlength="250"><button class="btn btn-sm <?= $cfg[1] ?> w-100"><?= $cfg[0] ?></button></form>
    <?php endforeach; ?></div></div><?php endif; ?>
</div></div>
<?php include APP_PATH . '/includes/footer.php';
