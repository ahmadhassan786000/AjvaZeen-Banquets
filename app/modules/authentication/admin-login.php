<?php
if (is_logged_in()) redirect(is_admin() ? 'admin/dashboard' : 'customer/dashboard');
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(post('email')); $pass = $_POST['password'] ?? '';
    $u = db_row("SELECT * FROM users WHERE email = ? AND role = 'admin' AND status = 'active'", [$email]);
    if ($u && password_verify($pass, $u['password_hash'])) {
        login_user($u, false);
        redirect('admin/dashboard');
    }
    $errors[] = 'Invalid administrator credentials.';
}
$page_title = 'Admin login'; $layout = 'auth';
include APP_PATH . '/includes/header.php';
?>
<div class="auth-card">
  <div class="text-center mb-3"><a href="<?= url() ?>" aria-label="<?= e(setting('site_name', APP_NAME)) ?> home"><?= site_logo_html() ?></a></div>
  <h1 class="h3 text-center font-display">Admin sign in</h1>
  <p class="text-center text-muted small">Authorised staff only</p>
  <div class="login-alerts">
    <?php include APP_PATH . '/includes/alerts.php'; foreach ($errors as $er): ?><div class="alert alert-danger alert-dismissible fade show py-2" role="alert"><?= e($er) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div><?php endforeach; ?>
  </div>
  <form method="post" class="login-form needs-validation" novalidate>
    <?= csrf_field() ?>
    <div class="login-field">
      <label class="form-label" for="email">Email</label>
      <div class="login-input-wrap"><i class="bi bi-envelope" aria-hidden="true"></i><input type="email" class="form-control" id="email" name="email" value="<?= e(old('email')) ?>" required autocomplete="username" placeholder="admin@example.com"></div>
      <div class="invalid-feedback">Enter a valid email address.</div>
    </div>
    <div class="login-field">
      <label class="form-label" for="password">Password</label>
      <div class="login-input-wrap login-password-wrap">
        <i class="bi bi-lock" aria-hidden="true"></i>
        <div class="input-group">
          <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password" placeholder="Enter your password">
          <button class="btn login-password-toggle" type="button" data-toggle-password="#password" aria-label="Show password"><i class="bi bi-eye" aria-hidden="true"></i></button>
        </div>
      </div>
      <div class="invalid-feedback">Enter your password.</div>
    </div>
    <button class="btn btn-royal login-submit" type="submit">Sign in <i class="bi bi-arrow-right-short" aria-hidden="true"></i></button>
  </form>
  <p class="text-center small mt-3 mb-0"><a href="<?= url('login') ?>" class="text-muted">Customer login</a></p>
</div>
<?php include APP_PATH . '/includes/footer.php';
