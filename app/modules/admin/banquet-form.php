<?php
require APP_PATH . '/middleware/admin-auth.php';
$id = (int)get('id');
$b = $id ? db_row("SELECT * FROM banquets WHERE id = ?", [$id]) : null;
if ($id && !$b) not_found();
$iconMap = ['air conditioning' => 'bi-snow', 'parking' => 'bi-car-front', 'bridal suite' => 'bi-gem', 'generator backup' => 'bi-lightning-charge', 'stage' => 'bi-easel', 'wi-fi' => 'bi-wifi', 'open air lawn' => 'bi-tree', 'backup tent' => 'bi-umbrella', 'rooftop view' => 'bi-building', 'catering kitchen' => 'bi-cup-hot', 'sound system' => 'bi-speaker'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action', 'save');
    if ($b && $action === 'delete_image') {
        $im = db_row("SELECT * FROM banquet_images WHERE id = ? AND banquet_id = ?", [(int)post('image_id'), $id]);
        if ($im) { db_exec("DELETE FROM banquet_images WHERE id = ?", [$im['id']]); if (str_starts_with($im['image_path'], 'uploads/')) delete_upload($im['image_path']); flash('success', 'Image removed.'); }
        redirect('admin/banquet-form?id=' . $id);
    }
    if ($b && $action === 'primary_image') {
        db_exec("UPDATE banquet_images SET is_primary = 0 WHERE banquet_id = ?", [$id]);
        db_exec("UPDATE banquet_images SET is_primary = 1 WHERE id = ? AND banquet_id = ?", [(int)post('image_id'), $id]);
        redirect('admin/banquet-form?id=' . $id);
    }
    if ($b && $action === 'block') {
        $d = post('blocked_date');
        if (v_date($d) === '') { db_exec("INSERT IGNORE INTO banquet_availability (banquet_id, blocked_date, reason) VALUES (?,?,?)", [$id, $d, mb_substr(post('reason'), 0, 150)]); flash('success', 'Date blocked.'); } else flash('danger', 'Invalid date.');
        redirect('admin/banquet-form?id=' . $id);
    }
    if ($b && $action === 'unblock') { db_exec("DELETE FROM banquet_availability WHERE id = ? AND banquet_id = ?", [(int)post('block_id'), $id]); redirect('admin/banquet-form?id=' . $id); }

    // save
    $f = ['name' => post('name'), 'description' => post('description'), 'address' => post('address'), 'city' => post('city'), 'capacity' => post('capacity'), 'min_guests' => post('min_guests', '1'),
          'base_price' => post('base_price'), 'extra_hour_charge' => post('extra_hour_charge', '0'), 'rules' => post('rules_policies'), 'lat' => post('latitude'), 'lng' => post('longitude'), 'map' => post('map_embed_url'), 'status' => post('status')];
    $errs = clean_errors([v_text($f['name'], 'Name', 3, 120), v_text($f['address'], 'Address', 3, 255), v_text($f['city'], 'City', 2, 80), v_int($f['capacity'], 'Capacity', 1, 20000), v_int($f['min_guests'], 'Minimum guests', 1, 20000),
        v_money($f['base_price'], 'Base price'), v_money($f['extra_hour_charge'], 'Extra hour charge'), v_in($f['status'], ['active', 'inactive'], 'status'), v_text($f['description'], 'Description', 0, 5000)]);
    if (!$errs && (int)$f['min_guests'] > (int)$f['capacity']) $errs[] = 'Minimum guests cannot exceed capacity.';
    if ($f['lat'] !== '' && (!is_numeric($f['lat']) || abs($f['lat']) > 90)) $errs[] = 'Latitude must be between -90 and 90.';
    if ($f['lng'] !== '' && (!is_numeric($f['lng']) || abs($f['lng']) > 180)) $errs[] = 'Longitude must be between -180 and 180.';
    if ($f['map'] !== '' && !str_starts_with($f['map'], 'https://www.google.com/maps')) $errs[] = 'Map URL must start with https://www.google.com/maps';
    if ($errs) { foreach ($errs as $er) flash('danger', $er); }
    else {
        $lat = $f['lat'] === '' ? null : (string)$f['lat']; $lng = $f['lng'] === '' ? null : (string)$f['lng']; $featured = !empty($_POST['is_featured']) ? 1 : 0;
        if ($b) {
            db_exec("UPDATE banquets SET name=?, description=?, address=?, city=?, latitude=?, longitude=?, map_embed_url=?, capacity=?, min_guests=?, base_price=?, extra_hour_charge=?, rules_policies=?, is_featured=?, status=? WHERE id=?",
                [$f['name'], $f['description'], $f['address'], $f['city'], $lat, $lng, $f['map'] ?: null, (int)$f['capacity'], (int)$f['min_guests'], (float)$f['base_price'], (float)$f['extra_hour_charge'], $f['rules'], $featured, $f['status'], $id]);
        } else {
            $id = db_insert("INSERT INTO banquets (name, description, address, city, latitude, longitude, map_embed_url, capacity, min_guests, base_price, extra_hour_charge, rules_policies, is_featured, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
                [$f['name'], $f['description'], $f['address'], $f['city'], $lat, $lng, $f['map'] ?: null, (int)$f['capacity'], (int)$f['min_guests'], (float)$f['base_price'], (float)$f['extra_hour_charge'], $f['rules'], $featured, $f['status']]);
        }
        // facilities (comma separated)
        db_exec("DELETE FROM banquet_facilities WHERE banquet_id = ?", [$id]);
        foreach (array_unique(array_filter(array_map('trim', explode(',', post('facilities'))))) as $fn) {
            $fn = mb_substr($fn, 0, 80);
            db_exec("INSERT INTO banquet_facilities (banquet_id, facility_name, icon) VALUES (?,?,?)", [$id, $fn, $iconMap[mb_strtolower($fn)] ?? auto_icon($fn, 'bi-check2')]);
        }
        // event categories
        db_exec("DELETE FROM banquet_categories WHERE banquet_id = ?", [$id]);
        foreach ((array)($_POST['categories'] ?? []) as $cid) if (db_val("SELECT COUNT(*) FROM event_categories WHERE id = ?", [(int)$cid])) db_exec("INSERT IGNORE INTO banquet_categories (banquet_id, category_id) VALUES (?,?)", [$id, (int)$cid]);
        // new images
        $have = (int)db_val("SELECT COUNT(*) FROM banquet_images WHERE banquet_id = ?", [$id]);
        foreach (normalize_files('images') as $file) {
            if ($have >= 10) { flash('warning', 'Maximum 10 images per banquet.'); break; }
            [$ok, $res] = save_upload($file, 'banquets');
            if ($ok) { db_exec("INSERT INTO banquet_images (banquet_id, image_path, is_primary, sort_order) VALUES (?,?,?,?)", [$id, $res, $have === 0 ? 1 : 0, $have + 1]); $have++; }
            else flash('danger', $file['name'] . ': ' . $res);
        }
        flash('success', 'Banquet saved.');
        redirect('admin/banquet-form?id=' . $id);
    }
}
$x = $b ?: ['name' => '', 'description' => '', 'address' => '', 'city' => '', 'latitude' => '', 'longitude' => '', 'map_embed_url' => '', 'capacity' => '', 'min_guests' => 1, 'base_price' => '', 'extra_hour_charge' => 0, 'rules_policies' => '', 'is_featured' => 0, 'status' => 'active'];
$facStr = $b ? implode(', ', array_column(banquet_facilities($id), 'facility_name')) : '';
$cats = db_all("SELECT * FROM event_categories WHERE is_active = 1 ORDER BY id");
$selCats = $b ? array_column(db_all("SELECT category_id FROM banquet_categories WHERE banquet_id = ?", [$id]), 'category_id') : [];
$images = $b ? banquet_images($id) : [];
$blocked = $b ? db_all("SELECT * FROM banquet_availability WHERE banquet_id = ? AND blocked_date >= CURDATE() ORDER BY blocked_date", [$id]) : [];
$page_title = $b ? 'Edit Banquet' : 'Add Banquet'; $layout = 'admin';
include APP_PATH . '/includes/header.php';
page_head($b ? 'Edit: ' . $b['name'] : 'Add Banquet', '', '<a class="btn btn-outline-royal" href="' . url('admin/banquets') . '">Back to list</a>');
?>
<div class="row g-4">
<div class="col-lg-8"><form method="post" enctype="multipart/form-data" class="card needs-validation" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="save"><div class="card-body row g-3">
  <div class="col-md-8"><label class="form-label" for="name">Name</label><input class="form-control" id="name" name="name" value="<?= e(old('name', $x['name'])) ?>" required maxlength="120"></div>
  <div class="col-md-4"><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status"><?php foreach (['active', 'inactive'] as $s): ?><option value="<?= $s ?>" <?= old('status', $x['status']) === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
  <div class="col-12"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="4" maxlength="5000"><?= e(old('description', $x['description'])) ?></textarea></div>
  <div class="col-md-8"><label class="form-label" for="address">Address</label><input class="form-control" id="address" name="address" value="<?= e(old('address', $x['address'])) ?>" required></div>
  <div class="col-md-4"><label class="form-label" for="city">City</label><input class="form-control" id="city" name="city" value="<?= e(old('city', $x['city'])) ?>" required></div>
  <div class="col-md-3"><label class="form-label" for="capacity">Capacity</label><input type="number" class="form-control" id="capacity" name="capacity" min="1" value="<?= e(old('capacity', $x['capacity'])) ?>" required></div>
  <div class="col-md-3"><label class="form-label" for="min_guests">Min guests</label><input type="number" class="form-control" id="min_guests" name="min_guests" min="1" value="<?= e(old('min_guests', $x['min_guests'])) ?>" required></div>
  <div class="col-md-3"><label class="form-label" for="base_price">Base price (Rs.)</label><input type="number" class="form-control" id="base_price" name="base_price" min="0" step="1" value="<?= e(old('base_price', $x['base_price'])) ?>" required></div>
  <div class="col-md-3"><label class="form-label" for="extra_hour_charge">Extra hour (Rs.)</label><input type="number" class="form-control" id="extra_hour_charge" name="extra_hour_charge" min="0" step="1" value="<?= e(old('extra_hour_charge', $x['extra_hour_charge'])) ?>"></div>
  <div class="col-md-3"><label class="form-label" for="latitude">Latitude</label><input class="form-control" id="latitude" name="latitude" value="<?= e(old('latitude', $x['latitude'])) ?>" placeholder="33.7103"></div>
  <div class="col-md-3"><label class="form-label" for="longitude">Longitude</label><input class="form-control" id="longitude" name="longitude" value="<?= e(old('longitude', $x['longitude'])) ?>" placeholder="73.0551"></div>
  <div class="col-md-6"><label class="form-label" for="map_embed_url">Google Maps embed URL (optional)</label><input class="form-control" id="map_embed_url" name="map_embed_url" value="<?= e(old('map_embed_url', $x['map_embed_url'])) ?>" placeholder="https://www.google.com/maps?q=...&output=embed"></div>
  <div class="col-12"><label class="form-label" for="facilities">Facilities (comma separated)</label><input class="form-control" id="facilities" name="facilities" value="<?= e(old('facilities', $facStr)) ?>" placeholder="Air Conditioning, Parking, Bridal Suite"></div>
  <div class="col-12"><span class="form-label d-block">Available event types</span><?php foreach ($cats as $c): ?><div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="categories[]" value="<?= $c['id'] ?>" id="ec<?= $c['id'] ?>" <?= in_array($c['id'], $selCats) ? 'checked' : '' ?>><label class="form-check-label" for="ec<?= $c['id'] ?>"><?= e($c['name']) ?></label></div><?php endforeach; ?></div>
  <div class="col-12"><label class="form-label" for="rules_policies">Rules &amp; policies (one per line)</label><textarea class="form-control" id="rules_policies" name="rules_policies" rows="4"><?= e(old('rules_policies', $x['rules_policies'])) ?></textarea></div>
  <div class="col-md-8"><label class="form-label" for="images">Upload images (JPG, PNG, WebP, max 3 MB each)</label><input type="file" class="form-control" id="images" name="images[]" accept=".jpg,.jpeg,.png,.webp" multiple></div>
  <div class="col-md-4 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_featured" value="1" id="feat" <?= $x['is_featured'] ? 'checked' : '' ?>><label class="form-check-label" for="feat">Featured on home page</label></div></div>
  <div class="col-12"><button class="btn btn-royal px-4" type="submit">Save banquet</button></div>
