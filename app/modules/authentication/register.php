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
<div class="auth-card">
  <div class="text-center mb-3"><a href="<?= url() ?>"><?= site_logo_html() ?></a></div>
  <h1 class="h3 text-center font-display">Create account</h1>
  <p class="text-center text-muted">Join us today</p>
  <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" class="needs-validation" novalidate data-once>
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label" for="full_name">Full name</label><input class="form-control" id="full_name" name="full_name" minlength="3" maxlength="100" value="<?= e(old('full_name')) ?>" required autocomplete="name"><div class="invalid-feedback">Enter your full name.</div></div>
    <div class="mb-3"><label class="form-label" for="email">Email</label><input type="email" class="form-control" id="email" name="email" value="<?= e(old('email')) ?>" required autocomplete="email"><div class="invalid-feedback">Enter a valid email address.</div></div>
    <div class="mb-3"><label class="form-label" for="phone">Phone number</label><input type="tel" class="form-control" id="phone" name="phone" pattern="\+?[0-9][0-9\s\-]{8,16}" value="<?= e(old('phone')) ?>" required autocomplete="tel" placeholder="03XX XXXXXXX"><div class="invalid-feedback">Enter a valid phone number.</div></div>
    <div class="mb-3"><label class="form-label" for="password">Password</label><input type="password" class="form-control" id="password" name="password" minlength="8" maxlength="72" pattern="(?=.*[A-Za-z])(?=.*[0-9]).{8,}" required autocomplete="new-password"><div class="form-text">At least 8 characters with letters and numbers.</div><div class="invalid-feedback">Use 8+ characters with letters and numbers.</div></div>
    <div class="mb-3"><label class="form-label" for="confirm_password">Confirm password</label><input type="password" class="form-control" id="confirm_password" name="confirm_password" data-match="#password" required autocomplete="new-password"><div class="invalid-feedback">Passwords must match.</div></div>
    <button class="btn btn-royal w-100 py-2" type="submit">Create account</button>
  </form>
  <p class="text-center small mt-3 mb-0">Already have an account? <a href="<?= url('login') ?>">Log in</a></p>
</div>
<?php include APP_PATH . '/includes/footer.php';
