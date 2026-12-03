<?php
$layout = 'admin'; $page_title = 'Convenience Services'; $err = array();
if (is_post()) {
    $act = post('action'); $id = (int)post('id');
    if ($act === 'save') {
        $type = post('price_type'); $price = post('price') !== '' ? round((float)post('price'), 2) : null;
        if (mb_strlen(post('name')) < 2) $err[] = 'Name required.'; if (!in_array($type, array('fixed', 'per_unit', 'quotation'))) $err[] = 'Choose a pricing type.';
        if ($type !== 'quotation' && ($price === null || $price < 0)) $err[] = 'Fixed and per-unit services need a price.';
        if ($type === 'quotation') $price = null;
        if (!$err) {
            $icon = preg_match('/^bi-[a-z0-9\-]+$/', post('icon')) ? post('icon') : 'bi-stars';
            if ($id) db_exec('UPDATE convenience_services SET name=?, description=?, price=?, price_type=?, unit_label=?, requirements=?, icon=?, is_active=? WHERE id=?', 'ssdssssii', array(post('name'), post('description'), $price, $type, post('unit_label'), post('requirements'), $icon, post('is_active') ? 1 : 0, $id));
            else db_insert('INSERT INTO convenience_services (name, description, price, price_type, unit_label, requirements, icon) VALUES (?,?,?,?,?,?,?)', 'ssdssss', array(post('name'), post('description'), $price, $type, post('unit_label'), post('requirements'), $icon));
            flash('success', 'Service saved.'); redirect('admin/convenience');
        }
    } elseif ($act === 'toggle') { db_exec('UPDATE convenience_services SET is_active = 1 - is_active WHERE id=?', 'i', array($id)); redirect('admin/convenience'); }
}
$e = req_int('edit') ? db_one('SELECT * FROM convenience_services WHERE id=?', 'i', array(req_int('edit'))) : null;
$v = $e ?: array('id' => 0, 'name' => '', 'description' => '', 'price' => '', 'price_type' => 'fixed', 'unit_label' => '', 'requirements' => '', 'icon' => 'bi-stars', 'is_active' => 1);
$rows = db_all('SELECT * FROM convenience_services ORDER BY id');
$reqs = db_all("SELECT s.*, k.booking_ref, k.id AS bid FROM booking_convenience_services s JOIN bookings k ON k.id=s.booking_id ORDER BY (s.status='requested') DESC, s.id DESC LIMIT 100");
include APP_PATH . '/includes/header.php'; foreach ($err as $x) echo '<div class="alert alert-danger alert-dismissible fade show py-2" role="alert">' . e($x) . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>'; ?>
<div class="row g-4"><div class="col-xl-4"><div class="card"><div class="card-body"><h5><?= $e ? 'Edit' : 'Add' ?> service</h5><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
 <div class="mb-2"><input name="name" class="form-control" required placeholder="Name" value="<?= e($v['name']) ?>"></div><div class="mb-2"><input name="description" class="form-control" placeholder="Description" value="<?= e($v['description']) ?>"></div>
 <div class="row g-2 mb-2"><div class="col-5"><select name="price_type" class="form-select"><?php foreach (array('fixed' => 'Fixed price', 'per_unit' => 'Per unit', 'quotation' => 'Quotation') as $k => $l) echo '<option value="' . $k . '"' . selected($v['price_type'], $k) . '>' . $l . '</option>'; ?></select></div><div class="col-4"><input type="number" step="0.01" min="0" name="price" class="form-control" placeholder="Price" value="<?= e($v['price']) ?>"></div><div class="col-3"><input name="unit_label" class="form-control" placeholder="unit" value="<?= e($v['unit_label']) ?>"></div></div>
 <div class="mb-2"><textarea name="requirements" rows="2" class="form-control" placeholder="Request requirements"><?= e($v['requirements']) ?></textarea></div><div class="mb-2"><input name="icon" class="form-control" placeholder="bootstrap icon e.g. bi-car-front" value="<?= e($v['icon']) ?>"></div>
 <div class="form-check mb-3"><input type="checkbox" class="form-check-input" id="ca" name="is_active" value="1"<?= checked($v['is_active']) ?>><label for="ca" class="form-check-label">Available</label></div><button class="btn btn-royal">Save</button></form>
 <hr><?php foreach ($rows as $r) echo '<div class="d-flex justify-content-between border-bottom py-1 small"><span>' . e($r['name']) . ' · ' . e(price_label($r['price'], $r['price_type'], $r['unit_label'])) . ' ' . ($r['is_active'] ? '' : '<em>(off)</em>') . '</span><span><a href="' . e(url('admin/convenience?edit=' . (int)$r['id'])) . '">edit</a> <form method="post" class="d-inline">' . csrf_field() . '<input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="btn btn-link btn-sm p-0">toggle</button></form></span></div>'; ?></div></div></div>
<div class="col-xl-8"><div class="card"><div class="card-body"><h5>Customer requests</h5><p class="small text-muted">Open the booking to set a quotation and approve or reject a request.</p><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Booking</th><th>Service</th><th>Qty</th><th>Price</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($reqs as $r) echo '<tr><td>' . e($r['booking_ref']) . '</td><td>' . e($r['service_name']) . '<br><small class="text-muted">' . e($r['instructions']) . '</small></td><td>' . (int)$r['quantity'] . '</td><td>' . ($r['line_total'] === null ? '<em>needs quote</em>' : money($r['line_total'])) . '</td><td>' . status_badge($r['status']) . '</td><td><a class="btn btn-sm btn-primary" href="' . e(url('admin/booking?id=' . (int)$r['bid'])) . '">Review</a></td></tr>'; if (!$reqs) echo '<tr><td colspan="6" class="text-muted">No requests.</td></tr>'; ?></tbody></table></div></div></div></div></div>
<?php include APP_PATH . '/includes/footer.php'; ?>
