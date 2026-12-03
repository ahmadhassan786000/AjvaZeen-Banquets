<?php
require APP_PATH . '/middleware/auth.php';
$user = current_user();
$errors = [];
$clearReservationDraft = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $in = [
        'banquet_id' => (int)post('banquet_id'), 'guests' => (int)post('guests'), 'event_date' => post('event_date'),
        'start' => post('start'), 'end' => post('end'), 'package_id' => (int)post('package_id'),
        'services' => clean_selection($_POST['svc'] ?? []), 'convenience' => clean_selection($_POST['conv'] ?? []),
    ];
    $category_id = (int)post('category_id');
    $name = post('customer_name'); $phone = post('customer_phone'); $email = post('customer_email'); $special = post('special_requirements');

    $errors = clean_errors([v_text($name, 'Name', 3, 100), v_phone($phone), v_email($email), v_text($special, 'Special requirements', 0, 1500)]);
    if (!db_val("SELECT COUNT(*) FROM event_categories WHERE id = ? AND is_active = 1", [$category_id])) $errors[] = 'Select a valid event type.';
    elseif ($in['banquet_id'] && !in_array($category_id, banquet_allowed_event_types($in['banquet_id']), true)) $errors[] = 'The selected banquet is not available for that event type. Please choose one of the event types it offers.';
    if (empty($_POST['agree'])) $errors[] = 'Please accept the terms and cancellation policy.';
    $est = calc_estimate($in, true);
    $errors = array_merge($errors, $est['errors']);
    if (!$errors && $in['event_date'] < date('Y-m-d', strtotime('+' . (int)setting('min_notice_days', 2) . ' days'))) {
        $errors[] = 'Bookings need at least ' . (int)setting('min_notice_days', 2) . ' day(s) notice.';
    }
    if (!$errors && db_val("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND banquet_id = ? AND event_date = ? AND start_time = ? AND end_time = ? AND status IN ('pending','confirmed')",
            [$user['id'], $in['banquet_id'], $in['event_date'], $in['start'] . ':00', $in['end'] . ':00']) > 0) {
        $errors[] = 'You already have a request for this banquet, date and time.';
    }

    if (!$errors) {
        global $conn;
        try {
            mysqli_begin_transaction($conn);
            // Serialise concurrent bookings of the same banquet, then re-check the slot inside the transaction
            db_row("SELECT id FROM banquets WHERE id = ? FOR UPDATE", [$in['banquet_id']]);
            $conflict = booking_conflict($in['banquet_id'], $in['event_date'], $in['start'], $in['end']);
            if ($conflict) throw new RuntimeException($conflict);

            $ref = generate_booking_reference();
            $bid = db_insert("INSERT INTO bookings (reference, user_id, banquet_id, category_id, package_id, package_name, event_date, start_time, end_time, guests,
                    customer_name, customer_phone, customer_email, special_requirements, banquet_total, package_charge, services_subtotal, discount_amount,
                    services_total, convenience_total, total_amount, advance_required, status)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, 'pending')",
                [$ref, $user['id'], $in['banquet_id'], $category_id, $est['package'] ? $est['package']['id'] : null, $est['package'] ? $est['package']['name'] : null,
                 $in['event_date'], $in['start'] . ':00', $in['end'] . ':00', $in['guests'], $name, $phone, $email, $special,
                 (float)$est['banquet_total'], (float)$est['package_charge'], (float)$est['services_subtotal'], (float)$est['discount_amount'],
                 (float)$est['services_total'], (float)$est['convenience_total'], (float)$est['total'], (float)$est['advance_required']]);
            foreach ($est['lines'] as $l) {
                db_exec("INSERT INTO booking_services (booking_id, service_id, service_name, category_name, quantity, unit_price, line_total, source) VALUES (?,?,?,?,?,?,?,?)",
                    [$bid, $l['service_id'], $l['name'], $l['category'], $l['qty'], (float)$l['unit_price'], (float)$l['line_total'], $l['source']]);
            }
            foreach ($est['convenience_lines'] as $l) {
                db_exec("INSERT INTO booking_convenience_services (booking_id, convenience_id, service_name, quantity, unit_price, line_total, is_quotation, status) VALUES (?,?,?,?,?,?,?, 'pending')",
                    [$bid, $l['convenience_id'], $l['name'], $l['qty'], (float)$l['unit_price'], (float)$l['line_total'], $l['quotation'] ? 1 : 0]);
            }
            mysqli_commit($conn);
        } catch (Throwable $ex) {
            mysqli_rollback($conn);
            $errors[] = ($ex instanceof RuntimeException) ? $ex->getMessage() : 'Could not save the reservation. Please try again.';
            if (!($ex instanceof RuntimeException)) error_log('Booking error: ' . $ex->getMessage());
        }
        if (!$errors) {
            $_SESSION['reservation_submitted'] = true;
            notify_admins('New reservation request', "$ref - " . $est['banquet']['name'] . ' on ' . fmt_date($in['event_date']) . " by $name", 'admin/booking/' . $bid, 'info');
            notify($user['id'], 'Reservation submitted', "Your request $ref is pending review. We will confirm it soon.", 'customer/booking/' . $bid, 'success');
            flash('success', "Reservation request $ref submitted. It stays pending until our team confirms it.");
            redirect('customer/booking/' . $bid);
        }
    }
}
$clearReservationDraft = !empty($_SESSION['reservation_submitted']);
unset($_SESSION['reservation_submitted']);

