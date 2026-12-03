<?php
require APP_PATH . '/middleware/admin-auth.php';
$admin = current_user();
$bid = (int)get('booking');                       // ?booking=ID opens one order with all of its payments
$backTo = function ($booking_id) { redirect($booking_id ? 'admin/payments?booking=' . (int)$booking_id : 'admin/payments'); };

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action'); $goto = (int)post('booking_id');
    if (in_array($action, ['verify', 'reject'], true)) {
        $p = db_row("SELECT p.*, b.reference, b.user_id AS buser, b.total_amount, b.confirmed_amount, b.status AS bstatus FROM payments p JOIN bookings b ON b.id = p.booking_id WHERE p.id = ?", [(int)post('payment_id')]);
        $note = mb_substr(post('admin_note'), 0, 250);
        if (!$p || $p['status'] !== 'pending') flash('danger', 'Only pending payments can be changed. Verified or rejected records are locked for audit.');
        else {
            $goto = (int)$p['booking_id'];
            $ok = true;
            if ($action === 'verify' && $p['bstatus'] === 'pending') { flash('danger', 'Confirm the booking first. A payment can be verified only after the booking is confirmed.'); $ok = false; }
            if ($ok && $action === 'verify') {
                $payable = booking_payable_total($p);
                if (booking_amount_paid($p['booking_id']) + $p['amount'] > $payable + 0.01) { flash('danger', 'Verifying this payment would exceed the booking amount (' . money($payable) . ').'); $ok = false; }
            }
            if ($ok) {
                $new = $action === 'verify' ? 'verified' : 'rejected';
                global $conn;
                try {
                    mysqli_begin_transaction($conn);
                    db_exec("UPDATE payments SET status = ?, admin_note = ?, verified_by = ?, verified_at = NOW() WHERE id = ? AND status = 'pending'", [$new, $note ?: null, $admin['id'], $p['id']]);
                    mysqli_commit($conn);
                    notify($p['buser'], 'Payment ' . $new, money($p['amount']) . ' for ' . $p['reference'] . ' was ' . $new . '.' . ($note ? ' Note: ' . $note : ''), 'customer/payments?booking=' . $p['booking_id'], $new === 'verified' ? 'success' : 'danger');
                    if ($new === 'verified') refund_open_for_booking($p['booking_id']);   // verified money on a cancelled booking must be refundable
                    flash('success', 'Payment ' . $new . '.');
                } catch (Throwable $e) { mysqli_rollback($conn); error_log($e->getMessage()); flash('danger', 'Could not update payment.'); }
            }
        }
    } elseif ($action === 'record_cash') {
        $bk = db_row("SELECT * FROM bookings WHERE reference = ?", [post('reference')]); $amt = (float)post('amount');
        if (!$bk || $amt <= 0) flash('danger', 'Enter a valid booking reference and amount.');
        elseif (booking_is_closed($bk['status'])) flash('danger', 'This booking is ' . $bk['status'] . '. Cash cannot be recorded for it.');
        elseif ($bk['status'] === 'pending') flash('danger', 'This booking is still pending. Confirm it first, then record the cash.');
        elseif (booking_amount_paid($bk['id']) + $amt > booking_payable_total($bk) + 0.01) flash('danger', 'Amount exceeds the booking balance.');
        else {
            db_insert("INSERT INTO payments (booking_id, user_id, amount, method, notes, status, verified_by, verified_at) VALUES (?,?,?, 'cash', ?, 'verified', ?, NOW())", [$bk['id'], $bk['user_id'], $amt, mb_substr(post('notes', 'Cash received at office'), 0, 250), $admin['id']]);
            notify($bk['user_id'], 'Cash payment recorded', money($amt) . ' received for ' . $bk['reference'] . '.', 'customer/payments?booking=' . $bk['id'], 'success');
            flash('success', 'Cash payment recorded and verified.');
            $goto = (int)$bk['id'];
        }
    } elseif ($action === 'refund_process' || $action === 'refund_reject') {
        $rf = db_row("SELECT r.*, b.reference, b.user_id AS buser FROM refunds r JOIN bookings b ON b.id = r.booking_id WHERE r.id = ?", [(int)post('refund_id')]);
        $note = mb_substr(post('admin_note'), 0, 250);
        if (!$rf || !in_array($rf['status'], ['awaiting_details', 'requested'], true)) { flash('danger', 'This refund is already closed.'); }
        else {
            $goto = (int)$rf['booking_id'];
            $paid = booking_amount_paid($rf['booking_id']);
            if ($action === 'refund_reject') {
                if (mb_strlen($note) < 3) flash('danger', 'Write the reason for declining the refund (shown to the customer).');
                else {
                    db_exec("UPDATE refunds SET status = 'rejected', admin_note = ?, processed_by = ?, processed_at = NOW() WHERE id = ? AND status IN ('awaiting_details','requested')", [$note, $admin['id'], $rf['id']]);
                    notify($rf['buser'], 'Refund declined', 'Refund for ' . $rf['reference'] . ' was declined. Reason: ' . $note, 'customer/payments?booking=' . $rf['booking_id'], 'danger');
                    flash('success', 'Refund declined and the customer was notified.');
                }
            } else {
                $amt = is_numeric(post('amount')) ? round((float)post('amount'), 2) : 0; $ref = mb_substr(post('refund_reference'), 0, 80);
                $errs = [];
                if ($amt <= 0 || $amt > $paid + 0.01) $errs[] = 'Refund amount must be between Rs. 1 and the verified amount (' . money($paid) . ').';
                if ($ref === '') $errs[] = 'Enter the transfer reference (write CASH if you paid in person).';
                $proof = null;
                if (!$errs && !empty($_FILES['proof']) && $_FILES['proof']['error'] !== UPLOAD_ERR_NO_FILE) {
                    [$okUp, $res] = save_upload($_FILES['proof'], 'payments', ALLOWED_RECEIPT_MIMES, MAX_RECEIPT_BYTES);
                    if ($okUp) $proof = $res; else $errs[] = $res;
                }
                if ($errs) { foreach ($errs as $er) flash('danger', $er); }
                else {
                    db_exec("UPDATE refunds SET status = 'refunded', amount = ?, refund_reference = ?, proof_path = ?, admin_note = ?, processed_by = ?, processed_at = NOW() WHERE id = ? AND status IN ('awaiting_details','requested')", [$amt, $ref, $proof, $note ?: null, $admin['id'], $rf['id']]);
                    notify($rf['buser'], 'Refund sent', money($amt) . ' for ' . $rf['reference'] . ' was returned to you (ref: ' . $ref . ').', 'customer/payments?booking=' . $rf['booking_id'], 'success');
                    flash('success', 'Refund of ' . money($amt) . ' marked as sent and the customer was notified.');
                }
            }
        }
    }
    $backTo($goto);
}

