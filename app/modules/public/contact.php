<?php
$page_title = 'Contact Us'; $layout = 'public';
$user = current_user();
$contactUser = $user && $user['role'] === ROLE_CUSTOMER ? $user : null;
$errors = []; $sent = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = $user ? $user['full_name'] : post('name'); $email = $user ? $user['email'] : post('email'); $subject = post('subject'); $msg = post('message');
    $errors = clean_errors([v_text($name, 'Name', 2, 100), v_email($email), v_text($subject, 'Subject', 3, 150), v_text($msg, 'Message', 10, 3000)]);
    if (!$errors && !empty($_POST['website'])) $errors[] = 'Submission rejected.';   // honeypot
    if (!$errors && (int)db_val("SELECT COUNT(*) FROM contact_messages WHERE email = ? AND created_at > (NOW() - INTERVAL 10 MINUTE)", [$email]) >= 3) $errors[] = 'Too many messages. Please wait a few minutes.';
    if (!$errors) {
        db_insert("INSERT INTO contact_messages (name, email, subject, message) VALUES (?,?,?,?)", [$name, $email, $subject, $msg]);
        if ($contactUser) {
            $conversationId = get_or_create_conversation($contactUser['id'], null, 'General question');
            send_message($conversationId, $contactUser['id'], 'customer', $subject . "\n\n" . $msg);
            notify_admins('New contact message', $name . ': ' . $subject, 'admin/messages/' . $conversationId, 'info');
        } else {
            notify_admins('New contact message', $subject . ' - from ' . $name, 'admin/messages?tab=contact', 'info');
        }
        flash('success', 'Thank you! Your message has been sent. We will get back to you soon.');
        redirect($contactUser ? 'customer/messages/' . $conversationId : 'contact');
    }
}
include APP_PATH . '/includes/header.php';
page_banner('Contact Us', 'We are happy to help with your event');
?>
<section class="section"><div class="container"><div class="row g-4">
  <div class="col-lg-7"><div class="card p-4">
    <h2 class="h4 font-display">Send us a message</h2>
    <?php foreach ($errors as $er): ?><div class="alert alert-danger alert-dismissible fade show py-2" role="alert"><?= e($er) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div><?php endforeach; ?>
    <form method="post" class="needs-validation" novalidate data-once><?= csrf_field() ?>
      <div class="d-none"><input name="website" tabindex="-1" autocomplete="off"></div>
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="name">Name</label><div class="<?= $user ? 'account-fixed-field' : '' ?>"><input class="form-control <?= $user ? 'account-fixed-input' : '' ?>" id="name" name="name" value="<?= e($user ? $user['full_name'] : old('name')) ?>" required maxlength="100" <?= $user ? 'readonly' : '' ?>><?php if ($user): ?><i class="bi bi-lock-fill account-fixed-icon" aria-hidden="true"></i><?php endif; ?></div><?php if ($user): ?><small class="account-fixed-hint">Fixed from your account</small><?php endif; ?></div>
        <div class="col-md-6"><label class="form-label" for="email">Email</label><div class="<?= $user ? 'account-fixed-field' : '' ?>"><input type="email" class="form-control <?= $user ? 'account-fixed-input' : '' ?>" id="email" name="email" value="<?= e($user ? $user['email'] : old('email')) ?>" required <?= $user ? 'readonly' : '' ?>><?php if ($user): ?><i class="bi bi-lock-fill account-fixed-icon" aria-hidden="true"></i><?php endif; ?></div><?php if ($user): ?><small class="account-fixed-hint">Fixed from your account</small><?php endif; ?></div>
        <div class="col-12"><label class="form-label" for="subject">Subject</label><input class="form-control" id="subject" name="subject" value="<?= e(old('subject')) ?>" required minlength="3" maxlength="150"></div>
        <div class="col-12"><label class="form-label" for="message">Message</label><textarea class="form-control" id="message" name="message" rows="5" required minlength="10" maxlength="3000"><?= e(old('message')) ?></textarea></div>
        <div class="col-12"><button class="btn btn-royal px-4" type="submit">Send message</button></div>
      </div>
    </form></div></div>
  <div class="col-lg-5">
    <div class="card p-4 mb-3"><h2 class="h5 font-display">Contact information</h2>
      <p class="mb-2"><i class="bi bi-geo-alt text-gold"></i> <?= e(setting('business_address')) ?></p>
      <p class="mb-2"><i class="bi bi-telephone text-gold"></i> <?= e(setting('contact_phone')) ?></p>
      <p class="mb-0"><i class="bi bi-envelope text-gold"></i> <?= e(setting('contact_email')) ?></p></div>
    <?php $map = setting('contact_map_embed'); if ($map && str_starts_with($map, 'https://www.google.com/maps')): ?>
      <div class="ratio ratio-4x3 rounded-4 overflow-hidden shadow-sm"><iframe src="<?= e($map) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Map"></iframe></div>
    <?php endif; ?>
  </div>
</div></div></section>
<?php include APP_PATH . '/includes/footer.php';