</div></form></div>
<div class="col-lg-4">
  <?php if ($b): ?>
  <div class="card mb-4"><div class="card-header">Images</div><div class="card-body"><div class="row g-2">
    <?php foreach ($images as $im): ?><div class="col-6"><img class="img-fluid rounded mb-1" src="<?= e(upload_url($im['image_path'])) ?>" alt=""><div class="d-flex gap-1">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="primary_image"><input type="hidden" name="image_id" value="<?= $im['id'] ?>"><button class="btn btn-sm <?= $im['is_primary'] ? 'btn-gold' : 'btn-outline-secondary' ?>" title="Set as cover"><i class="bi bi-star"></i></button></form>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete_image"><input type="hidden" name="image_id" value="<?= $im['id'] ?>"><button class="btn btn-sm btn-outline-danger" data-confirm="Remove this image?"><i class="bi bi-trash"></i></button></form></div></div><?php endforeach; ?>
    <?php if (!$images): ?><p class="text-muted small mb-0">No images yet.</p><?php endif; ?></div></div></div>
  <div class="card"><div class="card-header">Availability (blocked dates)</div><div class="card-body">
    <form method="post" class="row g-2 mb-3"><?= csrf_field() ?><input type="hidden" name="action" value="block"><div class="col-12"><input type="date" class="form-control" name="blocked_date" min="<?= date('Y-m-d') ?>" required aria-label="Date"></div><div class="col-12"><input class="form-control" name="reason" placeholder="Reason (maintenance, private event...)" maxlength="150"></div><div class="col-12"><button class="btn btn-outline-royal btn-sm w-100">Block date</button></div></form>
    <?php foreach ($blocked as $bl): ?><form method="post" class="d-flex justify-content-between align-items-center border-bottom py-1 small"><?= csrf_field() ?><input type="hidden" name="action" value="unblock"><input type="hidden" name="block_id" value="<?= $bl['id'] ?>"><span><?= fmt_date($bl['blocked_date']) ?><br><span class="text-muted"><?= e($bl['reason']) ?></span></span><button class="btn btn-sm btn-link text-danger">Unblock</button></form><?php endforeach; ?>
    <?php if (!$blocked): ?><p class="text-muted small mb-0">No upcoming blocked dates.</p><?php endif; ?></div></div>
  <?php else: ?><div class="alert alert-info">Save the banquet first, then you can manage images order and blocked dates.</div><?php endif; ?>
</div></div>
<?php include APP_PATH . '/includes/footer.php';