$pay_state = function ($o) {
    if (booking_is_closed($o['status'])) return $o['refund_status'] ? refund_badge($o['refund_status']) : status_badge($o['status']);
    $paid = (float)$o['paid'];
    if ($paid <= 0) return '<span class="badge bg-secondary">Unpaid</span>';
    if ($paid >= (float)$o['payable'] - 0.01) return '<span class="badge bg-success">Paid in full</span>';
    if ($paid >= (float)$o['advance_required']) return '<span class="badge bg-primary">Advance paid</span>';
    return '<span class="badge bg-warning text-dark">Partly paid</span>';
};

$page_title = 'Payment Management'; $layout = 'admin';
/* ================= ONE ORDER: every payment of that booking ================= */
if ($bid) {
    $ord = load_booking($bid);
    if (!$ord) { flash('danger', 'Order not found.'); redirect('admin/payments'); }
    $pays = db_all("SELECT * FROM payments WHERE booking_id = ? ORDER BY created_at DESC", [$bid]);
    $paid = booking_amount_paid($bid); $pend = booking_amount_pending($bid); $payable = booking_payable_total($ord);
    $closed = booking_is_closed($ord['status']);
    $refund = refund_for_booking($bid);
    include APP_PATH . '/includes/header.php';
    page_head('Payments for ' . $ord['reference'], $ord['customer_name'] . ' - ' . $ord['banquet_name'] . ' - ' . fmt_date($ord['event_date']), '<a class="btn btn-outline-royal" href="' . url('admin/payments') . '"><i class="bi bi-arrow-left"></i> All orders</a>');
    ?>
<div class="row g-4">
  <div class="col-lg-8">
    <div class="card mb-4"><div class="card-header d-flex justify-content-between align-items-center">All payments of this order <span class="small text-muted"><?= count($pays) ?> record<?= count($pays) === 1 ? '' : 's' ?></span></div>
      <div class="table-responsive"><table class="table mb-0 align-middle"><thead><tr><th>ID</th><th>Amount</th><th>Method</th><th>Txn ref</th><th>Receipt</th><th>Status</th><th>Date</th><th style="min-width:230px">Action</th></tr></thead><tbody>
      <?php foreach ($pays as $p): ?><tr><td>#<?= $p['id'] ?></td><td><strong><?= money($p['amount']) ?></strong></td><td><?= e(ucwords(str_replace('_', ' ', $p['method']))) ?></td><td><?= e($p['transaction_ref'] ?: '-') ?></td>
        <td><?= $p['receipt_path'] ? '<a class="btn btn-sm btn-light" target="_blank" href="' . url('file/receipt/' . $p['id']) . '">View</a>' : '-' ?></td>
        <td><?= status_badge($p['status']) ?><?= $p['admin_note'] ? '<br><small class="text-muted">' . e($p['admin_note']) . '</small>' : '' ?></td><td class="small"><?= fmt_datetime($p['created_at']) ?></td>
        <td><?php if ($p['status'] === 'pending' && $ord['status'] === 'pending'): ?><span class="small text-muted">Confirm the booking first</span> <a class="small" href="<?= url('admin/booking/' . $bid) ?>">Open booking</a><?php elseif ($p['status'] === 'pending'): ?><form method="post" class="d-flex gap-1"><?= csrf_field() ?><input type="hidden" name="payment_id" value="<?= $p['id'] ?>"><input type="hidden" name="booking_id" value="<?= $bid ?>"><input class="form-control form-control-sm" name="admin_note" placeholder="Note" aria-label="Note"><button class="btn btn-sm btn-success" name="action" value="verify" title="Verify" data-confirm="Verify this payment?"><i class="bi bi-check-lg"></i></button><button class="btn btn-sm btn-danger" name="action" value="reject" title="Reject" data-confirm="Reject this payment?"><i class="bi bi-x-lg"></i></button></form><?php else: ?><span class="text-muted small">Locked</span><?php endif; ?></td></tr><?php endforeach; ?>
      <?php if (!$pays): ?><tr><td colspan="8" class="text-muted p-4">No payments for this order.</td></tr><?php endif; ?></tbody></table></div></div>
    <?php if ($ord['status'] === 'pending'): ?><div class="alert alert-info small"><i class="bi bi-hourglass-split"></i> This booking is still <strong>pending</strong>. Payments can be verified or recorded only after you confirm it. <a href="<?= url('admin/booking/' . $bid) ?>">Open booking</a></div>
    <?php elseif (!$closed): ?><div class="card"><div class="card-header">Record cash received at office</div><div class="card-body"><form method="post" class="row g-2"><?= csrf_field() ?><input type="hidden" name="action" value="record_cash"><input type="hidden" name="reference" value="<?= e($ord['reference']) ?>">
      <div class="col-sm-4"><input type="number" min="1" class="form-control" name="amount" placeholder="Amount" required></div><div class="col-sm-5"><input class="form-control" name="notes" placeholder="Note (optional)"></div><div class="col-sm-3"><button class="btn btn-royal w-100">Record &amp; verify</button></div></form></div></div><?php endif; ?>
  </div>
  <div class="col-lg-4">
    <div class="card mb-4"><div class="card-header d-flex justify-content-between align-items-center">Order summary <?= status_badge($ord['status']) ?></div><div class="card-body">
      <div class="cost-row"><span><?= $ord['confirmed_amount'] === null ? 'Estimated total' : 'Confirmed total' ?></span><span><?= money($payable) ?></span></div>
      <div class="cost-row muted"><span>Advance required</span><span><?= money($ord['advance_required']) ?></span></div>
      <div class="cost-row"><span>Verified payments</span><span class="text-success"><?= money($paid) ?></span></div>
      <div class="cost-row"><span>Awaiting verification</span><span><?= money($pend) ?></span></div>
      <div class="cost-row total"><span><?= $closed ? 'Balance (closed order)' : 'Balance due' ?></span><span><?= money($closed ? 0 : max(0, $payable - $paid)) ?></span></div>
      <div class="small mt-3"><a href="<?= url('admin/booking/' . $bid) ?>">Open booking</a> &middot; <a href="<?= url('admin/customer/' . $ord['user_id']) ?>">Customer profile</a><?php if ($closed && $ord['cancellation_reason']): ?><br><span class="text-muted">Reason: <?= e($ord['cancellation_reason']) ?></span><?php endif; ?></div></div></div>

    <?php if ($closed || $refund): ?><div class="card"><div class="card-header d-flex justify-content-between align-items-center">Refund <?= $refund ? refund_badge($refund['status']) : '' ?></div><div class="card-body">
      <?php if (!$refund): ?><p class="text-muted small mb-0">No verified payment was made on this order, so there is nothing to refund.</p>
      <?php else: ?>
        <p class="small mb-2">Verified amount: <strong><?= money($paid) ?></strong></p>
        <div class="border rounded p-2 small mb-3 bg-light">
          <strong>Customer's bank details</strong><br>
          <?php if ($refund['account_number']): ?>Account holder: <strong><?= e($refund['account_title']) ?></strong><br>Bank: <strong><?= e($refund['bank_name']) ?></strong><br>Account / IBAN: <strong class="user-select-all"><?= e($refund['account_number']) ?></strong><?= $refund['contact_phone'] ? '<br>Phone: ' . e($refund['contact_phone']) : '' ?><?= $refund['customer_note'] ? '<br>Note: ' . e($refund['customer_note']) : '' ?>
          <?php else: ?><span class="text-muted">The customer has not sent bank details yet. They were notified.</span><?php endif; ?></div>
        <?php if (in_array($refund['status'], ['awaiting_details', 'requested'], true)): ?>
          <form method="post" enctype="multipart/form-data" class="mb-3"><?= csrf_field() ?><input type="hidden" name="refund_id" value="<?= $refund['id'] ?>"><input type="hidden" name="booking_id" value="<?= $bid ?>">
            <label class="form-label small mb-1" for="ramt">Refund amount (Rs.)</label><input type="number" min="1" max="<?= (int)$paid ?>" step="1" class="form-control form-control-sm mb-2" id="ramt" name="amount" value="<?= (int)$paid ?>" required>
            <label class="form-label small mb-1" for="rref">Transfer reference</label><input class="form-control form-control-sm mb-2" id="rref" name="refund_reference" maxlength="80" placeholder="Bank transaction ID (or CASH)" required>
            <label class="form-label small mb-1" for="rproof">Transfer proof (optional)</label><input type="file" class="form-control form-control-sm mb-2" id="rproof" name="proof" accept=".jpg,.jpeg,.png,.webp,.pdf">
            <label class="form-label small mb-1" for="rnote">Note to customer (optional)</label><input class="form-control form-control-sm mb-2" id="rnote" name="admin_note" maxlength="250" placeholder="e.g. cancellation charges deducted">
            <button class="btn btn-success w-100" name="action" value="refund_process" data-confirm="Mark this refund as sent to the customer?"><i class="bi bi-send-check"></i> Mark refund as sent</button></form>
          <form method="post" class="border-top pt-3"><?= csrf_field() ?><input type="hidden" name="refund_id" value="<?= $refund['id'] ?>"><input type="hidden" name="booking_id" value="<?= $bid ?>">
            <input class="form-control form-control-sm mb-2" name="admin_note" maxlength="250" placeholder="Reason for declining the refund" aria-label="Reason">
            <button class="btn btn-sm btn-outline-danger w-100" name="action" value="refund_reject" data-confirm="Decline this refund? The customer will see your reason.">Decline refund</button></form>
        <?php else: ?>
          <div class="small"><?php if ($refund['status'] === 'refunded'): ?>Sent <strong><?= money($refund['amount']) ?></strong> on <?= fmt_datetime($refund['processed_at']) ?><br>Reference: <?= e($refund['refund_reference']) ?><?php if ($refund['proof_path']): ?><br><a target="_blank" href="<?= url('file/refund/' . $refund['id']) ?>">View proof</a><?php endif; ?><?php else: ?>Declined on <?= fmt_datetime($refund['processed_at']) ?><?php endif; ?><?= $refund['admin_note'] ? '<br>Note: ' . e($refund['admin_note']) : '' ?></div>
        <?php endif; ?>
      <?php endif; ?></div></div><?php endif; ?>
  </div>
</div>
<?php include APP_PATH . '/includes/footer.php'; return; }

