<?php
require APP_PATH . '/middleware/guest.php';
$done = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(post('email'));
    if (v_email($email) === '') {
        if (MAIL_ENABLED) {
            $u = db_row("SELECT id, status, role FROM users WHERE email = ?", [$email]);
            if ($u && $u['status'] === 'active' && $u['role'] === ROLE_CUSTOMER) {
                $token = bin2hex(random_bytes(32));
                db_exec("UPDATE users SET reset_token_hash = ?, reset_expires = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = ?", [hash('sha256', $token), $u['id']]);
                $link = (!empty($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . url('reset-password') . '?email=' . urlencode($email) . '&token=' . $token;
                send_mail($email, 'Reset your AjvaZeen password', "Open this link within one hour to choose a new password:\n$link\n\nIf you did not request this, ignore this email.");
            }
        }
        $done = true;   // same answer whether or not the account exists
    }
}
$page_title = 'Forgot password'; $layout = 'auth';
include APP_PATH . '/includes/header.php';
?>
<div class="auth-card">
  <div class="text-center mb-3"><a href="<?= url() ?>"><?= site_logo_html() ?></a></div>
  <h1 class="h3 text-center font-display">Forgot password</h1>
  <?php if (!MAIL_ENABLED): ?>
    <div class="alert alert-warning small">Email delivery is not configured on this server, so password reset emails cannot be sent. Please contact <?= e(setting('contact_email')) ?> or call <?= e(setting('contact_phone')) ?> and our team will reset your password.</div>
  <?php elseif ($done): ?>
    <div class="alert alert-success small">If an account exists for that email, a reset link has been sent. It is valid for one hour.</div>
  <?php else: ?>
    <p class="text-center text-muted">Enter your email and we will send a reset link.</p>
    <form method="post" class="login-form needs-validation" novalidate>
      <?= csrf_field() ?>
      <div class="login-field"><label class="form-label" for="email">Email</label><div class="login-input-wrap"><i class="bi bi-envelope" aria-hidden="true"></i><input type="email" class="form-control" id="email" name="email" required placeholder="you@example.com"></div><div class="invalid-feedback">Enter a valid email address.</div></div>
      <button class="btn btn-royal login-submit" type="submit">Send reset link</button>
    </form>
  <?php endif; ?>
  <p class="text-center small mt-3 mb-0"><a href="<?= url('login') ?>">Back to login</a></p>
</div>
<?php include APP_PATH . '/includes/footer.php';
