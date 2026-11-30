<?php
$layout = 'admin'; $page_title = 'Banquet Management';
if (is_post()) {
    $id = (int)post('id'); $act = post('action');
    if ($act === 'toggle') { db_exec('UPDATE banquets SET is_active = 1 - is_active WHERE id=?', 'i', array($id)); flash('success', 'Banquet status updated.'); }
    elseif ($act === 'delete') {
        if (db_val('SELECT COUNT(*) FROM bookings WHERE banquet_id=?', 'i', array($id)) > 0) { db_exec('UPDATE banquets SET is_active=0 WHERE id=?', 'i', array($id)); flash('warning', 'This banquet has booking history, so it was deactivated instead of deleted.'); }
        else { foreach (db_all('SELECT image_path FROM banquet_images WHERE banquet_id=?', 'i', array($id)) as $im) delete_upload($im['image_path']); db_exec('DELETE FROM banquets WHERE id=?', 'i', array($id)); flash('success', 'Banquet deleted.'); }
    }
    redirect('admin/banquets');
}
$rows = db_all('SELECT b.*, (SELECT image_path FROM banquet_images WHERE banquet_id=b.id ORDER BY is_primary DESC, sort_order, id LIMIT 1) AS image, (SELECT COUNT(*) FROM bookings WHERE banquet_id=b.id) AS bk FROM banquets b ORDER BY b.id');
include APP_PATH . '/includes/header.php'; ?>
<div class="d-flex justify-content-between mb-3"><div class="text-muted"><?= count($rows) ?> banquets</div><a class="btn btn-royal" href="<?= e(url('admin/banquet-form')) ?>"><i class="bi bi-plus-lg"></i> Add Banquet</a></div>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>#</th><th>Image</th><th>Name</th><th>City</th><th>Capacity</th><th>Price</th><th>Bookings</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= (int)$r['id'] ?></td><td><img class="thumb-sm" src="<?= e(media($r['image'] ?: 'assets/images/backgrounds/hero.svg')) ?>" alt=""></td><td><?= e($r['name']) ?></td><td><?= e($r['city']) ?></td><td><?= (int)$r['capacity'] ?></td><td><?= money($r['base_price']) ?></td><td><?= (int)$r['bk'] ?></td><td><?= status_badge($r['is_active'] ? 'active' : 'inactive') ?></td>
<td class="table-actions text-nowrap"><a class="btn btn-sm btn-primary" title="Edit" href="<?= e(url('admin/banquet-form?id=' . (int)$r['id'])) ?>"><i class="bi bi-pencil"></i></a>
<form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button name="action" value="toggle" class="btn btn-sm btn-outline-secondary" title="Activate/Deactivate"><i class="bi bi-toggle-on"></i></button></form>
<form method="post" class="d-inline" data-confirm="<?= $r['bk'] ? 'This banquet has bookings and will be deactivated.' : 'This banquet will be permanently deleted.' ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-danger" title="Delete"><i class="bi bi-trash"></i></button></form></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php include APP_PATH . '/includes/footer.php'; ?>