/* ================= ALL ORDERS: one row per booking ================= */
$tab = in_array(get('tab'), ['pending', 'refunds'], true) ? get('tab') : 'all';
$q = get('q');
$where = ['1=1']; $params = [];
if ($q !== '') { $where[] = '(b.reference LIKE ? OR b.customer_name LIKE ? OR EXISTS (SELECT 1 FROM payments x WHERE x.booking_id = b.id AND x.transaction_ref LIKE ?))'; array_push($params, "%$q%", "%$q%", "%$q%"); }
if ($tab === 'pending') $where[] = 'p.pend_n > 0';
if ($tab === 'refunds') $where[] = "r.status IN ('awaiting_details','requested')";
$orders = db_all("SELECT b.id, b.reference, b.customer_name, b.event_date, b.status, b.advance_required, COALESCE(b.confirmed_amount, b.total_amount) AS payable, bq.name AS banquet_name,
        p.paid, p.pend_amt, p.pend_n, p.n_all, p.last_at, r.status AS refund_status
    FROM bookings b JOIN banquets bq ON bq.id = b.banquet_id
    JOIN (SELECT booking_id, SUM(CASE WHEN status = 'verified' THEN amount ELSE 0 END) AS paid, SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) AS pend_amt,
                 SUM(status = 'pending') AS pend_n, COUNT(*) AS n_all, MAX(created_at) AS last_at FROM payments GROUP BY booking_id) p ON p.booking_id = b.id
    LEFT JOIN refunds r ON r.booking_id = b.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY (p.pend_n > 0) DESC, (r.status IN ('awaiting_details','requested')) DESC, p.last_at DESC LIMIT 300", $params);
