<?php
require APP_PATH . '/middleware/guest.php';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(post('email')); $pass = $_POST['password'] ?? '';
    if (v_email($email) !== '' || $pass === '') {
        $errors[] = 'Enter your email and password.';
    } elseif (login_locked($email)) {
        $errors[] = 'Too many failed attempts. Please try again in ' . LOGIN_LOCK_MINUTES . ' minutes.';
    } else {
        $u = db_row("SELECT * FROM users WHERE email = ?", [$email]);
        if ($u && password_verify($pass, $u['password_hash'])) {
            if ($u['role'] === ROLE_ADMIN) {
                $errors[] = 'Administrator accounts must sign in from the admin login page.';
            } elseif ($u['status'] !== 'active') {
                $errors[] = 'Your account is deactivated. Please contact support.';
            } else {
                login_clear($email);
                login_user($u, !empty($_POST['remember']));
                if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) db_exec("UPDATE users SET password_hash = ? WHERE id = ?", [password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
                $to = $_SESSION['after_login'] ?? ''; unset($_SESSION['after_login']);
                if ($to && BASE_URL !== '' && str_starts_with($to, BASE_URL . '/customer')) $to = substr($to, strlen(BASE_URL));
                if (!$to || !str_starts_with(ltrim($to, '/'), 'customer')) $to = 'customer/dashboard';
                flash('success', 'Welcome back, ' . $u['full_name'] . '!');
                redirect($to);
            }
        } else {
            login_failed($email);
            $errors[] = 'Invalid email or password.';
        }
    }
}
$page_title = 'Login'; $layout = 'auth';
include APP_PATH . '/includes/header.php';
?>
<div class="auth-card">
  <div class="text-center mb-3"><a href="<?= url() ?>"><?= site_logo_html() ?></a></div>
  <h1 class="h3 text-center font-display">Welcome back</h1>
  <p class="text-center text-muted">Log in to manage your events</p>
  <?php include APP_PATH . '/includes/alerts.php'; foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" class="needs-validation" novalidate>
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label" for="email">Email</label>
      <input type="email" class="form-control" id="email" name="email" value="<?= e(old('email')) ?>" required autocomplete="email">
      <div class="invalid-feedback">Enter a valid email address.</div></div>
    <div class="mb-3"><label class="form-label" for="password">Password</label>
      <div class="input-group"><input type="password" class="form-control" id="password" name="password" required autocomplete="current-password">
        <button class="btn btn-outline-secondary" type="button" data-toggle-password="#password" aria-label="Show password"><i class="bi bi-eye"></i></button></div>
      <div class="invalid-feedback">Enter your password.</div></div>
    <div class="d-flex justify-content-between mb-3">
      <div class="form-check"><input class="form-check-input" type="checkbox" name="remember" id="remember" value="1"><label class="form-check-label small" for="remember">Remember me</label></div>
      <a class="small" href="<?= url('forgot-password') ?>">Forgot password?</a></div>
    <button class="btn btn-royal w-100 py-2" type="submit">Login</button>
  </form>
  <p class="text-center small mt-3 mb-0">New to AjvaZeen? <a href="<?= url('register') ?>">Create an account</a></p>
  <p class="text-center small mt-2 mb-0"><a href="<?= url('admin/login') ?>" class="text-muted">Admin login</a></p>
</div>
<?php include APP_PATH . '/includes/footer.php';