$banquets = db_all("SELECT id, name, city, capacity, min_guests, base_price FROM banquets WHERE status = 'active' ORDER BY name");
foreach ($banquets as &$bq) $bq['cover'] = banquet_cover($bq['id']); unset($bq);
$cats = db_all("SELECT id, name FROM event_categories WHERE is_active = 1 ORDER BY id");
$_tm = banquet_event_type_map(); $typeMap = [];   // banquet id => event type ids it offers (the form only lists these)
foreach ($banquets as $_b) $typeMap[(int)$_b['id']] = $_tm['map'][(int)$_b['id']] ?? $_tm['all'];
$svcCats = db_all("SELECT * FROM service_categories ORDER BY sort_order");
$services = db_all("SELECT * FROM services WHERE is_active = 1 ORDER BY category_id, price");
$packages = db_all("SELECT * FROM service_packages WHERE is_active = 1 ORDER BY price");
foreach ($packages as &$pk) $pk['service_ids'] = array_column(db_all("SELECT service_id FROM package_services WHERE package_id = ?", [$pk['id']]), 'service_id'); unset($pk);
$convs = db_all("SELECT * FROM convenience_services WHERE is_active = 1 ORDER BY id");

$sel_banquet = (int)old('banquet_id', get('banquet'));
$sel_package = (int)old('package_id', get('package'));
$page_title = 'Create Reservation'; $layout = 'customer'; $page_scripts = ['booking.js'];
include APP_PATH . '/includes/header.php';
page_head('Create Reservation', 'Seven guided steps. Your request stays pending until our team confirms it.', '<button type="button" class="btn btn-outline-royal" id="startNewBtn"><i class="bi bi-arrow-counterclockwise"></i> Start new</button>');
foreach ($errors as $er): ?><div class="alert alert-danger alert-dismissible fade show" role="alert"><?= e($er) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div><?php endforeach; ?>
<div class="row g-4" id="reservationWorkspace">
<div class="col-xl-8">
  <div class="wizard-nav mb-3"><div class="d-flex flex-wrap gap-3" id="stepPills">
    <?php foreach (['Banquet', 'Event', 'Your details', 'Services', 'Convenience', 'Review cost', 'Submit'] as $i => $l): ?><div class="step-pill" data-pill="<?= $i + 1 ?>"><span class="dot"><?= $i + 1 ?></span><span class="d-none d-md-inline"><?= $l ?></span></div><?php endforeach; ?>
  </div></div>

  <form method="post" id="reserveForm" novalidate data-once data-user-id="<?= (int)$user['id'] ?>" data-clear-draft="<?= $clearReservationDraft ? '1' : '0' ?>" data-event-types="<?= e(json_encode($typeMap)) ?>" data-default-hours="<?= (int)DEFAULT_EVENT_HOURS ?>">
    <?= csrf_field() ?>
    <!-- Step 1 -->
    <section class="wizard-step card p-4" data-step="1"><h2 class="h5 font-display">Step 1: Select banquet</h2>
      <div class="row g-3">
        <?php foreach ($banquets as $b): ?>
          <div class="col-md-6"><input type="radio" class="btn-check choice-input d-none" name="banquet_id" id="bq<?= $b['id'] ?>" value="<?= $b['id'] ?>" data-capacity="<?= $b['capacity'] ?>" data-min="<?= $b['min_guests'] ?>" <?= $sel_banquet === (int)$b['id'] ? 'checked' : '' ?>>
            <label class="choice-card" for="bq<?= $b['id'] ?>"><div class="d-flex gap-3"><img src="<?= e($b['cover']) ?>" alt="" style="width:92px;height:70px;object-fit:cover;border-radius:10px">
              <div><strong><?= e($b['name']) ?></strong><div class="small text-muted"><?= e($b['city']) ?> &middot; up to <?= (int)$b['capacity'] ?> guests</div><div class="small price"><?= money($b['base_price']) ?></div></div></div></label></div>
        <?php endforeach; ?>
      </div></section>
    <!-- Step 2 -->
    <section class="wizard-step card p-4 d-none" data-step="2"><h2 class="h5 font-display">Step 2: Event information</h2>
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="category_id">Event type</label><select class="form-select" id="category_id" name="category_id" required><option value="">Select type</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= (int)old('category_id') === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select><div class="form-text" id="typeHint"></div></div>
        <div class="col-md-6"><label class="form-label" for="event_date">Event date</label><input type="date" class="form-control" id="event_date" name="event_date" min="<?= date('Y-m-d', strtotime('+' . (int)setting('min_notice_days', 2) . ' days')) ?>" value="<?= e(old('event_date')) ?>" required></div>
        <div class="col-md-4"><label class="form-label" for="start">Start time</label><input type="time" class="form-control" id="start" name="start" value="<?= e(old('start', DEFAULT_EVENT_START)) ?>" required></div>
        <div class="col-md-4"><label class="form-label" for="end">End time</label><input type="time" class="form-control" id="end" name="end" value="<?= e(old('end', default_event_end())) ?>" required></div>
        <div class="col-md-4"><label class="form-label" for="guests">Expected guests</label><input type="number" class="form-control" id="guests" name="guests" min="1" max="5000" value="<?= e(old('guests')) ?>" required><div class="form-text" id="capHint"></div></div>
        <div class="col-12"><div id="availBox" class="small" aria-live="polite"></div></div>
      </div></section>
    <!-- Step 3 -->
    <section class="wizard-step card p-4 d-none" data-step="3"><h2 class="h5 font-display">Step 3: Your information</h2>
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="customer_name">Full name</label><input class="form-control" id="customer_name" name="customer_name" value="<?= e(old('customer_name', $user['full_name'])) ?>" required maxlength="100"></div>
        <div class="col-md-6"><label class="form-label" for="customer_phone">Phone</label><input type="tel" class="form-control" id="customer_phone" name="customer_phone" value="<?= e(old('customer_phone', $user['phone'])) ?>" required pattern="\+?[0-9][0-9\s\-]{8,16}"></div>
        <div class="col-12"><label class="form-label" for="customer_email">Email</label><input type="email" class="form-control" id="customer_email" name="customer_email" value="<?= e(old('customer_email', $user['email'])) ?>" required></div>
        <div class="col-12"><label class="form-label" for="special_requirements">Special requirements (optional)</label><textarea class="form-control" id="special_requirements" name="special_requirements" rows="3" maxlength="1500"><?= e(old('special_requirements')) ?></textarea></div>
      </div></section>
    <!-- Step 4 -->
    <section class="wizard-step card p-4 d-none" data-step="4"><h2 class="h5 font-display">Step 4: Select services</h2>
      <h3 class="h6">Start from a package (optional)</h3>
      <div class="row g-2 mb-3">
        <div class="col-md-6"><input type="radio" class="choice-input d-none pkg" name="package_id" id="pk0" value="0" data-services="" <?= $sel_package ? '' : 'checked' ?>><label class="choice-card" for="pk0"><strong>No package</strong><div class="small text-muted">Pick individual services below</div></label></div>
        <?php foreach ($packages as $p): ?><div class="col-md-6"><input type="radio" class="choice-input d-none pkg" name="package_id" id="pk<?= $p['id'] ?>" value="<?= $p['id'] ?>" data-services="<?= e(implode(',', $p['service_ids'])) ?>" <?= $sel_package === (int)$p['id'] ? 'checked' : '' ?>>
          <label class="choice-card" for="pk<?= $p['id'] ?>"><strong><?= e($p['name']) ?></strong><div class="small text-muted">Up to <?= (int)$p['guests_included'] ?> guests</div><div class="small price"><?= money($p['price']) ?></div></label></div><?php endforeach; ?>
      </div>
      <p class="small text-muted">Services included in a package are marked and are not charged twice.</p>
      <?php foreach ($svcCats as $c): $list = array_filter($services, fn($s) => (int)$s['category_id'] === (int)$c['id']); if (!$list) continue; ?>
        <?php $single = category_is_single($c); ?>
        <h3 class="h6 mt-3"><i class="bi <?= e($c['icon']) ?> text-gold"></i> <?= e($c['name']) ?><?php if ($single): ?> <span class="badge bg-light text-muted fw-normal ms-1">Choose one</span><?php endif; ?></h3>
        <?php foreach ($list as $s): ?>
          <div class="svc-row" data-row="<?= $s['id'] ?>">
            <input class="form-check-input svc-check" type="checkbox" id="s<?= $s['id'] ?>" data-id="<?= $s['id'] ?>" data-type="<?= $s['pricing_type'] ?>"<?= $single ? ' data-group="' . (int)$c['id'] . '"' : '' ?>>
            <label for="s<?= $s['id'] ?>" class="flex-grow-1 mb-0"><strong class="small"><?= e($s['name']) ?></strong><div class="small text-muted"><?= e($s['description']) ?></div></label>
            <div class="text-end small"><?= e(service_price_label($s)) ?><?php if ($s['pricing_type'] === 'per_unit'): ?><input type="number" min="1" max="500" value="1" class="form-control form-control-sm mt-1 svc-qty" style="width:80px" aria-label="Quantity"><?php endif; ?></div>
          </div>
        <?php endforeach; endforeach; ?>
    </section>
    <!-- Step 5 -->
    <section class="wizard-step card p-4 d-none" data-step="5"><h2 class="h5 font-display">Step 5: Convenience services</h2>
      <p class="small text-muted">Quotation-based services are priced by our team after you submit. Availability depends on the service arrangement.</p>
      <?php foreach ($convs as $c): ?>
        <div class="svc-row"><input class="form-check-input conv-check" type="checkbox" id="c<?= $c['id'] ?>" data-id="<?= $c['id'] ?>">
          <label for="c<?= $c['id'] ?>" class="flex-grow-1 mb-0"><i class="bi <?= e($c['icon']) ?> text-gold"></i> <strong class="small"><?= e($c['name']) ?></strong><div class="small text-muted"><?= e($c['description']) ?></div></label>
          <div class="text-end small"><?= $c['pricing_type'] === 'quotation' ? '<span class="badge bg-info text-dark">Quotation</span>' : money($c['price']) . ' / ' . e($c['unit_label']) ?>
            <input type="number" min="1" max="2000" value="1" class="form-control form-control-sm mt-1 conv-qty" style="width:80px" aria-label="Quantity"></div></div>
      <?php endforeach; ?></section>
    <!-- Step 6 -->
    <section class="wizard-step card p-4 d-none" data-step="6"><h2 class="h5 font-display">Step 6: Review cost</h2><div id="costReview"><p class="text-muted">Calculating...</p></div></section>
    <!-- Step 7 -->
    <section class="wizard-step card p-4 d-none" data-step="7"><h2 class="h5 font-display">Step 7: Submit reservation</h2>
      <div id="finalSummary" class="mb-3"></div>
      <div class="alert alert-info small">Submitting sends a <strong>request</strong>. Your date is secured only after our team confirms it. The server recalculates the price from our price list before saving.</div>
      <p class="small"><strong>Cancellation:</strong> <?= e(setting('cancellation_policy')) ?></p>
      <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="agree" name="agree" value="1" required><label class="form-check-label" for="agree">I accept the <a href="<?= url('terms') ?>" target="_blank">terms &amp; conditions</a>.</label></div>
      <button class="btn btn-royal btn-lg" type="submit" id="submitBtn"><i class="bi bi-send"></i> Submit reservation request</button>
    </section>
    <div id="hiddenSel"></div>
    <div class="d-flex justify-content-between mt-3">
      <button type="button" class="btn btn-outline-royal" id="prevBtn">Back</button>
      <button type="button" class="btn btn-royal" id="nextBtn">Next</button>
    </div>
  </form>
</div>
<div class="col-xl-4"><div class="card sticky-summary"><div class="card-header">Live cost estimate</div><div class="card-body" id="costBox"><p class="text-muted small mb-0">Choose a banquet and enter your event details to see the estimate.</p></div></div></div>
</div>
<?php include APP_PATH . '/includes/footer.php';