$stat = db_row("SELECT (SELECT COUNT(DISTINCT booking_id) FROM payments WHERE status = 'pending') AS pend_orders,
                       (SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'pending') AS pend_amt,
                       (SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'verified') AS verified_amt,
                       (SELECT COUNT(*) FROM refunds WHERE status IN ('awaiting_details','requested')) AS refund_n,
                       (SELECT COALESCE(SUM(amount),0) FROM refunds WHERE status = 'refunded') AS refunded_amt,
                       (SELECT COUNT(DISTINCT booking_id) FROM payments) AS all_orders");
include APP_PATH . '/includes/header.php';
page_head('Payment Management', 'One row per order. Open an order to see and verify all of its payments');
?>
<div class="row g-3 mb-4">
  <?php foreach ([['Verified payments', money($stat['verified_amt'])], ['Awaiting verification', money($stat['pend_amt']) . ' (' . (int)$stat['pend_orders'] . ' orders)'], ['Refunds to process', (int)$stat['refund_n']], ['Refunded so far', money($stat['refunded_amt'])]] as $c): ?>
    <div class="col-6 col-xl-3"><div class="stat-card"><div class="num fs-5"><?= e($c[1]) ?></div><div class="lbl"><?= e($c[0]) ?></div></div></div><?php endforeach; ?>
</div>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <ul class="nav nav-pills mb-0">
    <li class="nav-item"><a class="nav-link <?= $tab === 'all' ? 'active' : '' ?>" href="<?= url('admin/payments') ?>">All orders <span class="badge bg-light text-dark"><?= (int)$stat['all_orders'] ?></span></a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'pending' ? 'active' : '' ?>" href="<?= url('admin/payments?tab=pending') ?>">Needs verification <span class="badge bg-light text-dark"><?= (int)$stat['pend_orders'] ?></span></a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'refunds' ? 'active' : '' ?>" href="<?= url('admin/payments?tab=refunds') ?>">Refunds <span class="badge bg-light text-dark"><?= (int)$stat['refund_n'] ?></span></a></li>
  </ul>
  <form class="d-flex gap-2" method="get"><input type="hidden" name="tab" value="<?= e($tab) ?>"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Booking ref, transaction ref or customer" style="min-width:270px"><button class="btn btn-royal">Search</button></form>
</div>
<div class="card mb-4"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Order</th><th>Customer</th><th>Event date</th><th>Order status</th><th>Total</th><th>Verified paid</th><th>Awaiting</th><th>Payment / refund</th><th>Last payment</th><th></th></tr></thead><tbody>
  <?php foreach ($orders as $o): $link = url('admin/payments?booking=' . $o['id']); ?>
  <tr><td><a href="<?= $link ?>"><strong><?= e($o['reference']) ?></strong></a><br><small class="text-muted"><?= e($o['banquet_name']) ?> &middot; <?= (int)$o['n_all'] ?> payment<?= (int)$o['n_all'] === 1 ? '' : 's' ?></small></td>
    <td><?= e($o['customer_name']) ?></td><td class="text-nowrap small"><?= e(date('d M Y', strtotime($o['event_date']))) ?></td><td><?= status_badge($o['status']) ?></td>
    <td><?= money($o['payable']) ?></td><td class="text-success fw-semibold"><?= money($o['paid']) ?></td>
    <td><?= (int)$o['pend_n'] > 0 ? '<span class="badge bg-warning text-dark">' . (int)$o['pend_n'] . ' &middot; ' . money($o['pend_amt']) . '</span>' : '<span class="text-muted">-</span>' ?></td>
    <td><?= $pay_state($o) ?></td><td class="small text-nowrap"><?= fmt_datetime($o['last_at']) ?></td>
    <td class="text-end"><a class="btn btn-sm btn-royal" href="<?= $link ?>">View payments <i class="bi bi-arrow-right"></i></a></td></tr>
  <?php endforeach; ?>
  <?php if (!$orders): ?><tr><td colspan="10" class="text-muted p-4"><?= $q !== '' || $tab !== 'all' ? 'No orders match this view.' : 'No payments have been submitted yet.' ?></td></tr><?php endif; ?></tbody></table></div></div>
<div class="card"><div class="card-header">Record cash received at office</div><div class="card-body"><form method="post" class="row g-2"><?= csrf_field() ?><input type="hidden" name="action" value="record_cash">
  <div class="col-md-3"><input class="form-control" name="reference" placeholder="Booking reference" required></div><div class="col-md-2"><input type="number" min="1" class="form-control" name="amount" placeholder="Amount" required></div><div class="col-md-5"><input class="form-control" name="notes" placeholder="Note (optional)"></div><div class="col-md-2"><button class="btn btn-royal w-100">Record &amp; verify</button></div></form></div></div>
<?php include APP_PATH . '/includes/footer.php';
