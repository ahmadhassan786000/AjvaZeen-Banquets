<?php
require APP_PATH . '/middleware/admin-auth.php';
$tab = get('tab') === 'requests' ? 'requests' : 'services';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action');
    if ($action === 'toggle') { db_exec("UPDATE convenience_services SET is_active = 1 - is_active WHERE id = ?", [(int)post('id')]); flash('success', 'Availability updated.'); $tab = 'services'; }
    elseif ($action === 'delete') {
        $tab = 'services';
        $cid = (int)post('id');
        if (db_val("SELECT COUNT(*) FROM booking_convenience_services WHERE convenience_id = ?", [$cid]) > 0) { db_exec("UPDATE convenience_services SET is_active = 0 WHERE id = ?", [$cid]); flash('warning', 'This service has customer requests, so it was deactivated instead of deleted.'); }
        else { db_exec("DELETE FROM convenience_services WHERE id = ?", [$cid]); flash('success', 'Convenience service deleted.'); }
    }
    elseif ($action === 'request') {
        $tab = 'requests';
        $r = db_row("SELECT r.*, b.user_id, b.reference, b.status AS bstatus FROM booking_convenience_services r JOIN bookings b ON b.id = r.booking_id WHERE r.id = ?", [(int)post('request_id')]);
        $new = post('status'); $note = mb_substr(post('admin_note'), 0, 250);
        if ($r && ($r['status'] === 'cancelled' || booking_is_closed($r['bstatus']))) { flash('danger', 'This booking is cancelled, so its service requests are closed and need no approval.'); redirect('admin/convenience?tab=requests&booking=' . (int)$r['booking_id']); }
        if ($r && $r['bstatus'] === 'completed') { flash('danger', 'This event is already completed, so its service requests can no longer be changed.'); redirect('admin/convenience?tab=requests&booking=' . (int)$r['booking_id']); }
        if ($r && $new === 'pending' && $r['status'] !== 'pending' && $r['bstatus'] === 'confirmed') { flash('danger', 'This booking is already confirmed, so a request cannot go back to pending. Approve or reject it.'); redirect('admin/convenience?tab=requests&booking=' . (int)$r['booking_id']); }
        if ($r && in_array($new, ['pending', 'approved', 'rejected'], true)) {
            $unit = $r['unit_price'];
            if ($r['is_quotation'] && post('quote') !== '') {
                if (!is_numeric(post('quote')) || (float)post('quote') < 0) { flash('danger', 'Enter a valid quotation amount.'); redirect('admin/convenience?tab=requests&booking=' . (int)$r['booking_id']); }
                $unit = (float)post('quote');
            }
            if ($r['is_quotation'] && $unit == 0 && $new === 'approved') { flash('danger', 'Enter the quotation price before approving this request.'); redirect('admin/convenience?tab=requests&booking=' . (int)$r['booking_id']); }
            $approvedBefore = booking_approved_convenience_total($r['booking_id']);
            db_exec("UPDATE booking_convenience_services SET status = ?, admin_note = ?, unit_price = ?, line_total = ? WHERE id = ?", [$new, $note ?: null, $unit, $unit * $r['quantity'], $r['id']]);
            recalc_booking_totals($r['booking_id']);
            // Booking already confirmed: the binding amount (and so the advance) moves by exactly what was approved or un-approved
            $conf = db_val("SELECT confirmed_amount FROM bookings WHERE id = ?", [$r['booking_id']]);
            $amountNote = '';
            if ($conf !== null) {
                $newConf = max(0, (float)$conf + booking_approved_convenience_total($r['booking_id']) - $approvedBefore);
                db_exec("UPDATE bookings SET confirmed_amount = ?, advance_required = ? WHERE id = ?", [$newConf, booking_advance_for($newConf), $r['booking_id']]);
                if (abs($newConf - (float)$conf) > 0.004) $amountNote = ' New booking amount: ' . money($newConf) . '. Advance required: ' . money(booking_advance_for($newConf)) . '.';
            }
            notify($r['user_id'], 'Service request ' . $new, $r['service_name'] . ' for ' . $r['reference'] . ' is ' . $new . '.' . ($r['is_quotation'] && $unit > 0 ? ' Quoted: ' . money($unit * $r['quantity']) . '.' : '') . $amountNote, 'customer/booking/' . $r['booking_id'], $new === 'rejected' ? 'warning' : 'success');
            flash('success', 'Request updated.');
        }
    }
    redirect('admin/convenience?tab=' . $tab . ($tab === 'requests' && (int)post('booking_id') ? '&booking=' . (int)post('booking_id') : ''));
}
$q = get('q'); $st = get('status');
$where = ['1=1']; $params = [];
if ($q !== '') { $where[] = '(name LIKE ? OR description LIKE ?)'; array_push($params, "%$q%", "%$q%"); }
if ($st === 'active') $where[] = 'is_active = 1'; elseif ($st === 'inactive') $where[] = 'is_active = 0';
$list = db_all("SELECT * FROM convenience_services WHERE " . implode(' AND ', $where) . " ORDER BY id", $params);
$openBooking = (int)get('booking');
$openInfo = $openBooking ? db_row("SELECT b.id, b.reference, b.customer_name, b.event_date FROM bookings b WHERE b.id = ?", [$openBooking]) : null;
// One row per booking (grouped); the full list of that booking's services opens on click
$groups = db_all("SELECT b.id, b.reference, b.customer_name, b.event_date, COUNT(*) AS total,
        SUM(r.status = 'pending') AS n_pending, SUM(r.status = 'approved') AS n_approved, SUM(r.status = 'rejected') AS n_rejected, SUM(r.status = 'cancelled') AS n_cancelled,
        SUM(r.is_quotation = 1 AND r.line_total = 0 AND r.status = 'pending') AS n_quote, MAX(r.created_at) AS last_at
    FROM booking_convenience_services r JOIN bookings b ON b.id = r.booking_id GROUP BY b.id, b.reference, b.customer_name, b.event_date
    ORDER BY (SUM(r.status = 'pending') > 0) DESC, last_at DESC LIMIT 100");
$reqs = $openInfo ? db_all("SELECT r.*, b.reference, b.customer_name, b.status AS bstatus FROM booking_convenience_services r JOIN bookings b ON b.id = r.booking_id WHERE r.booking_id = ? ORDER BY FIELD(r.status,'pending','approved','rejected','cancelled'), r.id", [$openBooking]) : [];
$serviceCount = (int)db_val("SELECT COUNT(*) FROM convenience_services");
$requestCount = (int)db_val("SELECT COUNT(DISTINCT booking_id) FROM booking_convenience_services");
$page_title = 'Convenience Services'; $layout = 'admin';
include APP_PATH . '/includes/header.php';
page_head('Convenience Services', 'Manage available services and customer requests', $tab === 'services' ? '<a class="btn btn-royal" href="' . url('admin/convenience-form') . '"><i class="bi bi-plus-lg"></i> Add service</a>' : '');
?>
<ul class="nav nav-pills mb-3">
  <li class="nav-item"><a class="nav-link <?= $tab === 'services' ? 'active' : '' ?>" href="<?= url('admin/convenience?tab=services') ?>">All services <span class="badge bg-light text-dark"><?= $serviceCount ?></span></a></li>
  <li class="nav-item"><a class="nav-link <?= $tab === 'requests' ? 'active' : '' ?>" href="<?= url('admin/convenience?tab=requests') ?>">Customer requests <span class="badge bg-light text-dark" title="Bookings with requests"><?= $requestCount ?></span></a></li>
</ul>
<?php if ($tab === 'services'): ?>
<form class="row g-2 mb-3" method="get"><input type="hidden" name="tab" value="services"><div class="col-md-5"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search service name or description"></div>
  <div class="col-md-3"><select class="form-select" name="status"><option value="">All statuses</option><option value="active" <?= $st === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $st === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
  <div class="col-md-2"><button class="btn btn-royal w-100">Filter</button></div></form>
<div class="card mb-4"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>#</th><th>Icon</th><th>Service</th><th>Pricing</th><th>Status</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($list as $c): ?><tr><td><?= $c['id'] ?></td><td><i class="bi <?= e($c['icon']) ?> fs-5 text-gold"></i></td><td><strong><?= e($c['name']) ?></strong><br><small class="text-muted"><?= e(mb_strimwidth((string)$c['description'], 0, 70, '...')) ?></small></td>
    <td><?= $c['pricing_type'] === 'quotation' ? 'Quotation' : money($c['price']) . ' / ' . e($c['unit_label']) ?></td><td><?= status_badge($c['is_active'] ? 'active' : 'inactive') ?></td>
    <td class="text-nowrap"><a class="btn btn-sm btn-primary" title="Edit" href="<?= url('admin/convenience-form?id=' . $c['id']) ?>"><i class="bi bi-pencil"></i></a>
      <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="btn btn-sm btn-outline-secondary" title="Activate / deactivate"><i class="bi bi-toggle-<?= $c['is_active'] ? 'on' : 'off' ?>"></i></button></form>
      <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="btn btn-sm btn-danger" title="Delete" data-confirm="Delete this service? If customers have requested it, it will only be deactivated."><i class="bi bi-trash"></i></button></form></td></tr><?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="6" class="text-muted p-4">No convenience services found.</td></tr><?php endif; ?></tbody></table></div></div>
<?php else: ?>
<?php if ($openInfo): ?>
<a href="<?= url('admin/convenience?tab=requests') ?>" class="btn btn-sm btn-outline-secondary mb-3"><i class="bi bi-arrow-left"></i> All bookings</a>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h2 class="h5 mb-0">Services requested for <a href="<?= url('admin/booking/' . $openInfo['id']) ?>"><?= e($openInfo['reference']) ?></a> <small class="text-muted fw-normal">&middot; <?= e($openInfo['customer_name']) ?> &middot; Event <?= e(date('d M Y', strtotime($openInfo['event_date']))) ?></small></h2>
  <span class="badge bg-light text-dark"><?= count($reqs) ?> service<?= count($reqs) === 1 ? '' : 's' ?></span>
</div>
<?php $pendingHere = count(array_filter($reqs, fn($x) => $x['status'] === 'pending')); $bookStatus = $reqs ? $reqs[0]['bstatus'] : ''; ?>
<?php if ($pendingHere && $bookStatus === 'pending'): ?><div class="alert alert-warning py-2 small"><i class="bi bi-info-circle"></i> <?= $pendingHere ?> request<?= $pendingHere === 1 ? ' is' : 's are' ?> still pending. The booking can be confirmed only after every request is <strong>approved</strong> or <strong>rejected</strong>.</div>
<?php elseif (!$pendingHere && $bookStatus === 'pending' && $reqs): ?><div class="alert alert-success py-2 small d-flex justify-content-between align-items-center"><span><i class="bi bi-check-circle"></i> All requests are decided. You can now confirm the booking.</span><a class="btn btn-sm btn-success" href="<?= url('admin/booking/' . $openInfo['id']) ?>">Open booking</a></div>
<?php elseif ($bookStatus === 'confirmed'): ?><div class="alert alert-light border py-2 small"><i class="bi bi-lock"></i> The booking is confirmed, so a request can be approved or rejected but not moved back to pending.</div><?php endif; ?>
<div class="card"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Service</th><th>Booking</th><th>Price</th><th>Status</th><th style="min-width:260px">Update</th></tr></thead><tbody>
  <?php foreach ($reqs as $r): ?><tr><td><strong><?= e($r['service_name']) ?></strong> &times; <?= (int)$r['quantity'] ?><?= $r['instructions'] ? '<br><small class="text-muted">' . e($r['instructions']) . '</small>' : '' ?></td><td><a href="<?= url('admin/booking/' . $r['booking_id']) ?>"><?= e($r['reference']) ?></a><br><small><?= e($r['customer_name']) ?></small></td>
    <td><?= $r['is_quotation'] && $r['line_total'] == 0 ? '<span class="text-muted">Quote needed</span>' : money($r['line_total']) ?></td><td><?= status_badge($r['status']) ?></td>
    <td><?php if ($r['status'] === 'cancelled' || booking_is_closed($r['bstatus'])): ?><span class="text-muted small"><i class="bi bi-x-circle"></i> Booking cancelled - no action needed</span><?php elseif ($r['bstatus'] === 'completed'): ?><span class="text-muted small"><i class="bi bi-lock"></i> Event completed - locked</span><?php else: ?><form method="post" class="d-flex flex-wrap gap-1"><?= csrf_field() ?><input type="hidden" name="action" value="request"><input type="hidden" name="request_id" value="<?= $r['id'] ?>"><input type="hidden" name="booking_id" value="<?= (int)$r['booking_id'] ?>">
      <select class="form-select form-select-sm" style="width:110px" name="status" aria-label="Status"><?php foreach (($r['bstatus'] === 'confirmed' && $r['status'] !== 'pending' ? ['approved', 'rejected'] : ['pending', 'approved', 'rejected']) as $s): ?><option value="<?= $s ?>" <?= $r['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select>
      <?php if ($r['is_quotation']): ?><input type="number" min="0" class="form-control form-control-sm" style="width:100px" name="quote" placeholder="Unit quote" value="<?= $r['unit_price'] > 0 ? (int)$r['unit_price'] : '' ?>" aria-label="Quotation per unit"><?php endif; ?>
      <input class="form-control form-control-sm" name="admin_note" placeholder="Note to customer" value="<?= e($r['admin_note']) ?>" aria-label="Note"><button class="btn btn-sm btn-royal">Save</button></form><?php endif; ?></td></tr><?php endforeach; ?>
  <?php if (!$reqs): ?><tr><td colspan="5" class="text-muted p-4">No requests for this booking.</td></tr><?php endif; ?></tbody></table></div></div>

<?php else: ?>
<h2 class="h5 mb-3">Customer requests <small class="text-muted fw-normal">grouped by booking</small></h2>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Booking</th><th>Customer</th><th>Event date</th><th>Services requested</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($groups as $g): $link = url('admin/convenience?tab=requests&booking=' . $g['id']); ?>
  <tr>
    <td><a href="<?= $link ?>"><strong><?= e($g['reference']) ?></strong></a></td>
    <td><?= e($g['customer_name']) ?></td>
    <td class="text-nowrap"><?= e(date('d M Y', strtotime($g['event_date']))) ?></td>
    <td><span class="badge bg-primary-subtle text-primary-emphasis fs-6 fw-semibold"><?= (int)$g['total'] ?> service<?= (int)$g['total'] === 1 ? '' : 's' ?></span></td>
    <td class="small">
      <?php foreach (['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger', 'cancelled' => 'secondary'] as $k => $cls): if ((int)$g['n_' . $k] > 0): ?><span class="badge text-bg-<?= $cls ?> me-1"><?= (int)$g['n_' . $k] ?> <?= $k ?></span><?php endif; endforeach; ?>
    </td>
    <td class="text-end"><a class="btn btn-sm btn-royal" href="<?= $link ?>">View services <i class="bi bi-arrow-right"></i></a></td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$groups): ?><tr><td colspan="6" class="text-muted p-4">No requests yet.</td></tr><?php endif; ?></tbody></table></div></div>
<?php endif; ?>
<?php endif; ?>
<?php include APP_PATH . '/includes/footer.php';
