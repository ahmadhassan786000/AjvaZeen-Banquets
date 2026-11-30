<?php
require APP_PATH . '/middleware/auth.php';
$user = current_user();
$cid = (int)($route_params[1] ?? 0);
$myBookings = db_all("SELECT id, reference FROM bookings WHERE user_id = ? ORDER BY created_at DESC", [$user['id']]);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'new') {   // replies are sent with AJAX (api/chat-send)
    csrf_check();
    $subject = post('subject'); $body = post('body'); $bk = (int)post('booking_id');
    $errs = clean_errors([v_text($subject, 'Subject', 3, 150), v_text($body, 'Message', 2, 3000)]);
    if ($bk && !db_val("SELECT COUNT(*) FROM bookings WHERE id = ? AND user_id = ?", [$bk, $user['id']])) $errs[] = 'Invalid booking.';
    if ($errs) { foreach ($errs as $er) flash('danger', $er); redirect('customer/messages'); }
    $c = db_insert("INSERT INTO conversations (user_id, booking_id, subject) VALUES (?,?,?)", [$user['id'], $bk ?: null, $subject]);
    send_message($c, $user['id'], 'customer', $body);
    notify_admins('New message', $user['full_name'] . ': ' . $subject, 'admin/messages/' . $c, 'info');
    redirect('customer/messages/' . $c);
}
$msgs = []; $info = null;
if ($cid) {
    $info = chat_conv_info($cid, 'customer', $user['id']);
    if (!$info) not_found();
    db_exec("UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND sender_role = 'admin'", [$cid]);
    $msgs = array_map('chat_msg', db_all("SELECT * FROM messages WHERE conversation_id = ? ORDER BY id", [$cid]));
}
$chatCfg = ['role' => 'customer', 'base' => 'customer/messages', 'convId' => $cid, 'conv' => $info, 'convs' => chat_conversations('customer', $user['id']), 'msgs' => $msgs, 'peerIcon' => 'bi-headset'];
$chatNewBtn = '<button class="btn btn-royal btn-sm" data-bs-toggle="modal" data-bs-target="#newMsgModal"><i class="bi bi-plus-lg"></i> New</button>';
$chatBlank = 'Select a conversation or start a new one.';
$page_title = 'Messages'; $layout = 'customer'; $page_scripts = ['chat.js'];
include APP_PATH . '/includes/header.php';
page_head('Messages', 'Chat with ' . setting('site_name', APP_NAME) . ' support');
include APP_PATH . '/includes/chat-ui.php';
?>
<div class="modal fade" id="newMsgModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form method="post" class="modal-content needs-validation" novalidate data-once><?= csrf_field() ?><input type="hidden" name="action" value="new">
  <div class="modal-header"><h5 class="modal-title">New message</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
  <div class="modal-body row g-3">
    <div class="col-12"><label class="form-label" for="nmSubject">Subject</label><input class="form-control" id="nmSubject" name="subject" required minlength="3" maxlength="150"></div>
    <div class="col-12"><label class="form-label" for="nmBooking">Related booking</label><select class="form-select" id="nmBooking" name="booking_id"><option value="">General question</option><?php foreach ($myBookings as $b): ?><option value="<?= $b['id'] ?>">Booking <?= e($b['reference']) ?></option><?php endforeach; ?></select></div>
    <div class="col-12"><label class="form-label" for="nmBody">Message</label><textarea class="form-control" id="nmBody" name="body" rows="4" required minlength="2" maxlength="3000"></textarea></div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-royal" type="submit">Send</button></div>
</form></div></div>
<?php if (!$cid && !$chatCfg['convs']): ?><script>window.addEventListener('load', function () { var m = document.getElementById('newMsgModal'); if (m && window.bootstrap) bootstrap.Modal.getOrCreateInstance(m).show(); });</script><?php endif; ?>
<?php include APP_PATH . '/includes/footer.php';
