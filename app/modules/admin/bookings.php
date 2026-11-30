<?php
require APP_PATH . '/middleware/admin-auth.php';
$f = ['ref' => get('ref'), 'customer' => get('customer'), 'banquet' => (int)get('banquet'), 'date' => get('date'), 'status' => get('status'), 'pay' => get('pay')];
$where = ['1=1']; $params = [];
if ($f['ref'] !== '') { $where[] = 't.reference LIKE ?'; $params[] = '%' . $f['ref'] . '%'; }
if ($f['customer'] !== '') { $where[] = '(t.customer_name LIKE ? OR t.customer_email LIKE ? OR t.customer_phone LIKE ?)'; array_push($params, '%' . $f['customer'] . '%', '%' . $f['customer'] . '%', '%' . $f['customer'] . '%'); }
if ($f['banquet']) { $where[] = 't.banquet_id = ?'; $params[] = $f['banquet']; }
if ($f['date'] !== '' && v_date($f['date']) === '') { $where[] = 't.event_date = ?'; $params[] = $f['date']; }
if (in_array($f['status'], BOOKING_STATUSES, true)) { $where[] = 't.status = ?'; $params[] = $f['status']; }
if ($f['pay'] === 'unpaid') $where[] = 't.paid = 0'; elseif ($f['pay'] === 'partial') $where[] = 't.paid > 0 AND t.paid < t.payable'; elseif ($f['pay'] === 'paid') $where[] = 't.paid >= t.payable AND t.payable > 0';
$base = "SELECT b.*, bq.name AS banquet_name, COALESCE(b.confirmed_amount, b.total_amount) AS payable,
         COALESCE((SELECT SUM(amount) FROM payments p WHERE p.booking_id = b.id AND p.status = 'verified'), 0) AS paid
         FROM bookings b JOIN banquets bq ON bq.id = b.banquet_id";
$page = max(1, (int)get('page', 1)); $per = 25;
$total = (int)db_val("SELECT COUNT(*) FROM ($base) t WHERE " . implode(' AND ', $where), $params);
$rows = db_all("SELECT t.* FROM ($base) t WHERE " . implode(' AND ', $where) . " ORDER BY t.created_at DESC LIMIT $per OFFSET " . (($page - 1) * $per), $params);
$banquets = db_all("SELECT id, name FROM banquets ORDER BY name");
$page_title = 'Booking Management'; $layout = 'admin';
include APP_PATH . '/includes/header.php';
page_head('Booking Management', 'Review, confirm and track reservations');
?>
<form class="card card-body mb-3"><div class="row g-2">
  <div class="col-md-2"><input class="form-control" name="ref" value="<?= e($f['ref']) ?>" placeholder="Reference"></div>
  <div class="col-md-2"><input class="form-control" name="customer" value="<?= e($f['customer']) ?>" placeholder="Customer"></div>
  <div class="col-md-2"><select class="form-select" name="banquet"><option value="">All banquets</option><?php foreach ($banquets as $b): ?><option value="<?= $b['id'] ?>" <?= $f['banquet'] === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><input type="date" class="form-control" name="date" value="<?= e($f['date']) ?>" aria-label="Event date"></div>
  <div class="col-md-1"><select class="form-select" name="status" aria-label="Status"><option value="">Status</option><?php foreach (BOOKING_STATUSES as $s): ?><option value="<?= $s ?>" <?= $f['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><select class="form-select" name="pay" aria-label="Payment status"><option value="">Payment</option><?php foreach (['unpaid' => 'Unpaid', 'partial' => 'Partially paid', 'paid' => 'Fully paid'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['pay'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  <div class="col-md-1"><button class="btn btn-royal w-100">Go</button></div></div></form>
<div class="card"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Reference</th><th>Customer</th><th>Banquet</th><th>Event date</th><th>Total</th><th>Paid</th><th>Payment</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $b): $ps = $b['paid'] <= 0 ? 'Unpaid' : ($b['paid'] >= $b['payable'] ? 'Paid' : 'Partial'); ?>
    <tr><td><strong><?= e($b['reference']) ?></strong><br><small class="text-muted"><?= fmt_date($b['created_at']) ?></small></td><td><?= e($b['customer_name']) ?><br><small class="text-muted"><?= e($b['customer_phone']) ?></small></td><td><?= e($b['banquet_name']) ?></td>
      <td><?= fmt_date($b['event_date']) ?><br><small class="text-muted"><?= fmt_time($b['start_time']) ?>-<?= fmt_time($b['end_time']) ?></small></td><td><?= money($b['payable']) ?></td><td><?= money($b['paid']) ?></td>
      <td><span class="badge bg-<?= $ps === 'Paid' ? 'success' : ($ps === 'Partial' ? 'info text-dark' : 'secondary') ?>"><?= $ps ?></span></td><td><?= status_badge($b['status']) ?></td><td><a class="btn btn-sm btn-outline-royal" href="<?= url('admin/booking/' . $b['id']) ?>">Manage</a></td></tr><?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="9" class="text-muted p-4">No bookings match your filters.</td></tr><?php endif; ?></tbody></table></div></div>
<?= pagination_html($total, $per, $page, $_GET) ?>
<?php include APP_PATH . '/includes/footer.php';
