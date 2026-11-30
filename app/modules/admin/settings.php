<?php
require APP_PATH . '/middleware/admin-auth.php';
$text = ['site_name' => 'Website name', 'tagline' => 'Tagline', 'contact_email' => 'Contact email', 'contact_phone' => 'Phone number', 'business_address' => 'Business address', 'contact_map_embed' => 'Contact page map (Google Maps embed URL)',
         'facebook_url' => 'Facebook URL', 'instagram_url' => 'Instagram URL', 'whatsapp_number' => 'WhatsApp number'];
$rules = ['advance_payment_percent' => ['Advance payment (%)', 1, 100], 'cancellation_min_days' => ['Free online cancellation until (days before event)', 0, 365], 'min_notice_days' => ['Minimum booking notice (days)', 0, 365],
          'included_hours' => ['Hours included in banquet price', 1, 24], 'weekend_surcharge_percent' => ['Weekend surcharge (%)', 0, 100], 'bulk_discount_min_services' => ['Bulk discount: minimum services', 1, 50], 'bulk_discount_percent' => ['Bulk discount (%)', 0, 50]];
$long = ['advance_policy' => 'Advance payment policy', 'cancellation_policy' => 'Cancellation policy', 'refund_policy' => 'Refund policy', 'bank_account_details' => 'Bank account details shown to customers'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $errs = []; $vals = [];
    foreach ($text as $k => $l) { $v = post($k); if (mb_strlen($v) > 255) $errs[] = "$l is too long."; $vals[$k] = $v; }
    foreach ($rules as $k => $r) { $v = post($k); if (v_int($v, $r[0], $r[1], $r[2]) !== '') $errs[] = v_int($v, $r[0], $r[1], $r[2]); $vals[$k] = $v; }
    foreach ($long as $k => $l) { $v = post($k); if (mb_strlen($v) > 3000) $errs[] = "$l is too long."; $vals[$k] = $v; }
    if (v_email($vals['contact_email']) !== '') $errs[] = v_email($vals['contact_email']);
    foreach (['contact_map_embed'] as $k) if ($vals[$k] !== '' && !str_starts_with($vals[$k], 'https://www.google.com/maps')) $errs[] = 'Map URL must start with https://www.google.com/maps';
    foreach (['facebook_url', 'instagram_url'] as $k) if ($vals[$k] !== '' && !preg_match('#^https://#', $vals[$k])) $errs[] = 'Social links must start with https://';
    if (!empty($_FILES['logo']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) {
        [$ok, $r] = save_upload($_FILES['logo'], 'branding'); if ($ok) { delete_upload(setting('logo')); $vals['logo'] = $r; } else $errs[] = $r;
    }
    if (!empty($_POST['remove_logo'])) { delete_upload(setting('logo')); $vals['logo'] = ''; }
    if ($errs) foreach ($errs as $er) flash('danger', $er);
    else { foreach ($vals as $k => $v) db_exec("INSERT INTO website_settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)", [$k, $v]); flash('success', 'Settings saved.'); }
    redirect('admin/settings');
}
$page_title = 'Website Settings'; $layout = 'admin';
include APP_PATH . '/includes/header.php';
page_head('Website Settings', 'Branding, contact details, policies and pricing rules');
?>
<form method="post" enctype="multipart/form-data" class="needs-validation" novalidate><?= csrf_field() ?>
<div class="row g-4"><div class="col-lg-6"><div class="card mb-4"><div class="card-header">General &amp; contact</div><div class="card-body row g-3">
  <?php foreach ($text as $k => $l): ?><div class="col-12"><label class="form-label small" for="<?= $k ?>"><?= $l ?></label><input class="form-control" id="<?= $k ?>" name="<?= $k ?>" value="<?= e(setting($k)) ?>" maxlength="255"></div><?php endforeach; ?>
  <div class="col-12"><label class="form-label small" for="logo">Logo (leave empty to keep the default)</label><input type="file" class="form-control" id="logo" name="logo" accept=".jpg,.jpeg,.png,.webp"><?php if (setting('logo')): ?><div class="mt-2"><img src="<?= e(upload_url(setting('logo'))) ?>" style="height:44px" alt="Logo"> <label class="ms-2 small"><input type="checkbox" name="remove_logo" value="1"> Remove</label></div><?php endif; ?></div></div></div></div>
<div class="col-lg-6"><div class="card mb-4"><div class="card-header">Pricing &amp; booking rules</div><div class="card-body row g-3">
  <?php foreach ($rules as $k => $r): ?><div class="col-md-6"><label class="form-label small" for="<?= $k ?>"><?= $r[0] ?></label><input type="number" class="form-control" id="<?= $k ?>" name="<?= $k ?>" min="<?= $r[1] ?>" max="<?= $r[2] ?>" value="<?= e(setting($k)) ?>" required></div><?php endforeach; ?></div></div>
  <div class="card"><div class="card-header">Policies</div><div class="card-body row g-3"><?php foreach ($long as $k => $l): ?><div class="col-12"><label class="form-label small" for="<?= $k ?>"><?= $l ?></label><textarea class="form-control" id="<?= $k ?>" name="<?= $k ?>" rows="3" maxlength="3000"><?= e(setting($k)) ?></textarea></div><?php endforeach; ?></div></div></div></div>
<div class="alert alert-light border mt-4 small">API keys and database credentials are intentionally not editable here. Configure them in <code>app/config/local.php</code>.</div>
<button class="btn btn-royal px-4">Save settings</button></form>
<?php include APP_PATH . '/includes/footer.php';
