<?php
require APP_PATH . '/middleware/guest.php';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = post('full_name'); $email = strtolower(post('email')); $phone = post('phone');
    $pass = $_POST['password'] ?? ''; $pass2 = $_POST['confirm_password'] ?? '';
    $errors = clean_errors([v_text($name, 'Full name', 3, 100), v_email($email), v_phone($phone), v_password($pass)]);
    if ($pass !== $pass2) $errors[] = 'Passwords do not match.';
    if (!$errors && db_val("SELECT COUNT(*) FROM users WHERE email = ?", [$email]) > 0) $errors[] = 'An account with this email already exists.';
    if (!$errors) {
        // Role is ALWAYS customer for public registration
        $id = db_insert("INSERT INTO users (full_name, email, phone, password_hash, role, status) VALUES (?,?,?,?, 'customer', 'active')",
                        [$name, $email, $phone, password_hash($pass, PASSWORD_DEFAULT)]);
        notify($id, 'Welcome to ' . setting('site_name', APP_NAME), 'Your account is ready. Explore banquets and plan your first event.', 'customer/banquets', 'success');
        flash('success', 'Account created successfully. Please log in.');
        redirect('login');
    }
}
$page_title = 'Create account'; $layout = 'auth';
include APP_PATH . '/includes/header.php';
?>
<div class="signup-shell">
  <aside class="login-brand signup-brand" aria-label="<?= e(setting('site_name', APP_NAME)) ?> account registration">
    <a class="login-brand-logo" href="<?= url() ?>" aria-label="<?= e(setting('site_name', APP_NAME)) ?> home"><?= site_logo_html(true) ?></a>
    <div class="login-brand-copy">
      <p class="login-eyebrow">Create your account</p>
      <h2 class="font-display">Begin planning<br>beautiful moments.</h2>
      <ul class="login-benefits">
        <li><i class="bi bi-building-check" aria-hidden="true"></i><span>Discover venues that fit your occasion</span></li>
        <li><i class="bi bi-calendar-heart" aria-hidden="true"></i><span>Keep every celebration detail together</span></li>
        <li><i class="bi bi-calculator" aria-hidden="true"></i><span>Plan confidently and manage costs</span></li>
      </ul>
    </div>
    <div class="login-arch login-arch-outer" aria-hidden="true"></div>
    <div class="login-arch login-arch-inner" aria-hidden="true"></div>
  </aside>

  <section class="login-form-panel signup-form-panel" aria-labelledby="signup-heading">
    <div class="login-form-inner signup-form-inner">
      <header class="login-heading signup-heading">
        <h1 id="signup-heading" class="font-display">Create account</h1>
        <p>Join us to plan and manage your events.</p>
      </header>

      <?php foreach ($errors as $er): ?><div class="alert alert-danger alert-dismissible fade show py-2" role="alert"><?= e($er) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div><?php endforeach; ?>

      <form method="post" class="login-form signup-form needs-validation" novalidate data-once>
        <?= csrf_field() ?>
        <div class="signup-field-full">
          <div class="login-field">
            <label class="form-label" for="full_name">Full name</label>
            <div class="signup-input-wrap"><i class="bi bi-person" aria-hidden="true"></i><input class="form-control" id="full_name" name="full_name" minlength="3" maxlength="100" value="<?= e(old('full_name')) ?>" required autocomplete="name" placeholder="Your full name"></div>
            <div class="invalid-feedback">Enter your full name.</div>
          </div>
        </div>
        <div class="signup-field-row">
          <div class="login-field">
            <label class="form-label" for="email">Email address</label>
            <div class="signup-input-wrap"><i class="bi bi-envelope" aria-hidden="true"></i><input type="email" class="form-control" id="email" name="email" value="<?= e(old('email')) ?>" required autocomplete="email" placeholder="you@example.com"></div>
            <div class="invalid-feedback">Enter a valid email address.</div>
          </div>
          <div class="login-field">
            <label class="form-label" for="phone">Phone number</label>
            <div class="signup-input-wrap"><i class="bi bi-phone" aria-hidden="true"></i><input type="tel" class="form-control" id="phone" name="phone" pattern="\+?[0-9][0-9\s\-]{8,16}" value="<?= e(old('phone')) ?>" required autocomplete="tel" placeholder="03XX XXXXXXX"></div>
            <div class="invalid-feedback">Enter a valid phone number.</div>
          </div>
        </div>
        <div class="signup-field-row">
          <div class="login-field">
            <label class="form-label" for="password">Password</label>
            <div class="signup-input-wrap signup-password-wrap">
              <i class="bi bi-lock" aria-hidden="true"></i>
              <div class="input-group">
                <input type="password" class="form-control" id="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password" placeholder="Create a password">
                <button class="btn login-password-toggle" type="button" data-toggle-password="#password" aria-label="Show password"><i class="bi bi-eye" aria-hidden="true"></i></button>
              </div>
            </div>
            <div class="form-text">At least 8 characters.</div>
            <div class="invalid-feedback">Password must be at least 8 characters.</div>
          </div>
          <div class="login-field">
            <label class="form-label" for="confirm_password">Confirm password</label>
            <div class="signup-input-wrap signup-password-wrap">
              <i class="bi bi-shield-lock" aria-hidden="true"></i>
              <div class="input-group">
                <input type="password" class="form-control" id="confirm_password" name="confirm_password" data-match="#password" required autocomplete="new-password" placeholder="Repeat your password">
                <button class="btn login-password-toggle" type="button" data-toggle-password="#confirm_password" aria-label="Show confirm password"><i class="bi bi-eye" aria-hidden="true"></i></button>
              </div>
            </div>
            <div class="invalid-feedback">Passwords must match.</div>
          </div>
        </div>
        <button class="btn btn-royal login-submit signup-submit" type="submit">Create account <i class="bi bi-arrow-right-short" aria-hidden="true"></i></button>
      </form>

      <footer class="login-footer signup-footer">
        <p>Already have an account? <a href="<?= url('login') ?>">Log in</a></p>
      </footer>
    </div>
  </section>
</div>
<?php include APP_PATH . '/includes/footer.php';
