<?php
require APP_PATH . '/middleware/auth.php';
$user = current_user();

// Collects one scenario column (prefix a_ or b_) from a request array
function sim_collect($p, $src, $banquet_id) {
    $services = [];
    foreach ((array)($src[$p . 'svc'] ?? []) as $sid => $on) {
        if (!$on) continue;
        $q = (int)(($src[$p . 'qty'][$sid] ?? 1)); $services[(int)$sid] = max(1, $q);
    }
    return ['banquet_id' => $banquet_id, 'guests' => (int)($src[$p . 'guests'] ?? 0), 'event_date' => (string)($src[$p . 'date'] ?? ''),
            'start' => (string)($src[$p . 'start'] ?? ''), 'end' => (string)($src[$p . 'end'] ?? ''), 'package_id' => (int)($src[$p . 'package'] ?? 0), 'services' => $services];
}

$myBookings = db_all("SELECT b.*, bq.name AS banquet_name FROM bookings b JOIN banquets bq ON bq.id = b.banquet_id WHERE b.user_id = ? AND b.status IN ('pending','confirmed') ORDER BY b.event_date", [$user['id']]);
$bookingId = (int)($_POST['booking_id'] ?? get('booking'));
$booking = null;
foreach ($myBookings as $mb) if ((int)$mb['id'] === $bookingId) $booking = $mb;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(post('action'), ['apply', 'request_change'], true)) {
    csrf_check();
    if (!$booking) { flash('danger', 'Select one of your bookings first.'); redirect('customer/simulator'); }
    $in = sim_collect('b_', $_POST, (int)$booking['banquet_id']);
    $est = calc_estimate($in, true);
    $errs = $est['errors'];
    if (!$errs && $in['event_date'] < date('Y-m-d', strtotime('+' . (int)setting('min_notice_days', 2) . ' days'))) $errs[] = 'The new date needs at least ' . (int)setting('min_notice_days', 2) . ' day(s) notice.';
    if (!$errs) { $c = booking_conflict($in['banquet_id'], $in['event_date'], $in['start'], $in['end'], $booking['id']); if ($c) $errs[] = $c; }

    if ($errs) {
        foreach ($errs as $er) flash('danger', $er);
    } elseif (post('action') === 'request_change' || $booking['status'] !== 'pending') {
        // Confirmed bookings are never changed directly - the admin must approve
        $cid = get_or_create_conversation($user['id'], $booking['id'], 'Change request for ' . $booking['reference']);
        $lines = [];
        foreach ($est['lines'] as $l) if ($l['source'] === 'custom') $lines[] = '- ' . $l['name'] . ' x ' . $l['qty'];
        $body = "Change request for booking {$booking['reference']} (via Event Simulator)\nGuests: {$in['guests']}\nDate: {$in['event_date']} {$in['start']}-{$in['end']}\nPackage: " . ($est['package']['name'] ?? 'none') . "\nServices:\n" . ($lines ? implode("\n", $lines) : '- none') . "\nNew estimated total: " . money($est['total']);
        send_message($cid, $user['id'], 'customer', $body);
        notify_admins('Booking change requested', $booking['reference'] . ' - customer asked for changes', 'admin/messages/' . $cid, 'warning');
        flash('success', 'Your change request was sent to our team. Confirmed bookings are only changed after admin approval.');
        redirect('customer/messages/' . $cid);
    } else {
        global $conn;
        try {
            mysqli_begin_transaction($conn);
            db_row("SELECT id FROM banquets WHERE id = ? FOR UPDATE", [$in['banquet_id']]);
            db_exec("UPDATE bookings SET event_date=?, start_time=?, end_time=?, guests=?, package_id=?, package_name=?, banquet_total=?, package_charge=?, services_subtotal=?, discount_amount=?, services_total=? WHERE id=? AND user_id=? AND status='pending'",
                [$in['event_date'], $in['start'] . ':00', $in['end'] . ':00', $in['guests'], $est['package'] ? $est['package']['id'] : null, $est['package'] ? $est['package']['name'] : null,
                 (float)$est['banquet_total'], (float)$est['package_charge'], (float)$est['services_subtotal'], (float)$est['discount_amount'], (float)$est['services_total'], $booking['id'], $user['id']]);
            db_exec("DELETE FROM booking_services WHERE booking_id = ?", [$booking['id']]);
            foreach ($est['lines'] as $l) db_exec("INSERT INTO booking_services (booking_id, service_id, service_name, category_name, quantity, unit_price, line_total, source) VALUES (?,?,?,?,?,?,?,?)",
                [$booking['id'], $l['service_id'], $l['name'], $l['category'], $l['qty'], (float)$l['unit_price'], (float)$l['line_total'], $l['source']]);
            $newTotal = recalc_booking_totals($booking['id']);
            mysqli_commit($conn);
            notify_admins('Pending booking updated', $booking['reference'] . ' was updated by the customer. New estimate ' . money($newTotal), 'admin/booking/' . $booking['id'], 'info');
            flash('success', 'Your pending booking was updated. New estimated total: ' . money($newTotal));
            redirect('customer/booking/' . $booking['id']);
        } catch (Throwable $ex) { mysqli_rollback($conn); error_log('Simulator apply: ' . $ex->getMessage()); flash('danger', 'Could not update the booking.'); }
    }
    redirect('customer/simulator?booking=' . $booking['id']);
}

