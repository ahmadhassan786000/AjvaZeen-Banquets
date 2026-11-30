<?php
require APP_PATH . '/middleware/admin-auth.php';
$admin = current_user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action');
    if (in_array($action, ['verify', 'reject'], true)) {
        $p = db_row("SELECT p.*, b.reference, b.user_id AS buser, b.total_amount, b.confirmed_amount FROM payments p JOIN bookings b ON b.id = p.booking_id WHERE p.id = ?", [(int)post('payment_id')]);
        $note = mb_substr(post('admin_note'), 0, 250);
        if (!$p || $p['status'] !== 'pending') flash('danger', 'Only pending payments can be changed. Verified or rejected records are locked for audit.');
        else {
            if ($action === 'verify') {
                $payable = booking_payable_total($p);
                if (booking_amount_paid($p['booking_id']) + $p['amount'] > $payable + 0.01) { flash('danger', 'Verifying this payment would exceed the booking amount (' . money($payable) . ').'); redirect('admin/payments'); }
            }
            $new = $action === 'verify' ? 'verified' : 'rejected';
            global $conn;
            try {
                mysqli_begin_transaction($conn);
                db_exec("UPDATE payments SET status = ?, admin_note = ?, verified_by = ?, verified_at = NOW() WHERE id = ? AND status = 'pending'", [$new, $note ?: null, $admin['id'], $p['id']]);
                db_exec("INSERT INTO payment_history (payment_id, old_status, new_status, changed_by, note) VALUES (?, 'pending', ?, ?, ?)", [$p['id'], $new, $admin['id'], $note ?: null]);
                mysqli_commit($conn);
                notify($p['buser'], 'Payment ' . $new, money($p['amount']) . ' for ' . $p['reference'] . ' was ' . $new . '.' . ($note ? ' Note: ' . $note : ''), 'customer/payments?booking=' . $p['booking_id'], $new === 'verified' ? 'success' : 'danger');
                flash('success', 'Payment ' . $new . '.');
            } catch (Throwable $e) { mysqli_rollback($conn); error_log($e->getMessage()); flash('danger', 'Could not update payment.'); }
        }
    } elseif ($action === 'record_cash') {
        $bk = db_row("SELECT * FROM bookings WHERE reference = ?", [post('reference')]); $amt = (float)post('amount');
        if (!$bk || $amt <= 0) flash('danger', 'Enter a valid booking reference and amount.');
        elseif (booking_amount_paid($bk['id']) + $amt > booking_payable_total($bk) + 0.01) flash('danger', 'Amount exceeds the booking balance.');
        else {
            $pid = db_insert("INSERT INTO payments (booking_id, user_id, amount, method, notes, status, verified_by, verified_at) VALUES (?,?,?, 'cash', ?, 'verified', ?, NOW())", [$bk['id'], $bk['user_id'], $amt, mb_substr(post('notes', 'Cash received at office'), 0, 250), $admin['id']]);
            db_exec("INSERT INTO payment_history (payment_id, old_status, new_status, changed_by, note) VALUES (?, NULL, 'verified', ?, 'Cash recorded by admin')", [$pid, $admin['id']]);
            notify($bk['user_id'], 'Cash payment recorded', money($amt) . ' received for ' . $bk['reference'] . '.', 'customer/payments?booking=' . $bk['id'], 'success');
            flash('success', 'Cash payment recorded and verified.');
        }
    }
    redirect('admin/payments');
}
$f = ['ref' => get('ref'), 'status' => get('status'), 'method' => get('method')];
$where = ['1=1']; $params = [];
if ($f['ref'] !== '') { $where[] = '(b.reference LIKE ? OR p.transaction_ref LIKE ? OR b.customer_name LIKE ?)'; array_push($params, '%' . $f['ref'] . '%', '%' . $f['ref'] . '%', '%' . $f['ref'] . '%'); }
if (in_array($f['status'], PAYMENT_STATUSES, true)) { $where[] = 'p.status = ?'; $params[] = $f['status']; }
if (in_array($f['method'], ['cash', 'bank_transfer'], true)) { $where[] = 'p.method = ?'; $params[] = $f['method']; }
$rows = db_all("SELECT p.*, b.reference, b.customer_name FROM payments p JOIN bookings b ON b.id = p.booking_id WHERE " . implode(' AND ', $where) . " ORDER BY FIELD(p.status,'pending','verified','rejected'), p.created_at DESC LIMIT 200", $params);
$outstanding = db_all("SELECT b.id, b.reference, b.customer_name, COALESCE(b.confirmed_amount,b.total_amount) AS payable, COALESCE((SELECT SUM(amount) FROM payments p WHERE p.booking_id = b.id AND p.status='verified'),0) AS paid FROM bookings b WHERE b.status IN ('confirmed','completed') HAVING payable > paid ORDER BY b.event_date LIMIT 15");
$page_title = 'Payment Management'; $layout = 'admin';
include APP_PATH . '/includes/header.php';
page_head('Payment Management', 'Verify payments and track balances');
?>
<form class="row g-2 mb-3"><div class="col-md-4"><input class="form-control" name="ref" value="<?= e($f['ref']) ?>" placeholder="Booking ref, transaction ref or customer"></div><div class="col-md-3"><select class="form-select" name="status"><option value="">All statuses</option><?php foreach (PAYMENT_STATUSES as $s): ?><option value="<?= $s ?>" <?= $f['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div><div class="col-md-3"><select class="form-select" name="method"><option value="">All methods</option><option value="cash" <?= $f['method'] === 'cash' ? 'selected' : '' ?>>Cash</option><option value="bank_transfer" <?= $f['method'] === 'bank_transfer' ? 'selected' : '' ?>>Bank transfer</option></select></div><div class="col-md-2"><button class="btn btn-royal w-100">Filter</button></div></form>
<div class="card mb-4"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>ID</th><th>Booking</th><th>Customer</th><th>Amount</th><th>Method</th><th>Txn ref</th><th>Receipt</th><th>Status</th><th>Date</th><th style="min-width:230px">Action</th></tr></thead><tbody>
  <?php foreach ($rows as $p): ?><tr><td>#<?= $p['id'] ?></td><td><a href="<?= url('admin/booking/' . $p['booking_id']) ?>"><?= e($p['reference']) ?></a></td><td><?= e($p['customer_name']) ?></td><td><?= money($p['amount']) ?></td><td><?= e(ucwords(str_replace('_', ' ', $p['method']))) ?></td><td><?= e($p['transaction_ref'] ?: '-') ?></td>
    <td><?= $p['receipt_path'] ? '<a class="btn btn-sm btn-light" target="_blank" href="' . url('file/receipt/' . $p['id']) . '">View</a>' : '-' ?></td><td><?= status_badge($p['status']) ?><?= $p['admin_note'] ? '<br><small class="text-muted">' . e($p['admin_note']) . '</small>' : '' ?></td><td><?= fmt_datetime($p['created_at']) ?></td>
    <td><?php if ($p['status'] === 'pending'): ?><form method="post" class="d-flex gap-1"><?= csrf_field() ?><input type="hidden" name="payment_id" value="<?= $p['id'] ?>"><input class="form-control form-control-sm" name="admin_note" placeholder="Note" aria-label="Note"><button class="btn btn-sm btn-success" name="action" value="verify" title="Verify" data-confirm="Verify this payment?"><i class="bi bi-check-lg"></i></button><button class="btn btn-sm btn-danger" name="action" value="reject" title="Reject" data-confirm="Reject this payment?"><i class="bi bi-x-lg"></i></button></form><?php else: ?><span class="text-muted small">Locked</span><?php endif; ?></td></tr><?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="10" class="text-muted p-4">No payments found.</td></tr><?php endif; ?></tbody></table></div></div>
<div class="row g-4"><div class="col-lg-6"><div class="card"><div class="card-header">Outstanding balances</div><div class="table-responsive"><table class="table table-sm mb-0"><tbody>
  <?php foreach ($outstanding as $o): ?><tr><td><a href="<?= url('admin/booking/' . $o['id']) ?>"><?= e($o['reference']) ?></a><br><small><?= e($o['customer_name']) ?></small></td><td>Paid <?= money($o['paid']) ?></td><td class="text-end"><strong><?= money($o['payable'] - $o['paid']) ?></strong> due</td></tr><?php endforeach; ?>
  <?php if (!$outstanding): ?><tr><td class="text-muted p-3">No outstanding balances on confirmed bookings.</td></tr><?php endif; ?></tbody></table></div></div></div>
  <div class="col-lg-6"><div class="card"><div class="card-header">Record cash received at office</div><div class="card-body"><form method="post" class="row g-2"><?= csrf_field() ?><input type="hidden" name="action" value="record_cash"><div class="col-6"><input class="form-control" name="reference" placeholder="Booking reference" required></div><div class="col-6"><input type="number" min="1" class="form-control" name="amount" placeholder="Amount" required></div><div class="col-12"><input class="form-control" name="notes" placeholder="Note (optional)"></div><div class="col-12"><button class="btn btn-royal">Record &amp; verify</button></div></form></div></div></div></div>
<?php include APP_PATH . '/includes/footer.php';
