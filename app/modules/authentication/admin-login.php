<?php
if (is_logged_in()) redirect(is_admin() ? 'admin/dashboard' : 'customer/dashboard');
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(post('email')); $pass = $_POST['password'] ?? '';
    if (login_locked($email)) {
        $errors[] = 'Too many failed attempts. Please try again later.';
    } else {
        $u = db_row("SELECT * FROM users WHERE email = ? AND role = 'admin' AND status = 'active'", [$email]);
        if ($u && password_verify($pass, $u['password_hash'])) {
            login_clear($email);
            login_user($u, false);
            redirect('admin/dashboard');
        }
        login_failed($email);
        $errors[] = 'Invalid administrator credentials.';
    }
}
$page_title = 'Admin login'; $layout = 'auth';
include APP_PATH . '/includes/header.php';
?>
<div class="auth-card">
  <div class="text-center mb-3"><?= site_logo_html() ?></div>
  <h1 class="h3 text-center font-display">Admin sign in</h1>
  <p class="text-center text-muted small">Authorised staff only</p>
  <?php include APP_PATH . '/includes/alerts.php'; foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" class="needs-validation" novalidate>
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label" for="email">Email</label><input type="email" class="form-control" id="email" name="email" required autocomplete="username"></div>
    <div class="mb-3"><label class="form-label" for="password">Password</label><input type="password" class="form-control" id="password" name="password" required autocomplete="current-password"></div>
    <button class="btn btn-royal w-100 py-2" type="submit">Sign in</button>
  </form>
  <p class="text-center small mt-3 mb-0"><a href="<?= url('login') ?>" class="text-muted">Customer login</a></p>
</div>
<?php include APP_PATH . '/includes/footer.php';
