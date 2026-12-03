<?php
require APP_PATH . '/middleware/auth.php';
$user = current_user();
$status = get('status');
$where = "b.user_id = ?"; $params = [$user['id']];
if (in_array($status, BOOKING_STATUSES, true)) { $where .= " AND b.status = ?"; $params[] = $status; }
$bookings = db_all("SELECT b.*, bq.name AS banquet_name FROM bookings b JOIN banquets bq ON bq.id = b.banquet_id WHERE $where ORDER BY b.created_at DESC", $params);
$reviewed = array_flip(array_column(db_all("SELECT booking_id FROM feedback WHERE user_id = ?", [$user['id']]), 'booking_id'));   // bookings that already have a review
$page_title = 'My Bookings'; $layout = 'customer';
include APP_PATH . '/includes/header.php';
page_head('My Bookings', 'All your reservations in one place', '<a class="btn btn-royal" href="' . url('customer/reserve') . '"><i class="bi bi-calendar-plus"></i> New reservation</a>');
?>
<div class="mb-3 d-flex flex-wrap gap-2">
  <a class="btn btn-sm <?= $status === '' ? 'btn-royal' : 'btn-outline-royal' ?>" href="?">All</a>
  <?php foreach (BOOKING_STATUSES as $s): ?><a class="btn btn-sm <?= $status === $s ? 'btn-royal' : 'btn-outline-royal' ?>" href="?status=<?= $s ?>"><?= ucfirst($s) ?></a><?php endforeach; ?>
</div>
<div class="card"><div class="table-responsive"><table class="table mb-0">
  <thead><tr><th>Reference</th><th>Banquet</th><th>Event</th><th>Date &amp; time</th><th>Guests</th><th>Estimated total</th><th>Advance</th><th>Balance</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($bookings as $b): $paid = booking_amount_paid($b['id']); ?>
    <tr><td><strong><?= e($b['reference']) ?></strong></td><td><?= e($b['banquet_name']) ?></td>
      <td><?= e(db_val("SELECT name FROM event_categories WHERE id = ?", [(int)$b['category_id']]) ?: '-') ?></td>
      <td><?= fmt_date($b['event_date']) ?><br><small class="text-muted"><?= fmt_time($b['start_time']) ?> - <?= fmt_time($b['end_time']) ?></small></td>
      <td><?= (int)$b['guests'] ?></td><td><?= money(booking_payable_total($b)) ?><?= $b['confirmed_amount'] === null ? '<br><small class="text-muted">estimate</small>' : '<br><small class="text-success">confirmed</small>' ?></td>
      <td><?= money($b['advance_required']) ?></td><td><?= money(booking_balance($b)) ?></td><td><?= status_badge($b['status']) ?></td>
      <td class="text-nowrap"><a class="btn btn-sm btn-outline-royal" href="<?= url('customer/booking/' . $b['id']) ?>">View</a>
        <a class="btn btn-sm btn-light" title="Payments" href="<?= url('customer/payments?booking=' . $b['id']) ?>"><i class="bi bi-credit-card"></i></a>
        <?php if ($b['status'] === 'completed'): $done = isset($reviewed[$b['id']]); ?><a class="btn btn-sm btn-light" title="<?= $done ? 'View your review' : 'Write a review' ?>" aria-label="<?= $done ? 'View your review' : 'Write a review' ?>" href="<?= url('customer/feedback?booking=' . $b['id']) ?>"><i class="bi <?= $done ? 'bi-star-fill' : 'bi-star' ?>" style="color:var(--az-gold)"></i></a><?php endif; ?>
        <a class="btn btn-sm btn-light" title="Booking summary" target="_blank" href="<?= url('customer/booking/' . $b['id'] . '/print') ?>"><i class="bi bi-download"></i></a></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
  <?php if (!$bookings): ?><div class="empty-state"><i class="bi bi-calendar-x"></i>No bookings yet. <a href="<?= url('customer/reserve') ?>">Create your first reservation</a>.</div><?php endif; ?>
</div>
<?php include APP_PATH . '/includes/footer.php';
