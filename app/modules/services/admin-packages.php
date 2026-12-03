<?php
$layout = 'admin'; $page_title = 'Package Management'; $err = array();
if (is_post()) {
    $act = post('action'); $id = (int)post('id');
    if ($act === 'save') {
        $name = post('name'); $disc = (float)post('discount_percent'); $guests = max(1, (int)post('default_guests'));
        $sv = parse_selection($_POST, 'svc', 'qty');
        if (mb_strlen($name) < 2) $err[] = 'Package name is required.'; if ($disc < 0 || $disc > 90) $err[] = 'Discount must be between 0 and 90%.'; if (!$sv) $err[] = 'Select at least one service.';
        if (!$err) {
            $cat = (int)post('event_category_id') ?: null;
            if ($id) db_exec('UPDATE service_packages SET name=?, description=?, event_category_id=?, default_guests=?, discount_percent=?, customizable=?, is_active=? WHERE id=?', 'ssiidiii', array($name, post('description'), $cat, $guests, $disc, post('customizable') ? 1 : 0, post('is_active') ? 1 : 0, $id));
            else $id = db_insert('INSERT INTO service_packages (name, description, event_category_id, default_guests, discount_percent, customizable, is_active) VALUES (?,?,?,?,?,?,?)', 'ssiidii', array($name, post('description'), $cat, $guests, $disc, post('customizable') ? 1 : 0, post('is_active') ? 1 : 0));
            db_exec('DELETE FROM package_services WHERE package_id=?', 'i', array($id));
            foreach ($sv as $sid => $q) db_exec('INSERT IGNORE INTO package_services (package_id, service_id, quantity) SELECT ?, id, ? FROM services WHERE id=?', 'iii', array($id, $q, $sid));
            flash('success', 'Package saved. Existing bookings keep their original prices.'); redirect('admin/packages');
        }
    } elseif ($act === 'toggle') { db_exec('UPDATE service_packages SET is_active = 1 - is_active WHERE id=?', 'i', array($id)); redirect('admin/packages');
    } elseif ($act === 'delete') { db_exec('DELETE FROM service_packages WHERE id=?', 'i', array($id)); flash('success', 'Package deleted (bookings keep their stored prices).'); redirect('admin/packages'); }
}
$editId = req_int('edit'); $p = $editId ? db_one('SELECT * FROM service_packages WHERE id=?', 'i', array($editId)) : null;
$sel = array(); if ($p) foreach (db_all('SELECT service_id, quantity FROM package_services WHERE package_id=?', 'i', array($p['id'])) as $r) $sel[(int)$r['service_id']] = (int)$r['quantity'];
$v = $p ?: array('id' => 0, 'name' => '', 'description' => '', 'event_category_id' => 0, 'default_guests' => 100, 'discount_percent' => 0, 'customizable' => 1, 'is_active' => 1);
$rows = db_all('SELECT p.*, c.name AS cat, (SELECT COUNT(*) FROM package_services WHERE package_id=p.id) AS n FROM service_packages p LEFT JOIN event_categories c ON c.id=p.event_category_id ORDER BY p.id');
include APP_PATH . '/includes/header.php'; foreach ($err as $x) echo '<div class="alert alert-danger alert-dismissible fade show py-2" role="alert">' . e($x) . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>'; ?>
<div class="row g-4"><div class="col-xl-5"><div class="card"><div class="card-body"><h5><?= $p ? 'Edit' : 'Create' ?> Package</h5><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
 <div class="mb-2"><input name="name" class="form-control" required placeholder="Package name" value="<?= e($v['name']) ?>"></div><div class="mb-2"><textarea name="description" rows="2" class="form-control" placeholder="Description"><?= e($v['description']) ?></textarea></div>
 <div class="row g-2 mb-2"><div class="col-md-4"><select name="event_category_id" class="form-select"><option value="0">Any event</option><?php foreach (db_all('SELECT * FROM event_categories') as $c) echo '<option value="' . (int)$c['id'] . '"' . selected($v['event_category_id'], $c['id']) . '>' . e($c['name']) . '</option>'; ?></select></div><div class="col-md-4"><input type="number" min="1" name="default_guests" class="form-control" value="<?= (int)$v['default_guests'] ?>" title="Default guests"></div><div class="col-md-4"><input type="number" step="0.01" min="0" max="90" name="discount_percent" class="form-control" value="<?= e($v['discount_percent']) ?>" title="Discount %"></div></div>
 <div class="form-check form-check-inline"><input type="checkbox" class="form-check-input" name="customizable" value="1" id="pc"<?= checked($v['customizable']) ?>><label for="pc" class="form-check-label">Customizable</label></div><div class="form-check form-check-inline mb-2"><input type="checkbox" class="form-check-input" name="is_active" value="1" id="pa"<?= checked($v['is_active']) ?>><label for="pa" class="form-check-label">Active</label></div>
 <div style="max-height:320px;overflow:auto" class="border rounded p-2 mb-3"><?= render_service_picker($sel) ?></div><button class="btn btn-royal">Save Package</button> <?php if ($p) echo '<a class="btn btn-light" href="' . e(url('admin/packages')) . '">Cancel</a>'; ?></form></div></div></div>
<div class="col-xl-7"><div class="card"><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Package</th><th>Event</th><th>Services</th><th>Discount</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= e($r['cat'] ?: 'Any') ?></td><td><?= (int)$r['n'] ?></td><td><?= e(rtrim(rtrim($r['discount_percent'], '0'), '.')) ?>%</td><td><?= status_badge($r['is_active'] ? 'active' : 'inactive') ?></td><td class="table-actions text-nowrap"><a class="btn btn-sm btn-primary" href="<?= e(url('admin/packages?edit=' . (int)$r['id'])) ?>"><i class="bi bi-pencil"></i></a>
 <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-secondary"><i class="bi bi-toggle-on"></i></button></form>
 <form method="post" class="d-inline" data-confirm="Delete this package?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button></form></td></tr><?php endforeach; ?></tbody></table></div></div></div></div>
<?php include APP_PATH . '/includes/footer.php'; ?>
