<?php
$layout = 'customer'; $page_title = 'Create Reservation'; $cu = current_user(); $err = array();
$banquets = db_all('SELECT id, name, city, capacity, min_guests, base_price FROM banquets WHERE is_active=1 ORDER BY name');
$cats = event_categories();
$src = is_post() ? $_POST : $_GET;
$in = array('banquet_id' => (int)(isset($src['banquet_id']) ? $src['banquet_id'] : (isset($src['banquet']) ? $src['banquet'] : 0)), 'category_id' => (int)(isset($src['category_id']) ? $src['category_id'] : (isset($src['type']) ? $src['type'] : 0)),
    'event_date' => isset($src['event_date']) ? trim($src['event_date']) : (isset($src['date']) ? trim($src['date']) : ''), 'start_time' => isset($src['start_time']) ? trim($src['start_time']) : DEFAULT_EVENT_START, 'end_time' => isset($src['end_time']) ? trim($src['end_time']) : default_event_end(),
    'guests' => (int)(isset($src['guests']) ? $src['guests'] : 0), 'contact_name' => isset($src['contact_name']) ? trim($src['contact_name']) : $cu['full_name'], 'contact_phone' => isset($src['contact_phone']) ? trim($src['contact_phone']) : $cu['phone'],
    'contact_email' => isset($src['contact_email']) ? trim($src['contact_email']) : $cu['email'], 'special_requirements' => isset($src['special_requirements']) ? trim($src['special_requirements']) : '',
    'package_id' => (int)(isset($src['package_id']) ? $src['package_id'] : (isset($src['package']) ? $src['package'] : 0)));
