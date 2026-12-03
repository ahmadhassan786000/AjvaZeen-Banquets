<?php
$layout = 'admin'; $page_title = 'Service Management'; $err = array();
if (is_post()) {
    $act = post('action');
    if ($act === 'save_service') {
        $id = (int)post('id'); $d = array('cat' => (int)post('category_id'), 'name' => post('name'), 'desc' => post('description'), 'details' => post('details'), 'price' => round((float)post('price'), 2), 'type' => post('price_type'), 'unit' => post('unit_label'), 'active' => post('is_active') ? 1 : 0);
        if (!db_one('SELECT id FROM service_categories WHERE id=?', 'i', array($d['cat']))) $err[] = 'Choose a category.';
        if (mb_strlen($d['name']) < 2) $err[] = 'Service name is required.';
        if ($d['price'] < 0) $err[] = 'Price cannot be negative.';
        if (!in_array($d['type'], array('fixed', 'per_guest', 'per_unit'))) $err[] = 'Choose a price type.';
        list($ok, $img) = upload_file(isset($_FILES['image']) ? $_FILES['image'] : null, 'banquets'); if ($ok === false) $err[] = $img;
        if (!$err) {
            if ($id) { db_exec('UPDATE services SET category_id=?, name=?, description=?, details=?, price=?, price_type=?, unit_label=?, is_active=? WHERE id=?', 'isssdssii', array($d['cat'], $d['name'], $d['desc'], $d['details'], $d['price'], $d['type'], $d['unit'], $d['active'], $id)); if ($ok === true) db_exec('UPDATE services SET image_path=? WHERE id=?', 'si', array($img, $id)); }
            else db_insert('INSERT INTO services (category_id, name, description, details, price, price_type, unit_label, is_active, image_path) VALUES (?,?,?,?,?,?,?,?,?)', 'isssdssis', array($d['cat'], $d['name'], $d['desc'], $d['details'], $d['price'], $d['type'], $d['unit'], $d['active'], $ok === true ? $img : null));
            flash('success', 'Service saved. New prices apply to new bookings only; existing bookings keep their stored prices.'); redirect('admin/services');
        }
    } elseif ($act === 'toggle_service') { db_exec('UPDATE services SET is_active = 1 - is_active WHERE id=?', 'i', array((int)post('id'))); redirect('admin/services');
    } elseif ($act === 'delete_service') {
        $id = (int)post('id');
        if (db_val('SELECT COUNT(*) FROM booking_services WHERE service_id=?', 'i', array($id)) > 0) { db_exec('UPDATE services SET is_active=0 WHERE id=?', 'i', array($id)); flash('warning', 'Service is used in past bookings, so it was deactivated instead.'); }
        else { db_exec('DELETE FROM services WHERE id=?', 'i', array($id)); flash('success', 'Service deleted.'); }
        redirect('admin/services');
    } elseif ($act === 'save_category') {
        $id = (int)post('id'); $name = post('name'); list($ok, $img) = upload_file(isset($_FILES['image']) ? $_FILES['image'] : null, 'banquets');
        if (mb_strlen($name) < 2) $err[] = 'Category name required.'; if ($ok === false) $err[] = $img;
        if (!$err) {
            try {
                if ($id) { db_exec('UPDATE service_categories SET name=?, description=?, sort_order=?, is_active=? WHERE id=?', 'ssiii', array($name, post('description'), (int)post('sort_order'), post('is_active') ? 1 : 0, $id)); if ($ok === true) db_exec('UPDATE service_categories SET image_path=? WHERE id=?', 'si', array($img, $id)); }
                else db_insert('INSERT INTO service_categories (name, description, sort_order, is_active, image_path) VALUES (?,?,?,?,?)', 'ssiis', array($name, post('description'), (int)post('sort_order'), 1, $ok === true ? $img : null));
                flash('success', 'Category saved.'); redirect('admin/services');
            } catch (mysqli_sql_exception $ex) { $err[] = 'A category with that name already exists.'; }
        }
    }
}
$cats = db_all('SELECT * FROM service_categories ORDER BY sort_order, id');
$edit = req_int('edit') ? db_one('SELECT * FROM services WHERE id=?', 'i', array(req_int('edit'))) : null;
$ecat = req_int('ecat') ? db_one('SELECT * FROM service_categories WHERE id=?', 'i', array(req_int('ecat'))) : null;
$rows = db_all('SELECT s.*, c.name AS cat FROM services s JOIN service_categories c ON c.id=s.category_id ORDER BY c.sort_order, s.id');
$s = $edit ?: array('id' => 0, 'category_id' => 0, 'name' => '', 'description' => '', 'details' => '', 'price' => 0, 'price_type' => 'fixed', 'unit_label' => '', 'is_active' => 1);
include APP_PATH . '/includes/header.php'; foreach ($err as $x) echo '<div class="alert alert-danger alert-dismissible fade show py-2" role="alert">' . e($x) . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>'; ?>
<div class="row g-4"><div class="col-xl-4"><div class="card mb-4"><div class="card-body"><h5><?= $edit ? 'Edit' : 'Add' ?> Service</h5><form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="save_service"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
 <div class="mb-2"><label class="form-label small">Category</label><select name="category_id" class="form-select" required><?php foreach ($cats as $c) echo '<option value="' . (int)$c['id'] . '"' . selected($s['category_id'], $c['id']) . '>' . e($c['name']) . '</option>'; ?></select></div>
 <div class="mb-2"><input name="name" class="form-control" placeholder="Name" required value="<?= e($s['name']) ?>"></div><div class="mb-2"><input name="description" class="form-control" placeholder="Short description" value="<?= e($s['description']) ?>"></div><div class="mb-2"><textarea name="details" rows="2" class="form-control" placeholder="Service details"><?= e($s['details']) ?></textarea></div>
 <div class="row g-2 mb-2"><div class="col-5"><input type="number" step="0.01" min="0" name="price" class="form-control" required value="<?= e($s['price']) ?>"></div><div class="col-4"><select name="price_type" class="form-select"><?php foreach (array('fixed' => 'Fixed', 'per_guest' => 'Per guest', 'per_unit' => 'Per unit') as $k => $l) echo '<option value="' . $k . '"' . selected($s['price_type'], $k) . '>' . $l . '</option>'; ?></select></div><div class="col-3"><input name="unit_label" class="form-control" placeholder="unit" value="<?= e($s['unit_label']) ?>"></div></div>
 <div class="mb-2"><input type="file" name="image" accept="image/*" class="form-control"></div><div class="form-check mb-3"><input type="checkbox" class="form-check-input" name="is_active" value="1" id="sa"<?= checked($s['is_active']) ?>><label for="sa" class="form-check-label">Available</label></div><button class="btn btn-royal">Save</button> <?php if ($edit) echo '<a class="btn btn-light" href="' . e(url('admin/services')) . '">Cancel</a>'; ?></form></div></div>
 <div class="card"><div class="card-body"><h5><?= $ecat ? 'Edit' : 'Add' ?> Category</h5><form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="save_category"><input type="hidden" name="id" value="<?= $ecat ? (int)$ecat['id'] : 0 ?>">
 <div class="mb-2"><input name="name" class="form-control" required placeholder="Category name" value="<?= e($ecat ? $ecat['name'] : '') ?>"></div><div class="mb-2"><input name="description" class="form-control" placeholder="Description" value="<?= e($ecat ? $ecat['description'] : '') ?>"></div>
 <div class="row g-2 mb-2"><div class="col-4"><input type="number" name="sort_order" class="form-control" placeholder="Order" value="<?= (int)($ecat ? $ecat['sort_order'] : 0) ?>"></div><div class="col-8"><input type="file" name="image" accept="image/*" class="form-control"></div></div>
 <?php if ($ecat): ?><div class="form-check mb-2"><input type="checkbox" class="form-check-input" name="is_active" value="1" id="ca"<?= checked($ecat['is_active']) ?>><label for="ca" class="form-check-label">Active</label></div><?php endif; ?><button class="btn btn-outline-royal">Save Category</button></form>
 <hr><?php foreach ($cats as $c) echo '<a class="chip text-decoration-none" href="' . e(url('admin/services?ecat=' . (int)$c['id'])) . '">' . e($c['name']) . ($c['is_active'] ? '' : ' (inactive)') . '</a>'; ?></div></div></div>
<div class="col-xl-8"><div class="card"><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Category</th><th>Service</th><th>Price</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['cat']) ?></td><td><?= e($r['name']) ?></td><td><?= e(price_label($r['price'], $r['price_type'], $r['unit_label'])) ?></td><td><?= status_badge($r['is_active'] ? 'active' : 'inactive') ?></td><td class="table-actions text-nowrap"><a class="btn btn-sm btn-primary" href="<?= e(url('admin/services?edit=' . (int)$r['id'])) ?>"><i class="bi bi-pencil"></i></a>
<form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_service"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-secondary"><i class="bi bi-toggle-on"></i></button></form>
<form method="post" class="d-inline" data-confirm="Delete (or deactivate if used) this service?"><?= csrf_field() ?><input type="hidden" name="action" value="delete_service"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button></form></td></tr><?php endforeach; ?></tbody></table></div></div></div></div>
<?php include APP_PATH . '/includes/footer.php'; ?>
