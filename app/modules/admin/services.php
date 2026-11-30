<?php
require APP_PATH . '/middleware/admin-auth.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action'); $sid = (int)post('id');
    if ($action === 'toggle') {
        db_exec("UPDATE services SET is_active = 1 - is_active WHERE id = ?", [$sid]); flash('success', 'Availability updated.');
    } elseif ($action === 'delete') {
        if (db_val("SELECT COUNT(*) FROM booking_services WHERE service_id = ?", [$sid]) > 0 || db_val("SELECT COUNT(*) FROM package_services WHERE service_id = ?", [$sid]) > 0) {
            db_exec("UPDATE services SET is_active = 0 WHERE id = ?", [$sid]); flash('warning', 'This service is used by bookings or packages, so it was deactivated instead of deleted.');
        } else { delete_upload(db_val("SELECT image FROM services WHERE id = ?", [$sid])); db_exec("DELETE FROM services WHERE id = ?", [$sid]); flash('success', 'Service deleted.'); }
    }
    redirect('admin/services');
}
$q = get('q'); $cat = (int)get('category'); $st = get('status');
$where = ['1=1']; $params = [];
if ($q !== '') { $where[] = '(s.name LIKE ? OR s.description LIKE ?)'; array_push($params, "%$q%", "%$q%"); }
if ($cat) { $where[] = 's.category_id = ?'; $params[] = $cat; }
if ($st === 'active') $where[] = 's.is_active = 1'; elseif ($st === 'inactive') $where[] = 's.is_active = 0';
$cats = db_all("SELECT * FROM service_categories ORDER BY sort_order, name");
$services = db_all("SELECT s.*, c.name AS category FROM services s JOIN service_categories c ON c.id = s.category_id WHERE " . implode(' AND ', $where) . " ORDER BY c.sort_order, s.name", $params);
$page_title = 'Service Management'; $layout = 'admin';
include APP_PATH . '/includes/header.php';
page_head('Service Management', 'Add, edit and price the services customers can book',
    '<a class="btn btn-outline-royal me-2" href="' . url('admin/categories') . '"><i class="bi bi-tags"></i> Categories</a><a class="btn btn-royal" href="' . url('admin/service-form') . '"><i class="bi bi-plus-lg"></i> Add service</a>');
?>
<form class="row g-2 mb-3"><div class="col-md-5"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search service name or description"></div>
  <div class="col-md-3"><select class="form-select" name="category"><option value="">All categories</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><select class="form-select" name="status"><option value="">All statuses</option><option value="active" <?= $st === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $st === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
  <div class="col-md-2"><button class="btn btn-royal w-100">Filter</button></div></form>
<div class="card"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>#</th><th>Image</th><th>Service</th><th>Category</th><th>Pricing</th><th>Status</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($services as $s): ?><tr><td><?= $s['id'] ?></td>
    <td><?php if ($s['image']): ?><img class="thumb" src="<?= e(upload_url($s['image'])) ?>" alt=""><?php else: ?><span class="thumb d-inline-flex align-items-center justify-content-center bg-light text-muted"><i class="bi bi-image"></i></span><?php endif; ?></td>
    <td><strong><?= e($s['name']) ?></strong><br><small class="text-muted"><?= e(mb_strimwidth((string)$s['description'], 0, 70, '...')) ?></small></td><td><?= e($s['category']) ?></td><td><?= e(service_price_label($s)) ?></td><td><?= status_badge($s['is_active'] ? 'active' : 'inactive') ?></td>
    <td class="text-nowrap"><a class="btn btn-sm btn-primary" title="Edit" href="<?= url('admin/service-form?id=' . $s['id']) ?>"><i class="bi bi-pencil"></i></a>
      <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="btn btn-sm btn-outline-secondary" title="Activate / deactivate"><i class="bi bi-toggle-<?= $s['is_active'] ? 'on' : 'off' ?>"></i></button></form>
      <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="btn btn-sm btn-danger" title="Delete" data-confirm="Delete this service? If it is used by bookings or packages it will only be deactivated."><i class="bi bi-trash"></i></button></form></td></tr><?php endforeach; ?>
  <?php if (!$services): ?><tr><td colspan="7" class="text-muted p-4">No services found.</td></tr><?php endif; ?></tbody></table></div></div>
<?php include APP_PATH . '/includes/footer.php';
