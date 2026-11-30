<?php
require APP_PATH . '/middleware/admin-auth.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action'); $id = (int)post('id');
    if ($action === 'toggle') { db_exec("UPDATE service_packages SET is_active = 1 - is_active WHERE id = ?", [$id]); flash('success', 'Package status updated.'); }
    elseif ($action === 'delete') {
        db_exec("UPDATE bookings SET package_id = NULL WHERE package_id = ?", [$id]);   // package_name + price stay on the booking
        db_exec("DELETE FROM service_packages WHERE id = ?", [$id]); flash('success', 'Package deleted. Historical bookings keep their package name and price.');
    }
    redirect('admin/packages');
}
$q = get('q'); $st = get('status');
$where = ['1=1']; $params = [];
if ($q !== '') { $where[] = '(p.name LIKE ? OR p.description LIKE ?)'; array_push($params, "%$q%", "%$q%"); }
if ($st === 'active') $where[] = 'p.is_active = 1'; elseif ($st === 'inactive') $where[] = 'p.is_active = 0';
$pkgs = db_all("SELECT p.*, c.name AS category, (SELECT COUNT(*) FROM package_services ps WHERE ps.package_id = p.id) AS n FROM service_packages p LEFT JOIN event_categories c ON c.id = p.event_category_id WHERE " . implode(' AND ', $where) . " ORDER BY p.price", $params);
$page_title = 'Package Management'; $layout = 'admin';
include APP_PATH . '/includes/header.php';
page_head('Package Management', 'Create and control predefined event packages', '<a class="btn btn-royal" href="' . url('admin/package-form') . '"><i class="bi bi-plus-lg"></i> Add package</a>');
?>
<form class="row g-2 mb-3"><div class="col-md-5"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search package name or description"></div>
  <div class="col-md-3"><select class="form-select" name="status"><option value="">All statuses</option><option value="active" <?= $st === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $st === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
  <div class="col-md-2"><button class="btn btn-royal w-100">Filter</button></div></form>
<div class="card"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>#</th><th>Package</th><th>Event type</th><th>Price</th><th>Services</th><th>Status</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($pkgs as $p): ?><tr><td><?= $p['id'] ?></td><td><strong><?= e($p['name']) ?></strong><br><small class="text-muted"><?= e(mb_strimwidth((string)$p['description'], 0, 70, '...')) ?></small></td><td><?= e($p['category'] ?: 'Any') ?></td><td><?= money($p['price']) ?><br><small class="text-muted"><?= (int)$p['guests_included'] ?> guests</small></td><td><?= (int)$p['n'] ?></td><td><?= status_badge($p['is_active'] ? 'active' : 'inactive') ?></td>
    <td class="text-nowrap"><a class="btn btn-sm btn-primary" title="Edit" href="<?= url('admin/package-form?id=' . $p['id']) ?>"><i class="bi bi-pencil"></i></a>
      <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn btn-sm btn-outline-secondary" title="Activate / deactivate"><i class="bi bi-toggle-<?= $p['is_active'] ? 'on' : 'off' ?>"></i></button></form>
      <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn btn-sm btn-danger" title="Delete" data-confirm="Delete this package? Past bookings keep their package name and price."><i class="bi bi-trash"></i></button></form></td></tr><?php endforeach; ?>
  <?php if (!$pkgs): ?><tr><td colspan="7" class="text-muted p-4">No packages found.</td></tr><?php endif; ?></tbody></table></div></div>
<?php include APP_PATH . '/includes/footer.php';