$banquets = db_all("SELECT id, name, capacity, city FROM banquets WHERE status = 'active' ORDER BY name");
$services = db_all("SELECT s.*, c.name AS category FROM services s JOIN service_categories c ON c.id = s.category_id WHERE s.is_active = 1 ORDER BY c.sort_order, s.price");
$singleCats = []; foreach (db_all("SELECT * FROM service_categories") as $sc) if (category_is_single($sc)) $singleCats[(int)$sc['id']] = true;
$packages = db_all("SELECT id, name FROM service_packages WHERE is_active = 1 ORDER BY price");

// Baseline (A) values
$A = ['banquet_id' => (int)get('banquet_id'), 'guests' => '', 'date' => '', 'start' => DEFAULT_EVENT_START, 'end' => default_event_end(), 'package' => 0, 'svc' => []];
if ($booking) {
    $A = ['banquet_id' => (int)$booking['banquet_id'], 'guests' => $booking['guests'], 'date' => $booking['event_date'], 'start' => substr($booking['start_time'], 0, 5), 'end' => substr($booking['end_time'], 0, 5), 'package' => (int)$booking['package_id'], 'svc' => []];
    foreach (db_all("SELECT service_id, quantity FROM booking_services WHERE booking_id = ? AND source = 'custom'", [$booking['id']]) as $r) $A['svc'][(int)$r['service_id']] = (int)$r['quantity'];
}
$page_title = 'Event Impact Simulator'; $layout = 'customer'; $page_scripts = ['simulator.js'];
include APP_PATH . '/includes/header.php';
page_head('Event Change Impact Simulator', 'Try changes and compare the old and new plan. All amounts are estimates calculated from our current price list.');
?>
<form method="post" id="simForm" class="needs-validation" novalidate>
<?= csrf_field() ?><input type="hidden" name="action" id="simAction" value="apply">
<div class="card p-3 mb-4"><div class="row g-3">
  <div class="col-md-6"><label class="form-label" for="booking_id">Start from one of my bookings (optional)</label>
    <select class="form-select" id="booking_id" name="booking_id" onchange="location='?booking='+this.value"><option value="">New scenario (no booking)</option>
      <?php foreach ($myBookings as $mb): ?><option value="<?= $mb['id'] ?>" <?= $booking && (int)$booking['id'] === (int)$mb['id'] ? 'selected' : '' ?>><?= e($mb['reference'] . ' - ' . $mb['banquet_name'] . ' - ' . $mb['event_date'] . ' (' . $mb['status'] . ')') ?></option><?php endforeach; ?></select></div>
  <div class="col-md-6"><label class="form-label" for="banquet_id">Banquet</label>
    <select class="form-select" id="banquet_id" name="banquet_id" <?= $booking ? 'disabled' : '' ?> required><option value="">Select banquet</option>
      <?php foreach ($banquets as $b): ?><option value="<?= $b['id'] ?>" data-cap="<?= $b['capacity'] ?>" <?= $A['banquet_id'] === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['name'] . ' - ' . $b['city'] . ' (cap. ' . $b['capacity'] . ')') ?></option><?php endforeach; ?></select>
    <?php if ($booking): ?><input type="hidden" id="banquet_fixed" value="<?= (int)$booking['banquet_id'] ?>"><?php endif; ?></div>
</div></div>

