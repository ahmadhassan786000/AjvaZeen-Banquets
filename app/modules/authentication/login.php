<?php
require APP_PATH . '/middleware/guest.php';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(post('email')); $pass = $_POST['password'] ?? '';
    if (v_email($email) !== '' || $pass === '') {
        $errors[] = 'Enter your email and password.';
    } else {
        $u = db_row("SELECT * FROM users WHERE email = ?", [$email]);
        if ($u && password_verify($pass, $u['password_hash'])) {
            if ($u['status'] !== 'active') {
                $errors[] = 'Your account is deactivated. Please contact support.';
            } else {
                login_user($u, !empty($_POST['remember']));
                if ($u['role'] === ROLE_ADMIN) redirect('admin/dashboard');   // admins use this same login page
                if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) db_exec("UPDATE users SET password_hash = ? WHERE id = ?", [password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
                $to = $_SESSION['after_login'] ?? ''; unset($_SESSION['after_login']);
                if ($to && BASE_URL !== '' && str_starts_with($to, BASE_URL . '/customer')) $to = substr($to, strlen(BASE_URL));
                if (!$to || !str_starts_with(ltrim($to, '/'), 'customer')) $to = 'customer/dashboard';
                redirect($to);
            }
        } else {
            $errors[] = 'Invalid email or password.';
        }
    }
}
$page_title = 'Login'; $layout = 'auth';
include APP_PATH . '/includes/header.php';
?>
<div class="login-shell">
  <aside class="login-brand" aria-label="<?= e(setting('site_name', APP_NAME)) ?> event planning">
    <a class="login-brand-logo" href="<?= url() ?>" aria-label="<?= e(setting('site_name', APP_NAME)) ?> home"><?= site_logo_html(true) ?></a>
    <div class="login-brand-copy">
      <p class="login-eyebrow">Plan beautifully</p>
      <h2 class="font-display">Every celebration,<br>thoughtfully planned.</h2>
      <ul class="login-benefits">
        <li><i class="bi bi-building-check" aria-hidden="true"></i><span>Discover venues that fit your occasion</span></li>
        <li><i class="bi bi-cloud-sun" aria-hidden="true"></i><span>Plan confidently with weather guidance</span></li>
        <li><i class="bi bi-calculator" aria-hidden="true"></i><span>Keep every event cost under control</span></li>
      </ul>
    </div>
    <div class="login-arch login-arch-outer" aria-hidden="true"></div>
    <div class="login-arch login-arch-inner" aria-hidden="true"></div>
  </aside>

  <section class="login-form-panel" aria-labelledby="login-heading">
    <div class="login-form-inner">
      <header class="login-heading">
        <h1 id="login-heading" class="font-display">Log in to your account</h1>
        <p>Manage bookings and keep every detail in place.</p>
      </header>

      <div class="login-alerts">
        <?php include APP_PATH . '/includes/alerts.php'; ?>
        <?php foreach ($errors as $er): ?><div class="alert alert-danger alert-dismissible fade show py-2" role="alert"><?= e($er) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div><?php endforeach; ?>
      </div>

      <form method="post" class="login-form needs-validation" novalidate>
        <?= csrf_field() ?>
        <div class="login-field">
          <label class="form-label" for="email">Email address</label>
          <div class="login-input-wrap"><i class="bi bi-envelope" aria-hidden="true"></i><input type="email" class="form-control" id="email" name="email" value="<?= e(old('email')) ?>" required autocomplete="email" placeholder="you@example.com"></div>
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
        <div class="login-options">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1"<?= !empty($_POST['remember']) ? ' checked' : '' ?>>
            <label class="form-check-label" for="remember">Remember me</label>
          </div>
        </div>
        <button class="btn btn-royal login-submit" type="submit">Login <i class="bi bi-arrow-right-short" aria-hidden="true"></i></button>
      </form>

      <footer class="login-footer">
        <p>New to <?= e(setting('site_name', APP_NAME)) ?>? <a href="<?= url('register') ?>">Create an account</a></p>
      </footer>
    </div>
  </section>
</div>
<?php include APP_PATH . '/includes/footer.php';
