<?php
require APP_PATH . '/middleware/auth.php';
$user = current_user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $bid = (int)post('booking_id'); $rating = (int)post('rating'); $review = post('review');
    $bk = db_row("SELECT id, banquet_id, reference FROM bookings WHERE id = ? AND user_id = ? AND status = 'completed'", [$bid, $user['id']]);   // only own, completed bookings
    $errs = clean_errors([v_int($rating, 'Rating', 1, 5), v_text($review, 'Review', 10, 2000)]);
    if (!$bk) $errs[] = 'Only completed bookings can be reviewed.';
    elseif (db_val("SELECT COUNT(*) FROM feedback WHERE booking_id = ?", [$bid])) $errs[] = 'You have already reviewed this booking.';
    $img = null;
    if (!$errs && !empty($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        [$ok, $r] = save_upload($_FILES['image'], 'feedback'); if ($ok) $img = $r; else $errs[] = $r;
    }
    if ($errs) foreach ($errs as $er) flash('danger', $er);
    else {
        try {
            db_insert("INSERT INTO feedback (booking_id, user_id, banquet_id, rating, review, image, status) VALUES (?,?,?,?,?,?, 'pending')", [$bid, $user['id'], $bk['banquet_id'], $rating, $review, $img]);
            notify_admins('New review to moderate', $user['full_name'] . ' rated ' . $rating . '/5 for ' . $bk['reference'], 'admin/feedback', 'info');
            flash('success', 'Thank you! Your review will appear publicly after approval.');
        } catch (mysqli_sql_exception $e) { flash('danger', 'You have already reviewed this booking.'); }
    }
    redirect('customer/feedback');
}
$eligible = db_all("SELECT b.id, b.reference, b.event_date, bq.name FROM bookings b JOIN banquets bq ON bq.id = b.banquet_id WHERE b.user_id = ? AND b.status = 'completed' AND NOT EXISTS (SELECT 1 FROM feedback f WHERE f.booking_id = b.id) ORDER BY b.event_date DESC", [$user['id']]);
$mine = db_all("SELECT f.*, b.reference, bq.name FROM feedback f JOIN bookings b ON b.id = f.booking_id JOIN banquets bq ON bq.id = f.banquet_id WHERE f.user_id = ? ORDER BY f.created_at DESC", [$user['id']]);
// Opened from My Bookings (?booking=ID): preselect that booking, or highlight its existing review
$focus = (int)get('booking'); $focusNote = ''; $focusReviewed = false;
if ($focus) {
    $fb = db_row("SELECT id, reference, status FROM bookings WHERE id = ? AND user_id = ?", [$focus, $user['id']]);   // own bookings only
    if (!$fb) $focus = 0;
    elseif (db_val("SELECT COUNT(*) FROM feedback WHERE booking_id = ?", [$focus])) { $focusReviewed = true; $focusNote = 'You have already reviewed booking ' . $fb['reference'] . '. Your review is highlighted below.'; }
    elseif ($fb['status'] !== 'completed') { $focus = 0; $focusNote = 'Booking ' . $fb['reference'] . ' can be reviewed after the event is completed.'; }
}
$page_title = 'Feedback & Reviews'; $layout = 'customer';
include APP_PATH . '/includes/header.php';
?>
<div class="row g-4 customer-sticky-layout">
  <div class="col-lg-5"><div class="customer-sticky-panel">
    <?php page_head('Feedback & Reviews', 'Share your experience after a completed event'); ?>
    <?php if ($focusNote): ?><div class="alert alert-info"><?= e($focusNote) ?></div><?php endif; ?>
    <div class="card customer-sticky-card"><div class="card-header">Write a review</div><div class="card-body">
    <?php if (!$eligible): ?><p class="text-muted mb-0">You have no completed bookings waiting for a review.</p>
    <?php else: ?><form method="post" enctype="multipart/form-data" class="needs-validation" novalidate data-once><?= csrf_field() ?>
      <div class="mb-3"><label class="form-label" for="booking_id">Booking</label><select class="form-select" id="booking_id" name="booking_id" required><?php foreach ($eligible as $b): ?><option value="<?= $b['id'] ?>" <?= (int)$b['id'] === $focus ? 'selected' : '' ?>><?= e($b['reference'] . ' - ' . $b['name'] . ' (' . $b['event_date'] . ')') ?></option><?php endforeach; ?></select></div>
      <div class="mb-3"><span class="form-label d-block" id="ratingLabel">Rating</span>
        <div class="star-rating" role="radiogroup" aria-labelledby="ratingLabel">
          <?php $ratingText = [1 => 'Poor', 2 => 'Fair', 3 => 'Good', 4 => 'Very good', 5 => 'Excellent']; for ($i = 5; $i >= 1; $i--): ?>
            <input type="radio" name="rating" id="star<?= $i ?>" value="<?= $i ?>" data-text="<?= $i ?> - <?= $ratingText[$i] ?>" data-error="Please choose a rating." required>
            <label for="star<?= $i ?>" title="<?= $i ?> - <?= $ratingText[$i] ?>"><i class="bi bi-star-fill" aria-hidden="true"></i><span class="visually-hidden"><?= $i ?> star<?= $i > 1 ? 's' : '' ?> - <?= $ratingText[$i] ?></span></label>
          <?php endfor; ?>
        </div>
       
      </div>
      <div class="mb-3"><label class="form-label" for="review">Review</label><textarea class="form-control" id="review" name="review" rows="4" minlength="10" maxlength="2000" required></textarea></div>
      <div class="mb-3"><label class="form-label" for="image">Photo (optional)</label><input type="file" class="form-control" id="image" name="image" accept=".jpg,.jpeg,.png,.webp"></div>
      <button class="btn btn-royal w-100" type="submit">Submit review</button></form><?php endif; ?></div></div>
  </div></div>
  <div class="col-lg-7 customer-sticky-content"><div class="card"><div class="card-header">My reviews</div><div class="card-body">
    <?php foreach ($mine as $f): ?><div class="border-bottom pb-3 mb-3 <?= $focusReviewed && (int)$f['booking_id'] === $focus ? 'review-highlight' : '' ?>" id="review-<?= (int)$f['booking_id'] ?>"><div class="d-flex justify-content-between"><strong><?= e($f['name']) ?></strong><?= status_badge($f['status']) ?></div><?= stars($f['rating']) ?><p class="mb-1 small"><?= nl2br(e($f['review'])) ?></p><small class="text-muted"><?= e($f['reference']) ?> &middot; <?= fmt_date($f['created_at']) ?></small></div><?php endforeach; ?>
    <?php if (!$mine): ?><p class="text-muted mb-0">No reviews yet.</p><?php endif; ?></div></div></div>
</div>
<script>
(function () {
  var text = document.getElementById('ratingText');
  document.querySelectorAll('.star-rating input').forEach(function (r) {
    r.addEventListener('change', function () { text.textContent = r.dataset.text; });
  });
  // Arrow keys follow what the eye sees: right / up = more stars, left / down = fewer (limited to 1-5)
  document.querySelectorAll('.star-rating').forEach(function (g) {
    g.addEventListener('keydown', function (e) {
      var d = { ArrowRight: 1, ArrowUp: 1, ArrowLeft: -1, ArrowDown: -1 }[e.key];
      if (!d) return;
      e.preventDefault();
      var c = g.querySelector('input:checked'), v = Math.min(5, Math.max(1, (c ? +c.value : 0) + d));
      var t = g.querySelector('input[value="' + v + '"]');
      t.checked = true; t.focus();
      t.dispatchEvent(new Event('input', { bubbles: true })); t.dispatchEvent(new Event('change', { bubbles: true }));
    });
  });
})();
</script>
<?php if ($focusReviewed): ?><script>var r = document.getElementById('review-<?= $focus ?>'); if (r) r.scrollIntoView({ behavior: 'smooth', block: 'center' });</script><?php endif; ?>
<?php include APP_PATH . '/includes/footer.php';
