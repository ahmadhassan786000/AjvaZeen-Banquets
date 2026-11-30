<?php
require APP_PATH . '/middleware/admin-auth.php';
$id = (int)get('id');
$cs = $id ? db_row("SELECT * FROM convenience_services WHERE id = ?", [$id]) : null;
if ($id && !$cs) not_found();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = post('name'); $desc = post('description'); $type = post('pricing_type'); $price = post('price', '0'); $unit = post('unit_label', 'unit');
    $icon = auto_icon($name, 'bi-stars');   // chosen automatically from the name
    $errs = clean_errors([v_text($name, 'Name', 2, 120), v_in($type, ['fixed', 'quotation'], 'pricing type'), v_money($price, 'Price')]);
    if ($errs) { foreach ($errs as $er) flash('danger', $er); }
    else {
        if ($type === 'quotation') $price = 0;
        $active = !empty($_POST['is_active']) ? 1 : 0;
        if ($cs) db_exec("UPDATE convenience_services SET name=?, description=?, icon=?, pricing_type=?, price=?, unit_label=?, is_active=? WHERE id=?", [$name, $desc, $icon, $type, (float)$price, $unit, $active, $id]);
        else db_insert("INSERT INTO convenience_services (name, description, icon, pricing_type, price, unit_label, is_active) VALUES (?,?,?,?,?,?,?)", [$name, $desc, $icon, $type, (float)$price, $unit, $active]);
        flash('success', 'Convenience service saved.'); redirect('admin/convenience');
    }
}
$x = $cs ?: ['id' => 0, 'name' => '', 'description' => '', 'icon' => 'bi-stars', 'pricing_type' => 'fixed', 'price' => 0, 'unit_label' => 'unit', 'is_active' => 1];
$page_title = $cs ? 'Edit Convenience Service' : 'Add Convenience Service'; $layout = 'admin';
include APP_PATH . '/includes/header.php';
page_head($cs ? 'Edit: ' . $cs['name'] : 'Add Convenience Service', '', '<a class="btn btn-outline-royal" href="' . url('admin/convenience') . '">Back to list</a>');
?>
<div class="row"><div class="col-lg-8"><form method="post" class="card needs-validation" novalidate><?= csrf_field() ?><div class="card-body row g-3">
  <div class="col-12"><label class="form-label" for="name">Name</label><input class="form-control" id="name" name="name" value="<?= e(old('name', $x['name'])) ?>" required maxlength="120"></div>
  <div class="col-12"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="3"><?= e(old('description', $x['description'])) ?></textarea></div>
  <div class="col-md-4"><label class="form-label" for="pricing_type">Pricing</label><select class="form-select" id="pricing_type" name="pricing_type"><option value="fixed" <?= old('pricing_type', $x['pricing_type']) === 'fixed' ? 'selected' : '' ?>>Fixed price</option><option value="quotation" <?= old('pricing_type', $x['pricing_type']) === 'quotation' ? 'selected' : '' ?>>Quotation</option></select></div>
  <div class="col-md-4"><label class="form-label" for="price">Price (Rs.)</label><input type="number" min="0" class="form-control" id="price" name="price" value="<?= e(old('price', $x['price'])) ?>"><div class="form-text">Ignored for quotation services.</div></div>
  <div class="col-md-4"><label class="form-label" for="unit_label">Unit label</label><input class="form-control" id="unit_label" name="unit_label" value="<?= e(old('unit_label', $x['unit_label'])) ?>" placeholder="unit"></div>
  <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="ia" <?= $x['is_active'] ? 'checked' : '' ?>><label class="form-check-label" for="ia">Available</label></div></div>
  <div class="col-12"><button class="btn btn-royal px-4" type="submit">Save service</button></div>
</div></form></div></div>
<?php include APP_PATH . '/includes/footer.php';
