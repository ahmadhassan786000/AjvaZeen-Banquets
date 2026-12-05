<?php
require APP_PATH . '/middleware/auth.php';
$user = current_user();
$bookings = db_all("SELECT b.id, b.reference, bq.name FROM bookings b JOIN banquets bq ON bq.id = b.banquet_id WHERE b.user_id = ? AND b.status IN ('pending','confirmed') AND b.event_date >= CURDATE() ORDER BY b.event_date", [$user['id']]);
$list = db_all("SELECT * FROM convenience_services WHERE is_active = 1 ORDER BY id");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $bk = load_booking((int)post('booking_id'), $user['id']);
    $cs = db_row("SELECT * FROM convenience_services WHERE id = ? AND is_active = 1", [(int)post('service_id')]);
    $qty = (int)post('quantity', 1); $ins = mb_substr(post('instructions'), 0, 500);
    $errs = clean_errors([v_int($qty, 'Quantity', 1, 2000)]);
    if (!$bk || !in_array($bk['status'], ['pending', 'confirmed'], true)) $errs[] = 'Choose one of your active bookings.';
    if (!$cs) $errs[] = 'Choose a valid service.';
    if ($errs) { foreach ($errs as $er) flash('danger', $er); }
    else {
        $quote = $cs['pricing_type'] === 'quotation';
        $unit = $quote ? 0 : (float)$cs['price'];
        db_insert("INSERT INTO booking_convenience_services (booking_id, convenience_id, service_name, quantity, unit_price, line_total, is_quotation, instructions, status) VALUES (?,?,?,?,?,?,?,?, 'pending')",
            [$bk['id'], $cs['id'], $cs['name'], $qty, $unit, $unit * $qty, $quote ? 1 : 0, $ins]);
        recalc_booking_totals($bk['id']);
        notify_admins('New service request', $cs['name'] . ' x ' . $qty . ' for ' . $bk['reference'], 'admin/convenience', 'info');
        flash('success', $quote ? 'Request sent. Our team will send you a quotation.' : 'Request sent. It will be confirmed by our team.');
    }
    redirect('customer/convenience');
}
$requests = db_all("SELECT r.*, b.reference FROM booking_convenience_services r JOIN bookings b ON b.id = r.booking_id WHERE b.user_id = ? ORDER BY r.created_at DESC", [$user['id']]);
$page_title = 'Convenience Services'; $layout = 'customer';
include APP_PATH . '/includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-5">
    <?php page_head('Convenience Services', 'Transportation, accommodation, invitation cards, makeup and extra equipment'); ?>
    <div class="card"><div class="card-header">Request a service</div><div class="card-body">
    <?php if (!$bookings): ?><div class="alert alert-info mb-0">You need a pending or confirmed booking first. <a href="<?= url('customer/reserve') ?>">Create a reservation</a>.</div>
    <?php else: ?><form method="post" class="needs-validation" novalidate data-once><?= csrf_field() ?>
      <div class="mb-3"><label class="form-label" for="booking_id">Booking</label><select class="form-select" id="booking_id" name="booking_id" required><?php foreach ($bookings as $b): ?><option value="<?= $b['id'] ?>"><?= e($b['reference'] . ' - ' . $b['name']) ?></option><?php endforeach; ?></select></div>
      <div class="mb-3"><label class="form-label" for="service_id">Service</label><select class="form-select" id="service_id" name="service_id" required><option value="">Select service</option><?php foreach ($list as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name'] . ' - ' . ($c['pricing_type'] === 'quotation' ? 'quotation required' : money($c['price']) . ' / ' . $c['unit_label'])) ?></option><?php endforeach; ?></select></div>
      <div class="mb-3"><label class="form-label" for="quantity">Quantity</label><input type="number" class="form-control" id="quantity" name="quantity" min="1" max="2000" value="1" required></div>
      <div class="mb-3"><label class="form-label" for="instructions">Special instructions</label><textarea class="form-control" id="instructions" name="instructions" rows="3" maxlength="500" placeholder="Pickup points, number of rooms, card design..."></textarea></div>
      <button class="btn btn-royal w-100" type="submit">Send request</button></form><?php endif; ?>
    <p class="small text-muted mt-3 mb-0">Availability and confirmation depend on the service arrangement. Quotation-based services are priced by our team.</p></div></div>
  </div>
  <div class="col-lg-7"><div class="card"><div class="card-header">My requests</div><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Service</th><th>Booking</th><th>Qty</th><th>Price</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($requests as $r): ?><tr><td><?= e($r['service_name']) ?><?= $r['admin_note'] ? '<br><small class="text-primary">' . e($r['admin_note']) . '</small>' : '' ?></td><td><?= e($r['reference']) ?></td><td><?= (int)$r['quantity'] ?></td>
      <td><?= ($r['is_quotation'] && $r['line_total'] == 0) ? '<span class="text-muted">Awaiting quote</span>' : money($r['line_total']) ?></td><td><?= status_badge($r['status']) ?></td></tr><?php endforeach; ?>
    <?php if (!$requests): ?><tr><td colspan="5" class="text-muted p-4">No requests yet.</td></tr><?php endif; ?></tbody></table></div></div></div>
</div>
<?php include APP_PATH . '/includes/footer.php';
