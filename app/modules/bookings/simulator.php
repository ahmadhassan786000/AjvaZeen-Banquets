<?php
$layout = 'customer'; $page_title = 'Event Change Impact Simulator'; $cu = current_user();
$mine = db_all("SELECT id, booking_ref, event_date, status FROM bookings WHERE user_id=? AND status IN ('pending','confirmed') ORDER BY event_date", 'i', array($cu['id']));
$bk = null; $bkid = req_int('booking_id', req_int('booking'));
if ($bkid) $bk = booking_for_user($bkid, $cu['id']);
if (is_post() && post('action') === 'apply') {
    if (!$bk || $bk['status'] !== 'pending') { flash('danger', 'Only pending booking requests can be changed online. Message the admin team to change a confirmed booking.'); redirect('customer/simulator'); }
    $in = sim_parse('b', $_POST);
    $in['category_id'] = $bk['category_id']; $in['contact_name'] = $bk['contact_name']; $in['contact_phone'] = $bk['contact_phone']; $in['contact_email'] = $bk['contact_email']; $in['special_requirements'] = (string)$bk['special_requirements']; $in['package_id'] = (int)$bk['package_id'];
    list($err, $bq, $price) = booking_validate($in, $bk['id']);
    if ($err) { foreach ($err as $x) flash('danger', $x); redirect('customer/simulator?booking=' . $bk['id']); }
    list($ok, $msg) = booking_apply_config($bk['id'], $cu['id'], $in, $price);
    flash($ok ? 'success' : 'danger', $msg); redirect($ok ? 'customer/booking?id=' . $bk['id'] : 'customer/simulator');
}
$a = array('banquet_id' => 0, 'event_date' => '', 'start_time' => DEFAULT_EVENT_START, 'end_time' => default_event_end(), 'guests' => 100, 'svc' => array());
$first = db_val('SELECT id FROM banquets WHERE is_active=1 ORDER BY name LIMIT 1'); $a['banquet_id'] = (int)$first;
if ($bk) {
    $a = array('banquet_id' => (int)$bk['banquet_id'], 'event_date' => $bk['event_date'], 'start_time' => $bk['start_time'], 'end_time' => $bk['end_time'], 'guests' => (int)$bk['guests'], 'svc' => array());
    foreach (db_all('SELECT service_id, quantity FROM booking_services WHERE booking_id=? AND service_id IS NOT NULL', 'i', array($bk['id'])) as $r) $a['svc'][(int)$r['service_id']] = (int)$r['quantity'];
}
$page_js = array('simulator.js');
include APP_PATH . '/includes/header.php'; ?>
<div class="alert alert-info small"><i class="bi bi-info-circle"></i> Experiment with guests, date, timing and services. All figures are <strong>estimates</strong> calculated by the server from configured prices; nothing is saved unless you apply changes to a pending booking request.</div>
<div class="card mb-3"><div class="card-body py-2"><form method="get" class="row g-2 align-items-center"><div class="col-auto"><label class="col-form-label">Start from my booking:</label></div>
 <div class="col-md-5"><select name="booking" class="form-select form-select-sm"><option value="">— None (free what-if) —</option><?php foreach ($mine as $m) echo '<option value="' . (int)$m['id'] . '"' . selected($bkid, $m['id']) . '>' . e($m['booking_ref'] . ' · ' . $m['event_date'] . ' · ' . $m['status']) . '</option>'; ?></select></div><div class="col-auto"><button class="btn btn-sm btn-outline-royal">Load</button></div></form></div></div>
<?php if ($bk && $bk['status'] === 'confirmed') echo '<div class="alert alert-warning small">This booking is confirmed. You can simulate changes, but they cannot be applied online; please message the admin team to request a change.</div>'; ?>
<form id="simForm" method="post"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= $bk ? (int)$bk['id'] : 0 ?>">
<div class="row g-3"><div class="col-lg-6"><div class="sim-col"><h5 class="font-serif">Original plan <?= $bk ? '<small class="text-muted">(' . e($bk['booking_ref']) . ')</small>' : '' ?></h5><?= sim_fields('a', $a, (bool)$bk) ?></div></div>
<div class="col-lg-6"><div class="sim-col"><div class="d-flex justify-content-between"><h5 class="font-serif">Updated plan</h5><?php if (!$bk): ?><button type="button" class="btn btn-sm btn-light" id="copyAtoB">Copy from original</button><?php endif; ?></div><?= sim_fields('b', $a, false) ?></div></div></div>
<div class="text-center my-3"><button class="btn btn-royal btn-lg" id="simBtn"><i class="bi bi-calculator"></i> Calculate Impact</button></div>
<div class="card"><div class="card-body"><h5>Results</h5><div id="simResult" class="text-muted">Press “Calculate Impact” to compare the plans.</div>
 <?php if ($bk && $bk['status'] === 'pending'): ?><div id="applyWrap" class="d-none mt-3"><button type="submit" name="action" value="apply" class="btn btn-gold" onclick="return confirm('Apply the updated plan to booking <?= e($bk['booking_ref']) ?>? The server will re-validate availability and prices.')">Apply Updated Plan to My Booking Request</button></div><?php endif; ?></div></div>
</form>
<?php include APP_PATH . '/includes/footer.php'; ?>