<div class="row g-4">
  <div class="col-xl-7">
    <div class="card mb-4"><div class="card-header">Plans</div><div class="card-body"><div class="row g-3">
      <?php foreach (['a' => 'Current plan', 'b' => 'What-if plan'] as $p => $label): ?>
        <div class="col-md-6"><h3 class="h6 <?= $p === 'b' ? 'text-gold' : '' ?>"><?= $label ?></h3>
          <label class="form-label small" for="<?= $p ?>_guests">Guests</label><input type="number" min="1" max="5000" class="form-control form-control-sm mb-2 sim-in" id="<?= $p ?>_guests" name="<?= $p ?>_guests" value="<?= e($A['guests']) ?>" required>
          <label class="form-label small" for="<?= $p ?>_date">Date</label><input type="date" class="form-control form-control-sm mb-2 sim-in" id="<?= $p ?>_date" name="<?= $p ?>_date" value="<?= e($A['date']) ?>" required>
          <div class="row g-2 mb-2"><div class="col-6"><label class="form-label small" for="<?= $p ?>_start">Start</label><input type="time" class="form-control form-control-sm sim-in" id="<?= $p ?>_start" name="<?= $p ?>_start" value="<?= e($A['start']) ?>" required></div>
            <div class="col-6"><label class="form-label small" for="<?= $p ?>_end">End</label><input type="time" class="form-control form-control-sm sim-in" id="<?= $p ?>_end" name="<?= $p ?>_end" value="<?= e($A['end']) ?>" required></div></div>
          <label class="form-label small" for="<?= $p ?>_package">Package</label><select class="form-select form-select-sm sim-in" id="<?= $p ?>_package" name="<?= $p ?>_package"><option value="0">No package</option><?php foreach ($packages as $pk): ?><option value="<?= $pk['id'] ?>" <?= $A['package'] === (int)$pk['id'] ? 'selected' : '' ?>><?= e($pk['name']) ?></option><?php endforeach; ?></select></div>
      <?php endforeach; ?>
    </div></div></div>
    <div class="card"><div class="card-header">Services (catering, decoration, photography, sound, stage and more)</div><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Service</th><th>Price</th><th class="text-center">Current</th><th class="text-center">What-if</th></tr></thead><tbody>
      <?php $lastCat = ''; foreach ($services as $s): if ($lastCat !== $s['category']) { $lastCat = $s['category']; echo '<tr class="table-light"><td colspan="4"><strong>' . e($lastCat) . '</strong>' . (isset($singleCats[(int)$s['category_id']]) ? ' <span class="badge bg-light text-muted fw-normal">Choose one</span>' : '') . '</td></tr>'; } ?>
        <tr><td class="small"><?= e($s['name']) ?></td><td class="small"><?= e(service_price_label($s)) ?></td>
          <?php foreach (['a', 'b'] as $p): $on = isset($A['svc'][(int)$s['id']]); ?>
            <td class="text-center text-nowrap"><input type="checkbox" class="form-check-input sim-in" name="<?= $p ?>_svc[<?= $s['id'] ?>]" value="1"<?= isset($singleCats[(int)$s['category_id']]) ? ' data-group="' . (int)$s['category_id'] . '"' : '' ?> <?= $on ? 'checked' : '' ?> aria-label="<?= e($s['name']) ?> <?= $p === 'a' ? 'current' : 'what-if' ?>">
              <?php if ($s['pricing_type'] === 'per_unit'): ?><input type="number" min="1" max="500" class="form-control form-control-sm d-inline-block sim-in" style="width:64px" name="<?= $p ?>_qty[<?= $s['id'] ?>]" value="<?= $on ? (int)$A['svc'][(int)$s['id']] : 1 ?>" aria-label="Quantity"><?php endif; ?></td>
          <?php endforeach; ?></tr>
      <?php endforeach; ?></tbody></table></div></div>
  </div>
  <div class="col-xl-5"><div class="sticky-summary">
    <div class="card"><div class="card-header">Results <span class="badge bg-warning text-dark ms-1">Estimates</span></div><div class="card-body" id="simResult"><p class="text-muted small mb-0">Fill in the plans. Results update automatically.</p></div></div>
    <?php if ($booking): ?><div class="card mt-3"><div class="card-body">
      <?php if ($booking['status'] === 'pending'): ?>
        <p class="small text-muted">Your booking <strong><?= e($booking['reference']) ?></strong> is pending, so you can apply the what-if plan directly. The server recalculates everything before saving.</p>
        <button class="btn btn-royal w-100" type="submit" onclick="document.getElementById('simAction').value='apply'" data-confirm="Apply the what-if plan to booking <?= e($booking['reference']) ?>?">Apply to my booking</button>
      <?php else: ?>
        <p class="small text-muted">Booking <strong><?= e($booking['reference']) ?></strong> is confirmed. Confirmed bookings are never changed directly. Send the what-if plan to our team for approval.</p>
        <button class="btn btn-outline-royal w-100" type="submit" onclick="document.getElementById('simAction').value='request_change'">Request this change</button>
      <?php endif; ?></div></div><?php endif; ?>
  </div></div>
</div>
</form>
<?php include APP_PATH . '/includes/footer.php';
