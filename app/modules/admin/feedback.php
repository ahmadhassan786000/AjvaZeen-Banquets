<?php
require APP_PATH . '/middleware/admin-auth.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $st = post('status');
    if (in_array($st, ['approved', 'hidden', 'pending'], true)) {
        $f = db_row("SELECT user_id FROM feedback WHERE id = ?", [(int)post('id')]);
        db_exec("UPDATE feedback SET status = ? WHERE id = ?", [$st, (int)post('id')]);
        if ($f && $st === 'approved') notify($f['user_id'], 'Review approved', 'Your review is now visible on the banquet page. Thank you!', 'customer/feedback', 'success');
        flash('success', 'Review ' . $st . '.');
    }
    redirect('admin/feedback' . (get('status') ? '?status=' . urlencode(get('status')) : ''));
}
$st = get('status');
$where = in_array($st, ['pending', 'approved', 'hidden'], true) ? 'WHERE f.status = ' . "'" . $st . "'" : '';
$rows = db_all("SELECT f.*, u.full_name, bq.name AS banquet, b.reference FROM feedback f JOIN users u ON u.id = f.user_id JOIN banquets bq ON bq.id = f.banquet_id JOIN bookings b ON b.id = f.booking_id $where ORDER BY FIELD(f.status,'pending','approved','hidden'), f.created_at DESC LIMIT 200");
$avg = db_row("SELECT AVG(rating) a, COUNT(*) c FROM feedback WHERE status = 'approved'");
$page_title = 'Feedback Management'; $layout = 'admin';
include APP_PATH . '/includes/header.php';
page_head('Feedback Management', 'Moderate customer reviews. Average approved rating: ' . ($avg['c'] ? number_format($avg['a'], 1) . ' / 5 (' . $avg['c'] . ' reviews)' : 'no approved reviews yet'));
?>
<div class="mb-3 d-flex gap-2"><?php foreach (['' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'hidden' => 'Hidden'] as $k => $l): ?><a class="btn btn-sm <?= $st === $k ? 'btn-royal' : 'btn-outline-royal' ?>" href="?status=<?= $k ?>"><?= $l ?></a><?php endforeach; ?></div>
<div class="row g-3"><?php foreach ($rows as $f): ?><div class="col-lg-6"><div class="card h-100"><div class="card-body"><div class="d-flex justify-content-between"><strong><?= e($f['full_name']) ?></strong><?= status_badge($f['status']) ?></div><div class="small text-muted"><?= e($f['banquet']) ?> &middot; <?= e($f['reference']) ?> &middot; <?= fmt_date($f['created_at']) ?></div><?= stars($f['rating']) ?><p class="mt-2"><?= nl2br(e($f['review'])) ?></p>
  <?php if ($f['image']): ?><img src="<?= e(upload_url($f['image'])) ?>" alt="Review photo" style="max-height:110px;border-radius:8px" class="mb-2"><?php endif; ?>
  <form method="post" class="d-flex gap-2"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $f['id'] ?>"><?php if ($f['status'] !== 'approved'): ?><button class="btn btn-sm btn-success" name="status" value="approved">Approve</button><?php endif; ?><?php if ($f['status'] !== 'hidden'): ?><button class="btn btn-sm btn-outline-secondary" name="status" value="hidden">Hide</button><?php endif; ?></form></div></div></div><?php endforeach; ?>
<?php if (!$rows): ?><div class="empty-state"><i class="bi bi-star"></i>No reviews here yet.</div><?php endif; ?></div>
<?php include APP_PATH . '/includes/footer.php';