$in['svc'] = parse_selection($src, 'svc', 'qty'); $in['conv'] = parse_selection($src, 'conv', 'cqty');
$notes = array(); if (isset($src['cnote']) && is_array($src['cnote'])) foreach ($src['cnote'] as $k => $v) if (is_scalar($v)) $notes[(int)$k] = trim($v);
if (!is_post() && $in['package_id'] > 0 && !$in['svc']) {
    $pk = db_one('SELECT * FROM service_packages WHERE id=? AND is_active=1', 'i', array($in['package_id']));
    if ($pk) { foreach (db_all('SELECT service_id, quantity FROM package_services WHERE package_id=?', 'i', array($pk['id'])) as $r) $in['svc'][(int)$r['service_id']] = max(1, (int)$r['quantity']); if (!$in['guests']) $in['guests'] = (int)$pk['default_guests']; if (!$in['category_id']) $in['category_id'] = (int)$pk['event_category_id']; }
}
if (is_post()) {
    list($err, $bq, $price) = booking_validate($in);
    if (!$err) {
        list($bid, $ref) = booking_create($cu['id'], $in, $price, $notes);
        flash('success', 'Reservation request ' . $ref . ' submitted. It is pending until confirmed by our team.');
        redirect('customer/booking?id=' . $bid);
    }
}
$page_js = array('booking.js');
include APP_PATH . '/includes/header.php'; ?>
<?php foreach ($err as $x) echo '<div class="alert alert-danger alert-dismissible fade show py-2" role="alert">' . e($x) . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>'; ?>
<div class="stepper no-print"><?php foreach (array('Banquet', 'Event', 'Contact', 'Services', 'Convenience', 'Cost', 'Submit') as $i => $s) echo '<div class="st">' . ($i + 1) . '. ' . $s . '</div>'; ?></div>
<form method="post" id="bookingForm" class="card"><div class="card-body p-4"><?= csrf_field() ?><input type="hidden" name="package_id" value="<?= (int)$in['package_id'] ?>">
 <div class="step-pane"><h4 class="font-serif">Step 1: Select Banquet</h4>
  <select name="banquet_id" class="form-select" required><option value="">— Choose a banquet —</option><?php foreach ($banquets as $b): ?><option value="<?= (int)$b['id'] ?>"<?= selected($in['banquet_id'], $b['id']) ?>><?= e($b['name']) ?> — <?= e($b['city']) ?> (up to <?= (int)$b['capacity'] ?> guests<?= $b['min_guests'] ? ', min ' . (int)$b['min_guests'] : '' ?>, <?= money($b['base_price']) ?>)</option><?php endforeach; ?></select>
  <p class="small text-muted mt-2">Not sure? <a href="<?= e(url('customer/banquets')) ?>">Explore banquets</a> first.</p></div>
 <div class="step-pane"><h4 class="font-serif">Step 2: Event Information</h4><div class="row g-3">
  <div class="col-md-6"><label class="form-label">Event type</label><select name="category_id" class="form-select" required><option value="">Select</option><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>"<?= selected($in['category_id'], $c['id']) ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-6"><label class="form-label">Event date</label><input type="date" name="event_date" class="form-control" required min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($in['event_date']) ?>"></div>
  <div class="col-md-4"><label class="form-label">Start time</label><input type="time" name="start_time" class="form-control" required value="<?= e(substr($in['start_time'], 0, 5)) ?>"></div>
  <div class="col-md-4"><label class="form-label">End time</label><input type="time" name="end_time" class="form-control" required value="<?= e(substr($in['end_time'], 0, 5)) ?>"></div>
  <div class="col-md-4"><label class="form-label">Expected guests</label><input type="number" min="1" name="guests" class="form-control" required value="<?= $in['guests'] ?: '' ?>"></div>
  <div class="col-12"><button type="button" class="btn btn-outline-royal btn-sm" id="checkAvail"><i class="bi bi-calendar-check"></i> Check availability</button><div id="availResult"></div><div id="capWarn" class="alert alert-warning mt-2 d-none"></div></div></div></div>
 <div class="step-pane"><h4 class="font-serif">Step 3: Customer Information</h4><div class="row g-3">
  <div class="col-md-6"><label class="form-label">Name</label><input name="contact_name" class="form-control" required maxlength="120" value="<?= e($in['contact_name']) ?>"></div>
  <div class="col-md-6"><label class="form-label">Phone</label><input name="contact_phone" class="form-control" required pattern="[0-9+\-\s()]{7,20}" value="<?= e($in['contact_phone']) ?>"></div>
  <div class="col-12"><label class="form-label">Email</label><input type="email" name="contact_email" class="form-control" required value="<?= e($in['contact_email']) ?>"></div>
  <div class="col-12"><label class="form-label">Special requirements</label><textarea name="special_requirements" rows="3" maxlength="2000" class="form-control"><?= e($in['special_requirements']) ?></textarea></div></div></div>
 <div class="step-pane"><h4 class="font-serif">Step 4: Select Services</h4><?php if ($in['package_id']) echo '<div class="alert alert-info py-2 small">Starting from a package. Keep all its services selected to keep the package discount.</div>'; echo render_service_picker($in['svc']); ?></div>
 <div class="step-pane"><h4 class="font-serif">Step 5: Add Convenience Services</h4><p class="small text-muted">Services marked "Quotation" are priced by the admin after your request and are not in the estimate.</p><?= render_conv_picker($in['conv'], $notes) ?></div>
 <div class="step-pane"><h4 class="font-serif">Step 6: Review Cost</h4><div id="priceBox" class="mb-2">Calculating…</div></div>
 <div class="step-pane"><h4 class="font-serif">Step 7: Submit Reservation</h4><p>Your request will be <strong>pending</strong> until the AjwaZeen team reviews and confirms it. The date is not held until confirmation. Prices shown are estimates; the final amount is confirmed by the team.</p>
  <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="agree" required><label class="form-check-label" for="agree">I agree to the <a href="<?= e(url('terms')) ?>" target="_blank">Terms &amp; Conditions</a> and cancellation policy.</label></div></div>
 <div class="d-flex justify-content-between mt-4 no-print"><button type="button" id="prevBtn" class="btn btn-outline-royal">&larr; Back</button><button type="button" id="nextBtn" class="btn btn-royal">Next &rarr;</button><button type="submit" id="submitBtn" class="btn btn-gold d-none">Submit Reservation</button></div>
</div></form>
<?php include APP_PATH . '/includes/footer.php'; ?>
