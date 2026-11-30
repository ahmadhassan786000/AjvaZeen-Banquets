<?php
// Shared by the customer and admin profile pages. $layout is set by the caller (defaults to customer).
if (!isset($layout)) { require APP_PATH . '/middleware/auth.php'; $layout = 'customer'; }
$user = current_user();
$full = db_row("SELECT * FROM users WHERE id = ?", [$user['id']]);
$self = $layout . '/profile';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action');
    if ($action === 'details') {
        $name = post('full_name'); $phone = post('phone');
        $errs = clean_errors([v_text($name, 'Full name', 3, 100), v_phone($phone)]);
        if ($errs) foreach ($errs as $er) flash('danger', $er);
        else { db_exec("UPDATE users SET full_name = ?, phone = ? WHERE id = ?", [$name, $phone, $user['id']]); flash('success', 'Profile updated.'); }
    } elseif ($action === 'email') {
        // Email is a sign-in credential: require the current password as verification
        $email = strtolower(post('email'));
        if (!password_verify($_POST['current_password'] ?? '', $full['password_hash'])) flash('danger', 'Current password is incorrect.');
        elseif (v_email($email) !== '') flash('danger', v_email($email));
        elseif (db_val("SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?", [$email, $user['id']])) flash('danger', 'That email is already in use.');
        else { db_exec("UPDATE users SET email = ? WHERE id = ?", [$email, $user['id']]); flash('success', 'Email updated.'); }
    } elseif ($action === 'password') {
        $new = $_POST['new_password'] ?? '';
        if (!password_verify($_POST['current_password'] ?? '', $full['password_hash'])) flash('danger', 'Current password is incorrect.');
        elseif (($e1 = v_password($new)) !== '') flash('danger', $e1);
        elseif ($new !== ($_POST['confirm_password'] ?? '')) flash('danger', 'New passwords do not match.');
        else {
            db_exec("UPDATE users SET password_hash = ? WHERE id = ?", [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            db_exec("DELETE FROM remember_tokens WHERE user_id = ?", [$user['id']]);
            session_regenerate_id(true);
            flash('success', 'Password changed.');
        }
    } elseif ($action === 'photo') {
        [$ok, $res] = save_upload($_FILES['photo'] ?? null, 'profiles');
        if ($ok) { delete_upload($full['profile_image']); db_exec("UPDATE users SET profile_image = ? WHERE id = ?", [$res, $user['id']]); flash('success', 'Profile photo updated.'); }
        else flash('danger', $res);
    }
    redirect($self);
}
$page_title = 'My Profile';
include APP_PATH . '/includes/header.php';
page_head('My Profile', 'Manage your account details');
?>
<div class="row g-4">
  <div class="col-lg-4"><div class="card text-center p-4"><img src="<?= e(user_avatar($full)) ?>" class="avatar-lg mx-auto mb-3" alt="">
    <h2 class="h5 mb-0"><?= e($full['full_name']) ?></h2><div class="text-muted small"><?= e($full['email']) ?></div><div class="small text-muted mb-3">Member since <?= fmt_date($full['created_at']) ?></div>
    <form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="photo"><input type="file" class="form-control form-control-sm mb-2" name="photo" accept=".jpg,.jpeg,.png,.webp" required aria-label="Profile photo"><button class="btn btn-outline-royal btn-sm w-100">Upload photo</button></form></div></div>
  <div class="col-lg-8">
    <div class="card mb-4"><div class="card-header">Personal details</div><div class="card-body"><form method="post" class="row g-3 needs-validation" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="details">
      <div class="col-md-6"><label class="form-label" for="full_name">Full name</label><input class="form-control" id="full_name" name="full_name" value="<?= e($full['full_name']) ?>" required maxlength="100"></div>
      <div class="col-md-6"><label class="form-label" for="phone">Phone</label><input class="form-control" id="phone" name="phone" value="<?= e($full['phone']) ?>" required></div>
      <div class="col-12"><button class="btn btn-royal">Save details</button></div></form></div></div>
    <div class="card mb-4"><div class="card-header">Change email</div><div class="card-body"><form method="post" class="row g-3 needs-validation" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="email">
      <div class="col-md-6"><label class="form-label" for="email">New email</label><input type="email" class="form-control" id="email" name="email" value="<?= e($full['email']) ?>" required></div>
      <div class="col-md-6"><label class="form-label" for="cp1">Current password (verification)</label><input type="password" class="form-control" id="cp1" name="current_password" required autocomplete="current-password"></div>
      <div class="col-12"><button class="btn btn-royal">Update email</button></div></form></div></div>
    <div class="card"><div class="card-header">Change password</div><div class="card-body"><form method="post" class="row g-3 needs-validation" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="password">
      <div class="col-12"><label class="form-label" for="cp2">Current password</label><input type="password" class="form-control" id="cp2" name="current_password" required autocomplete="current-password"></div>
      <div class="col-md-6"><label class="form-label" for="np">New password</label><input type="password" class="form-control" id="np" name="new_password" minlength="8" required autocomplete="new-password"></div>
      <div class="col-md-6"><label class="form-label" for="npc">Confirm new password</label><input type="password" class="form-control" id="npc" name="confirm_password" data-match="#np" required autocomplete="new-password"></div>
      <div class="col-12"><button class="btn btn-royal">Change password</button></div></form></div></div>
  </div>
</div>
<?php include APP_PATH . '/includes/footer.php';
