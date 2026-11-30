<?php
require APP_PATH . '/middleware/auth.php';
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $bk = load_booking((int)post('booking_id'), $user['id']);   // ownership check
    $amount = (float)post('amount'); $method = post('method'); $ref = post('transaction_ref'); $notes = mb_substr(post('notes'), 0, 250);
    $errs = [];
    if (!$bk || !in_array($bk['status'], ['pending', 'confirmed', 'completed'], true)) $errs[] = 'Choose one of your bookings.';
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
        db_exec("INSERT INTO payment_history (payment_id, old_status, new_status, changed_by, note) VALUES (?, NULL, 'pending', ?, 'Submitted by customer')", [$pid, $user['id']]);
        notify_admins('Payment submitted', money($amount) . ' (' . $method . ') for ' . $bk['reference'] . ' awaits verification', 'admin/payments', 'info');
        flash('success', 'Payment submitted. It counts after our team verifies it.');
    }
    redirect('customer/payments?booking=' . (int)post('booking_id'));
}
$bookings = db_all("SELECT b.*, bq.name AS banquet_name FROM bookings b JOIN banquets bq ON bq.id = b.banquet_id WHERE b.user_id = ? AND b.status IN ('pending','confirmed','completed') ORDER BY b.event_date", [$user['id']]);
$sel = (int)get('booking') ?: ($bookings[0]['id'] ?? 0);
$cur = null; foreach ($bookings as $b) if ((int)$b['id'] === $sel) $cur = $b;
$payments = $cur ? db_all("SELECT * FROM payments WHERE booking_id = ? ORDER BY created_at DESC", [$cur['id']]) : [];
$page_title = 'Payments'; $layout = 'customer';
include APP_PATH . '/includes/header.php';
page_head('Payments', 'Cash or bank transfer, verified manually by our team');
if (!$bookings): ?><div class="card"><div class="empty-state"><i class="bi bi-credit-card"></i>You have no bookings to pay for yet.</div></div>
<?php else: $paid = booking_amount_paid($cur['id']); $pend = booking_amount_pending($cur['id']); ?>
<form method="get" class="mb-3"><select class="form-select" name="booking" onchange="this.form.submit()" aria-label="Booking"><?php foreach ($bookings as $b): ?><option value="<?= $b['id'] ?>" <?= (int)$b['id'] === $sel ? 'selected' : '' ?>><?= e($b['reference'] . ' - ' . $b['banquet_name'] . ' (' . $b['status'] . ')') ?></option><?php endforeach; ?></select></form>
<div class="row g-3 mb-4">
  <?php foreach ([['Booking amount' . ($cur['confirmed_amount'] === null ? ' (estimate)' : ''), booking_payable_total($cur)], ['Required advance', $cur['advance_required']], ['Paid (verified)', $paid], ['Remaining balance', booking_balance($cur)]] as $s): ?>
    <div class="col-6 col-lg-3"><div class="stat-card"><div class="num fs-4"><?= money($s[1]) ?></div><div class="lbl"><?= $s[0] ?></div></div></div><?php endforeach; ?>
</div>
<?php if ($pend > 0): ?><div class="alert alert-info small">You have <?= money($pend) ?> awaiting verification.</div><?php endif; ?>
<div class="row g-4">
  <div class="col-lg-5"><div class="card"><div class="card-header">Submit a payment</div><div class="card-body">
    <?php if (in_array($cur['status'], ['pending', 'confirmed'], true) || booking_balance($cur) > 0): ?>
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
