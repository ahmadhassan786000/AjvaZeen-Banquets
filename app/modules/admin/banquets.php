<?php
require APP_PATH . '/middleware/admin-auth.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)post('id'); $action = post('action');
    $b = db_row("SELECT * FROM banquets WHERE id = ?", [$id]);
    if ($b) {
        if ($action === 'toggle') {
            $new = $b['status'] === 'active' ? 'inactive' : 'active';
            db_exec("UPDATE banquets SET status = ? WHERE id = ?", [$new, $id]); flash('success', 'Banquet is now ' . $new . '.');
        } elseif ($action === 'delete') {
            if (db_val("SELECT COUNT(*) FROM bookings WHERE banquet_id = ?", [$id]) > 0) {
                db_exec("UPDATE banquets SET status = 'archived' WHERE id = ?", [$id]);
                flash('warning', 'This banquet has booking history, so it was archived instead of deleted.');
            } else {
                foreach (banquet_images($id) as $im) if (str_starts_with($im['image_path'], 'uploads/')) delete_upload($im['image_path']);
                db_exec("DELETE FROM banquets WHERE id = ?", [$id]); flash('success', 'Banquet deleted.');
            }
        }
    }
    redirect('admin/banquets');
}
$q = get('q'); $st = get('status');
$where = ['1=1']; $params = [];
if ($q !== '') { $where[] = '(name LIKE ? OR city LIKE ?)'; array_push($params, "%$q%", "%$q%"); }
if (in_array($st, ['active', 'inactive', 'archived'], true)) { $where[] = 'status = ?'; $params[] = $st; }
$rows = db_all("SELECT * FROM banquets WHERE " . implode(' AND ', $where) . " ORDER BY FIELD(status,'active','inactive','archived'), name", $params);
$page_title = 'Banquet Management'; $layout = 'admin';
include APP_PATH . '/includes/header.php';
page_head('Banquet Management', 'Add, edit and control banquet halls', '<a class="btn btn-royal" href="' . url('admin/banquet-form') . '"><i class="bi bi-plus-lg"></i> Add banquet</a>');
?>
<form class="row g-2 mb-3"><div class="col-md-5"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search name or city"></div><div class="col-md-3"><select class="form-select" name="status"><option value="">All statuses</option><?php foreach (['active', 'inactive', 'archived'] as $s): ?><option value="<?= $s ?>" <?= $st === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div><div class="col-md-2"><button class="btn btn-royal w-100">Filter</button></div></form>
<div class="card"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>#</th><th>Image</th><th>Name</th><th>City</th><th>Capacity</th><th>Price</th><th>Status</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($rows as $b): ?><tr><td><?= $b['id'] ?></td><td><img class="thumb" src="<?= e(banquet_cover($b['id'])) ?>" alt=""></td><td><strong><?= e($b['name']) ?></strong><?= $b['is_featured'] ? ' <i class="bi bi-star-fill text-gold" title="Featured"></i>' : '' ?></td><td><?= e($b['city']) ?></td><td><?= (int)$b['capacity'] ?></td><td><?= money($b['base_price']) ?></td><td><?= status_badge($b['status']) ?></td>
    <td class="text-nowrap"><a class="btn btn-sm btn-light" title="View public page" target="_blank" href="<?= url('banquet/' . $b['id']) ?>"><i class="bi bi-eye"></i></a>
      <a class="btn btn-sm btn-primary" title="Edit" href="<?= url('admin/banquet-form?id=' . $b['id']) ?>"><i class="bi bi-pencil"></i></a>
      <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $b['id'] ?>"><input type="hidden" name="action" value="toggle"><button class="btn btn-sm btn-outline-secondary" title="Activate / deactivate"><i class="bi bi-toggle-<?= $b['status'] === 'active' ? 'on' : 'off' ?>"></i></button></form>
      <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $b['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-danger" title="Delete" data-confirm="Delete this banquet? Banquets with booking history are archived instead."><i class="bi bi-trash"></i></button></form></td></tr><?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="8" class="text-muted p-4">No banquets found.</td></tr><?php endif; ?></tbody></table></div></div>
<?php include APP_PATH . '/includes/footer.php';
