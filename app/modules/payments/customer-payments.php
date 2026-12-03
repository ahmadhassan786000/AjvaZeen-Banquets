<?php
require APP_PATH . '/middleware/auth.php';
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (post('action') === 'refund_details') {
        $bk = load_booking((int)post('booking_id'), $user['id']);   // ownership check
        $rf = $bk ? refund_for_booking($bk['id']) : null;
        $title = mb_substr(post('account_title'), 0, 120); $bank = mb_substr(post('bank_name'), 0, 120);
        $acc = mb_substr(post('account_number'), 0, 60); $phone = post('contact_phone'); $note = mb_substr(post('customer_note'), 0, 250);
        $errs = clean_errors([v_text($title, 'Account holder name', 3, 120), v_text($bank, 'Bank name', 2, 120)]);
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9 \-]{5,39}$/', $acc)) $errs[] = 'Enter a valid account number or IBAN (6 to 40 letters or digits).';
        if ($phone !== '') { $pe = v_phone($phone); if ($pe) $errs[] = $pe; }
        if (!$bk || !booking_is_closed($bk['status']) || !$rf || !in_array($rf['status'], ['awaiting_details', 'requested'], true)) $errs[] = 'No refund is open for this booking.';
        if ($errs) { foreach ($errs as $er) flash('danger', $er); }
        else {
            $wasRequested = $rf['status'] === 'requested';
            db_exec("UPDATE refunds SET status = 'requested', account_title = ?, bank_name = ?, account_number = ?, contact_phone = ?, customer_note = ? WHERE id = ? AND user_id = ? AND status IN ('awaiting_details','requested')",
                [$title, $bank, $acc, $phone ?: null, $note ?: null, $rf['id'], $user['id']]);
            notify_admins($wasRequested ? 'Refund details updated' : 'Refund details received', $bk['reference'] . ': ' . $user['full_name'] . ' sent bank details for a refund of ' . money(booking_amount_paid($bk['id'])) . '.', 'admin/payments?booking=' . $bk['id'], 'info');
            flash('success', 'Bank details saved. Our team will transfer your refund and confirm it here.');
        }
        redirect('customer/payments?booking=' . (int)post('booking_id'));
    }
    $bk = load_booking((int)post('booking_id'), $user['id']);   // ownership check
    $amount = (float)post('amount'); $method = post('method'); $ref = post('transaction_ref'); $notes = mb_substr(post('notes'), 0, 250);
    $errs = [];
    if (!$bk) $errs[] = 'Choose one of your bookings.';
    elseif ($bk['status'] === 'pending') $errs[] = 'You can pay after our team confirms your booking. We will notify you as soon as it is confirmed.';
    elseif (!in_array($bk['status'], ['confirmed', 'completed'], true)) $errs[] = 'Payments can no longer be added to this booking.';
    if (!in_array($method, ['cash', 'bank_transfer'], true)) $errs[] = 'Choose a payment method.';
    if ($amount <= 0) $errs[] = 'Enter a valid amount.';
    if ($method === 'bank_transfer') {
        if ($ref === '' || mb_strlen($ref) > 80) $errs[] = 'Enter the bank transaction reference.';
        elseif (db_val("SELECT COUNT(*) FROM payments WHERE transaction_ref = ?", [$ref])) $errs[] = 'This transaction reference was already submitted.';
        if (empty($_FILES['receipt']) || $_FILES['receipt']['error'] === UPLOAD_ERR_NO_FILE) $errs[] = 'Upload the transfer receipt.';
    } else { $ref = null; }
    if (!$errs) {
        $outstanding = booking_payable_total($bk) - booking_amount_paid($bk['id']) - booking_amount_pending($bk['id']);
        if ($amount > $outstanding + 0.01) $errs[] = 'Amount exceeds the outstanding balance (' . money(max(0, $outstanding)) . ' including pending payments).';
    }
    $receipt = null;
    if (!$errs && !empty($_FILES['receipt']) && $_FILES['receipt']['error'] !== UPLOAD_ERR_NO_FILE) {
        [$ok, $res] = save_upload($_FILES['receipt'], 'payments', ALLOWED_RECEIPT_MIMES, MAX_RECEIPT_BYTES);
        if ($ok) $receipt = $res; else $errs[] = $res;
    }
    if ($errs) { foreach ($errs as $er) flash('danger', $er); }
    else {
        $pid = db_insert("INSERT INTO payments (booking_id, user_id, amount, method, transaction_ref, receipt_path, notes, status) VALUES (?,?,?,?,?,?,?, 'pending')", [$bk['id'], $user['id'], $amount, $method, $ref, $receipt, $notes]);
        notify_admins('Payment submitted', money($amount) . ' (' . $method . ') for ' . $bk['reference'] . ' awaits verification', 'admin/payments', 'info');
        flash('success', 'Payment submitted. It counts after our team verifies it.');
    }
    redirect('customer/payments?booking=' . (int)post('booking_id'));
}
$bookings = db_all("SELECT b.*, bq.name AS banquet_name, r.status AS refund_status FROM bookings b JOIN banquets bq ON bq.id = b.banquet_id LEFT JOIN refunds r ON r.booking_id = b.id
    WHERE b.user_id = ? AND (b.status IN ('pending','confirmed','completed') OR (b.status IN ('cancelled','rejected') AND EXISTS (SELECT 1 FROM payments p WHERE p.booking_id = b.id)))
    ORDER BY (r.status = 'awaiting_details') DESC, b.event_date", [$user['id']]);
$sel = (int)get('booking') ?: ($bookings[0]['id'] ?? 0);
$cur = null; foreach ($bookings as $b) if ((int)$b['id'] === $sel) $cur = $b;
$payments = $cur ? db_all("SELECT * FROM payments WHERE booking_id = ? ORDER BY created_at DESC", [$cur['id']]) : [];
$closed = $cur && booking_is_closed($cur['status']);
$refund = $closed ? refund_for_booking($cur['id']) : null;
$awaitingOthers = array_filter($bookings, function ($b) use ($cur) { return $b['refund_status'] === 'awaiting_details' && (!$cur || (int)$b['id'] !== (int)$cur['id']); });
$page_title = 'Payments'; $layout = 'customer';
include APP_PATH . '/includes/header.php';
page_head('Payments', 'Cash or bank transfer, verified manually by our team');
if (!$bookings): ?><div class="card"><div class="empty-state"><i class="bi bi-credit-card"></i>You have no bookings to pay for yet.</div></div>
<?php else: $paid = booking_amount_paid($cur['id']); $pend = booking_amount_pending($cur['id']); ?>
<form method="get" class="mb-3"><select class="form-select" name="booking" onchange="this.form.submit()" aria-label="Booking"><?php foreach ($bookings as $b): ?><option value="<?= $b['id'] ?>" <?= (int)$b['id'] === $sel ? 'selected' : '' ?>><?= e($b['reference'] . ' - ' . $b['banquet_name'] . ' (' . $b['status'] . ($b['refund_status'] ? ' - refund: ' . strtolower(REFUND_STATUS_LABELS[$b['refund_status']]) : '') . ')') ?></option><?php endforeach; ?></select></form>
<?php if ($awaitingOthers): ?><div class="alert alert-warning small d-flex flex-wrap align-items-center gap-2"><i class="bi bi-cash-coin"></i> <span>A refund is waiting for your bank details:</span><?php foreach ($awaitingOthers as $o): ?><a class="btn btn-sm btn-royal" href="<?= url('customer/payments?booking=' . $o['id']) ?>"><?= e($o['reference']) ?></a><?php endforeach; ?></div><?php endif; ?>
<?php if ($closed): ?><div class="alert alert-secondary small"><i class="bi bi-x-circle"></i> This booking is <strong><?= e($cur['status']) ?></strong><?= $cur['cancellation_reason'] ? ' &mdash; ' . e($cur['cancellation_reason']) : '' ?>. No further payment is due.</div><?php endif; ?>
<div class="row g-3 mb-4">
  <?php
  $refunded = ($refund && $refund['status'] === 'refunded') ? (float)$refund['amount'] : 0;
  $toRefund = ($refund && in_array($refund['status'], ['awaiting_details', 'requested'], true)) ? $paid : 0;
  $stats = $closed
      ? [['Booking amount' . ($cur['confirmed_amount'] === null ? ' (estimate)' : ''), booking_payable_total($cur)], ['Paid (verified)', $paid], ['Refunded to you', $refunded], ['Refund due', $toRefund]]
      : [['Booking amount' . ($cur['confirmed_amount'] === null ? ' (estimate)' : ''), booking_payable_total($cur)], ['Required advance', $cur['advance_required']], ['Paid (verified)', $paid], ['Remaining balance', booking_balance($cur)]];
  foreach ($stats as $s): ?>
    <div class="col-6 col-lg-3"><div class="stat-card"><div class="num fs-4"><?= money($s[1]) ?></div><div class="lbl"><?= $s[0] ?></div></div></div><?php endforeach; ?>
</div>
<?php if ($pend > 0): ?><div class="alert alert-info small">You have <?= money($pend) ?> awaiting verification.<?= $closed ? ' If it is verified it will be included in your refund.' : '' ?></div><?php endif; ?>
<div class="row g-4">
  <div class="col-lg-5"><div class="card"><div class="card-header"><?= $closed ? 'Refund to your bank account' : 'Submit a payment' ?></div><div class="card-body">
    <?php if ($closed): ?>
      <?php if (!$refund): ?><p class="text-muted mb-0">No verified payment was made on this booking, so there is nothing to refund.</p>
      <?php elseif ($refund['status'] === 'refunded'): ?>
        <div class="alert alert-success small"><strong><?= money($refund['amount']) ?> was sent back to you.</strong><br>Reference: <?= e($refund['refund_reference'] ?: '-') ?><br>Date: <?= fmt_datetime($refund['processed_at']) ?><?= $refund['admin_note'] ? '<br>Note: ' . e($refund['admin_note']) : '' ?></div>
        <?php if ($refund['proof_path']): ?><a class="btn btn-sm btn-light" target="_blank" href="<?= url('file/refund/' . $refund['id']) ?>"><i class="bi bi-receipt"></i> View transfer proof</a><?php endif; ?>
        <div class="small text-muted mt-3">Sent to: <?= e($refund['account_title']) ?> &middot; <?= e($refund['bank_name']) ?> &middot; <?= e($refund['account_number']) ?></div>
      <?php elseif ($refund['status'] === 'rejected'): ?>
        <div class="alert alert-danger small mb-0"><strong>Refund declined.</strong><?= $refund['admin_note'] ? '<br>' . e($refund['admin_note']) : '' ?><br>Please message our team if you have questions.</div>
      <?php else: ?>
        <p class="small mb-3"><?= $refund['status'] === 'awaiting_details'
            ? 'This booking was cancelled, so we will return <strong>' . money($paid) . '</strong>. Please enter the bank account where you want to receive it.'
            : '<span class="badge bg-info text-dark">Details sent</span> Our team will transfer <strong>' . money($paid) . '</strong> and confirm here. You can correct your details below until the transfer is made.' ?></p>
        <form method="post" class="needs-validation" novalidate data-once><?= csrf_field() ?><input type="hidden" name="action" value="refund_details"><input type="hidden" name="booking_id" value="<?= (int)$cur['id'] ?>">
          <div class="mb-3"><label class="form-label" for="account_title">Account holder name</label><input class="form-control" id="account_title" name="account_title" maxlength="120" required value="<?= e($refund['account_title'] ?: $cur['customer_name']) ?>"></div>
          <div class="mb-3"><label class="form-label" for="bank_name">Bank / wallet name</label><input class="form-control" id="bank_name" name="bank_name" maxlength="120" required placeholder="e.g. HBL, Meezan Bank, JazzCash" value="<?= e($refund['bank_name']) ?>"></div>
          <div class="mb-3"><label class="form-label" for="account_number">Account number / IBAN</label><input class="form-control" id="account_number" name="account_number" maxlength="60" required pattern="[A-Za-z0-9][A-Za-z0-9 \-]{5,39}" value="<?= e($refund['account_number']) ?>"></div>
          <div class="mb-3"><label class="form-label" for="contact_phone">Contact phone (optional)</label><input class="form-control" id="contact_phone" name="contact_phone" maxlength="30" value="<?= e($refund['contact_phone'] ?: $cur['customer_phone']) ?>"></div>
          <div class="mb-3"><label class="form-label" for="customer_note">Note (optional)</label><input class="form-control" id="customer_note" name="customer_note" maxlength="250" value="<?= e($refund['customer_note']) ?>"></div>
          <button class="btn btn-royal w-100" type="submit"><?= $refund['status'] === 'awaiting_details' ? 'Send bank details' : 'Update bank details' ?></button></form>
      <?php endif; ?>
    <?php elseif ($cur['status'] === 'pending'): ?>
      <div class="alert alert-info small mb-0"><i class="bi bi-hourglass-split"></i> <strong>Waiting for confirmation.</strong><br>Payment opens as soon as our team confirms this booking. You will get a notification and can then pay the advance of <strong><?= money($cur['advance_required']) ?></strong> here.</div>
    <?php elseif (booking_accepts_payment($cur)): ?>
    <form method="post" enctype="multipart/form-data" class="needs-validation" novalidate data-once><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= $cur['id'] ?>">
      <div class="mb-3"><label class="form-label" for="amount">Amount (Rs.)</label><input type="number" class="form-control" id="amount" name="amount" min="1" step="1" value="<?= (int)max(0, min($cur['advance_required'] - $paid, booking_balance($cur))) ?>" required></div>
      <div class="mb-3"><label class="form-label" for="method">Method</label><select class="form-select" id="method" name="method" required><option value="bank_transfer">Bank transfer</option><option value="cash">Cash (paid at office)</option></select></div>
      <div id="bankFields"><div class="mb-3"><label class="form-label" for="transaction_ref">Transaction reference</label><input class="form-control" id="transaction_ref" name="transaction_ref" maxlength="80" required></div>
        <div class="mb-3"><label class="form-label" for="receipt">Receipt (JPG, PNG, WebP or PDF, max 4 MB)</label><input type="file" class="form-control" id="receipt" name="receipt" accept=".jpg,.jpeg,.png,.webp,.pdf" required></div>
        <div class="alert alert-light border small" style="white-space:pre-line"><?= e(setting('bank_account_details')) ?></div></div>
      <div class="mb-3"><label class="form-label" for="notes">Notes (optional)</label><input class="form-control" id="notes" name="notes" maxlength="250"></div>
      <button class="btn btn-royal w-100" type="submit">Submit payment</button></form>
      <script>
        const paymentMethod = document.getElementById('method');
        const bankFields = document.getElementById('bankFields');
        const transactionRef = document.getElementById('transaction_ref');
        const receipt = document.getElementById('receipt');
        function updatePaymentFields() {
          const isBankTransfer = paymentMethod.value === 'bank_transfer';
          bankFields.style.display = isBankTransfer ? '' : 'none';
          transactionRef.required = isBankTransfer;
          receipt.required = isBankTransfer;
          if (!isBankTransfer) {
            transactionRef.value = '';
            receipt.value = '';
          }
        }
        paymentMethod.addEventListener('change', updatePaymentFields);
        updatePaymentFields();
      </script>
    <?php else: ?><p class="text-muted mb-0">No payment is due for this booking.</p><?php endif; ?></div></div></div>
  <div class="col-lg-7"><div class="card"><div class="card-header">Payment history</div><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Date</th><th>Method</th><th>Reference</th><th>Amount</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($payments as $p): ?><tr><td><?= fmt_date($p['created_at']) ?></td><td><?= e(ucwords(str_replace('_', ' ', $p['method']))) ?></td><td><?= e($p['transaction_ref'] ?: '-') ?></td><td><?= money($p['amount']) ?></td>
      <td><?= status_badge($p['status']) ?><?= $p['admin_note'] ? '<br><small class="text-muted">' . e($p['admin_note']) . '</small>' : '' ?></td><td><?php if ($p['receipt_path']): ?><a class="btn btn-sm btn-light" target="_blank" href="<?= url('file/receipt/' . $p['id']) ?>">Receipt</a><?php endif; ?></td></tr><?php endforeach; ?>
    <?php if (!$payments): ?><tr><td colspan="6" class="text-muted p-4">No payments submitted for this booking.</td></tr><?php endif; ?></tbody></table></div></div></div>
</div>
<?php endif; include APP_PATH . '/includes/footer.php';
