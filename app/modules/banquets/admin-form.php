<?php
$layout = 'admin'; $id = req_int('id'); $err = array();
$b = $id ? db_one('SELECT * FROM banquets WHERE id=?', 'i', array($id)) : null;
if ($id && !$b) { flash('danger', 'Banquet not found.'); redirect('admin/banquets'); }
$page_title = $b ? 'Edit Banquet' : 'Add Banquet';
$cats = db_all('SELECT * FROM event_categories ORDER BY id');
if (is_post()) {
    $act = post('action');
    if ($act === 'add_block' && $b) {
        $d = post('blocked_date');
        if (v_date($d)) { db_exec('INSERT IGNORE INTO banquet_availability (banquet_id, blocked_date, reason) VALUES (?,?,?)', 'iss', array($id, $d, mb_substr(post('reason'), 0, 190))); flash('success', 'Date blocked.'); } else flash('danger', 'Invalid date.');
        redirect('admin/banquet-form?id=' . $id);
    }
    if ($act === 'del_block' && $b) { db_exec('DELETE FROM banquet_availability WHERE id=? AND banquet_id=?', 'ii', array((int)post('block_id'), $id)); redirect('admin/banquet-form?id=' . $id); }
    $f = array('name' => post('name'), 'description' => post('description'), 'address' => post('address'), 'city' => post('city'), 'capacity' => (int)post('capacity'), 'min_guests' => (int)post('min_guests'), 'base_price' => round((float)post('base_price'), 2), 'rules' => post('rules'), 'is_active' => post('is_active') ? 1 : 0);
    $lat = post('latitude') !== '' ? (float)post('latitude') : null; $lng = post('longitude') !== '' ? (float)post('longitude') : null;
    if (mb_strlen($f['name']) < 2) $err[] = 'Name is required.';
    if ($f['capacity'] < 1) $err[] = 'Capacity must be at least 1.';
    if ($f['min_guests'] > $f['capacity']) $err[] = 'Minimum guests cannot exceed capacity.';
    if ($f['base_price'] < 0) $err[] = 'Price cannot be negative.';
    if (($lat !== null && ($lat < -90 || $lat > 90)) || ($lng !== null && ($lng < -180 || $lng > 180))) $err[] = 'Invalid coordinates.';
    list($newimgs, $uerr) = upload_multi('images', 'banquets'); $err = array_merge($err, $uerr);
    if (!$err) {
        if ($b) db_exec('UPDATE banquets SET name=?, description=?, address=?, city=?, latitude=?, longitude=?, capacity=?, min_guests=?, base_price=?, rules=?, is_active=? WHERE id=?', 'ssssddiidsii', array($f['name'], $f['description'], $f['address'], $f['city'], $lat, $lng, $f['capacity'], $f['min_guests'], $f['base_price'], $f['rules'], $f['is_active'], $id));
        else $id = db_insert('INSERT INTO banquets (name, description, address, city, latitude, longitude, capacity, min_guests, base_price, rules, is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?)', 'ssssddiidsi', array($f['name'], $f['description'], $f['address'], $f['city'], $lat, $lng, $f['capacity'], $f['min_guests'], $f['base_price'], $f['rules'], $f['is_active']));
        db_exec('DELETE FROM banquet_facilities WHERE banquet_id=?', 'i', array($id));
        foreach (array_unique(array_filter(array_map('trim', preg_split('/[,\n]+/', post('facilities'))))) as $fa) db_exec('INSERT IGNORE INTO banquet_facilities (banquet_id, facility) VALUES (?,?)', 'is', array($id, mb_substr($fa, 0, 100)));
        db_exec('DELETE FROM banquet_event_types WHERE banquet_id=?', 'i', array($id));
        foreach (int_list(isset($_POST['event_types']) && is_array($_POST['event_types']) ? $_POST['event_types'] : array()) as $cid) db_exec('INSERT IGNORE INTO banquet_event_types (banquet_id, category_id) SELECT ?, id FROM event_categories WHERE id=?', 'ii', array($id, $cid));
        foreach (int_list(isset($_POST['del_img']) && is_array($_POST['del_img']) ? $_POST['del_img'] : array()) as $iid) { $im = db_one('SELECT * FROM banquet_images WHERE id=? AND banquet_id=?', 'ii', array($iid, $id)); if ($im) { delete_upload($im['image_path']); db_exec('DELETE FROM banquet_images WHERE id=?', 'i', array($iid)); } }
        $n = (int)db_val('SELECT COALESCE(MAX(sort_order),0) FROM banquet_images WHERE banquet_id=?', 'i', array($id));
        foreach ($newimgs as $p) db_insert('INSERT INTO banquet_images (banquet_id, image_path, sort_order) VALUES (?,?,?)', 'isi', array($id, $p, ++$n));
        $prim = (int)post('primary_img');
        if ($prim) { db_exec('UPDATE banquet_images SET is_primary=0 WHERE banquet_id=?', 'i', array($id)); db_exec('UPDATE banquet_images SET is_primary=1 WHERE id=? AND banquet_id=?', 'ii', array($prim, $id)); }
        elseif (!db_val('SELECT COUNT(*) FROM banquet_images WHERE banquet_id=? AND is_primary=1', 'i', array($id))) db_exec('UPDATE banquet_images SET is_primary=1 WHERE banquet_id=? ORDER BY sort_order, id LIMIT 1', 'i', array($id));
        flash('success', 'Banquet saved.'); redirect('admin/banquet-form?id=' . $id);
    }
    $b = array_merge($b ?: array('id' => 0), $f, array('latitude' => $lat, 'longitude' => $lng));
}
$v = $b ?: array('name' => '', 'description' => '', 'address' => '', 'city' => '', 'latitude' => '', 'longitude' => '', 'capacity' => 100, 'min_guests' => 0, 'base_price' => 0, 'rules' => '', 'is_active' => 1);
$imgs = $id ? db_all('SELECT * FROM banquet_images WHERE banquet_id=? ORDER BY is_primary DESC, sort_order, id', 'i', array($id)) : array();
$facs = $id ? implode(', ', array_column(db_all('SELECT facility FROM banquet_facilities WHERE banquet_id=? ORDER BY id', 'i', array($id)), 'facility')) : (is_post() ? post('facilities') : '');
$myTypes = $id ? array_map('intval', array_column(db_all('SELECT category_id FROM banquet_event_types WHERE banquet_id=?', 'i', array($id)), 'category_id')) : array();
$blocks = $id ? db_all('SELECT * FROM banquet_availability WHERE banquet_id=? ORDER BY blocked_date', 'i', array($id)) : array();
include APP_PATH . '/includes/header.php'; foreach ($err as $x) echo '<div class="alert alert-danger alert-dismissible fade show py-2" role="alert">' . e($x) . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>'; ?>
<form method="post" enctype="multipart/form-data" class="card mb-4"><div class="card-body"><?= csrf_field() ?><div class="row g-3">
 <div class="col-md-8"><label class="form-label">Name</label><input name="name" class="form-control" required value="<?= e($v['name']) ?>"></div>
 <div class="col-md-4 d-flex align-items-end"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" id="act" value="1"<?= checked($v['is_active']) ?>><label class="form-check-label" for="act">Active (visible publicly)</label></div></div>
 <div class="col-12"><label class="form-label">Description</label><textarea name="description" rows="3" class="form-control"><?= e($v['description']) ?></textarea></div>
 <div class="col-md-6"><label class="form-label">Address</label><input name="address" class="form-control" value="<?= e($v['address']) ?>"></div><div class="col-md-6"><label class="form-label">City / location</label><input name="city" class="form-control" required value="<?= e($v['city']) ?>"></div>
 <div class="col-md-3"><label class="form-label">Latitude</label><input name="latitude" class="form-control" value="<?= e($v['latitude']) ?>"></div><div class="col-md-3"><label class="form-label">Longitude</label><input name="longitude" class="form-control" value="<?= e($v['longitude']) ?>"></div>
 <div class="col-md-2"><label class="form-label">Capacity</label><input type="number" min="1" name="capacity" class="form-control" required value="<?= (int)$v['capacity'] ?>"></div><div class="col-md-2"><label class="form-label">Min guests</label><input type="number" min="0" name="min_guests" class="form-control" value="<?= (int)$v['min_guests'] ?>"></div>
 <div class="col-md-2"><label class="form-label">Base price (Rs.)</label><input type="number" min="0" step="0.01" name="base_price" class="form-control" required value="<?= e($v['base_price']) ?>"></div>
 <div class="col-12"><label class="form-label">Facilities (comma-separated)</label><input name="facilities" class="form-control" value="<?= e($facs) ?>" placeholder="Air Conditioning, Parking, Bridal Room"></div>
 <div class="col-12"><label class="form-label">Available event types</label><div><?php foreach ($cats as $c) echo '<label class="chip me-2"><input type="checkbox" name="event_types[]" value="' . (int)$c['id'] . '"' . checked(in_array((int)$c['id'], $myTypes)) . '> ' . e($c['name']) . '</label>'; ?></div></div>
 <div class="col-12"><label class="form-label">Rules &amp; policies</label><textarea name="rules" rows="3" class="form-control"><?= e($v['rules']) ?></textarea></div>
 <div class="col-12"><label class="form-label">Images</label><div><?php foreach ($imgs as $im) echo '<div class="img-tile"><img src="' . e(media($im['image_path'])) . '" alt=""><div class="small"><label><input type="radio" name="primary_img" value="' . (int)$im['id'] . '"' . checked($im['is_primary']) . '> main</label> <label class="text-danger"><input type="checkbox" name="del_img[]" value="' . (int)$im['id'] . '"> delete</label></div></div>'; ?></div>
  <input type="file" name="images[]" multiple accept="image/*" class="form-control mt-2"><div class="form-text">JPG, PNG, WEBP or GIF, max 3 MB each. Files are validated by content type.</div></div>
 <div class="col-12"><button class="btn btn-royal">Save Banquet</button> <a class="btn btn-light" href="<?= e(url('admin/banquets')) ?>">Back</a></div></div></div></form>
<?php if ($id): ?><div class="card"><div class="card-body"><h5>Availability — blocked dates</h5><p class="small text-muted">Blocked dates cannot be booked. Confirmed bookings block their own time slots automatically.</p>
 <form method="post" class="row g-2 mb-3"><?= csrf_field() ?><input type="hidden" name="action" value="add_block"><div class="col-md-3"><input type="date" name="blocked_date" class="form-control" required></div><div class="col-md-6"><input name="reason" class="form-control" placeholder="Reason (e.g. maintenance)"></div><div class="col-md-3"><button class="btn btn-outline-royal">Block date</button></div></form>
 <?php foreach ($blocks as $bl) echo '<form method="post" class="d-inline">' . csrf_field() . '<input type="hidden" name="action" value="del_block"><input type="hidden" name="block_id" value="' . (int)$bl['id'] . '"><span class="chip">' . e($bl['blocked_date'] . ' ' . $bl['reason']) . ' <button class="btn btn-sm p-0 text-danger border-0" title="Remove">&times;</button></span></form>'; ?></div></div><?php endif; ?>
<?php include APP_PATH . '/includes/footer.php'; ?>
