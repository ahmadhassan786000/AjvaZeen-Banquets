<?php
require APP_PATH . '/middleware/guest.php';
$email = strtolower(get('email')); $token = get('token');
$user = null;
if ($email && $token) {
    $user = db_row("SELECT id, reset_token_hash FROM users WHERE email = ? AND reset_expires > NOW() AND reset_token_hash IS NOT NULL", [$email]);
    if ($user && !hash_equals($user['reset_token_hash'], hash('sha256', $token))) $user = null;
}
$errors = [];
if ($user && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $pass = $_POST['password'] ?? '';
    $errors = clean_errors([v_password($pass)]);
    if ($pass !== ($_POST['confirm_password'] ?? '')) $errors[] = 'Passwords do not match.';
    if (!$errors) {
        db_exec("UPDATE users SET password_hash = ?, reset_token_hash = NULL, reset_expires = NULL WHERE id = ?", [password_hash($pass, PASSWORD_DEFAULT), $user['id']]);
        db_exec("DELETE FROM remember_tokens WHERE user_id = ?", [$user['id']]);
        flash('success', 'Password updated. You can log in now.');
        redirect('login');
    }
}
$page_title = 'Reset password'; $layout = 'auth';
include APP_PATH . '/includes/header.php';
?>
<div class="auth-card">
  <div class="text-center mb-3"><?= site_logo_html() ?></div>
  <h1 class="h3 text-center font-display">Choose a new password</h1>
  <?php if (!$user): ?>
    <div class="alert alert-danger">This reset link is invalid or has expired.</div>
    <a class="btn btn-royal w-100" href="<?= url('forgot-password') ?>">Request a new link</a>
  <?php else: foreach ($errors as $er): ?><div class="alert alert-danger alert-dismissible fade show py-2" role="alert"><?= e($er) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div><?php endforeach; ?>
    <form method="post" class="login-form needs-validation" novalidate>
      <?= csrf_field() ?>
      <div class="login-field"><label class="form-label" for="password">New password</label><div class="login-input-wrap"><i class="bi bi-lock" aria-hidden="true"></i><input type="password" class="form-control" id="password" name="password" minlength="8" required placeholder="At least 8 characters"></div><div class="invalid-feedback">Password must be at least 8 characters.</div></div>
      <div class="login-field"><label class="form-label" for="cp">Confirm password</label><div class="login-input-wrap"><i class="bi bi-shield-lock" aria-hidden="true"></i><input type="password" class="form-control" id="cp" name="confirm_password" data-match="#password" required placeholder="Repeat your password"></div><div class="invalid-feedback">Passwords must match.</div></div>
      <button class="btn btn-royal login-submit" type="submit">Update password</button>
    </form>
  <?php endif; ?>
</div>
<?php include APP_PATH . '/includes/footer.php';
