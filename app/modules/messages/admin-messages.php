<?php
require APP_PATH . '/middleware/admin-auth.php';
$admin = current_user();
$cid = (int)($route_params[1] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {   // replies are sent with AJAX (api/chat-send)
    csrf_check();
    $action = post('action'); $body = post('body');
    if ($action === 'toggle') {
        db_exec("UPDATE conversations SET status = IF(status = 'open','closed','open') WHERE id = ?", [(int)post('conversation_id')]);
        redirect('admin/messages/' . (int)post('conversation_id'));
    }
    if ($action === 'new') {
        $u = db_row("SELECT id FROM users WHERE id = ? AND role = 'customer'", [(int)post('user_id')]);
        $errs = clean_errors([v_text(post('subject'), 'Subject', 3, 150), v_text($body, 'Message', 2, 3000)]);
        if ($u && !$errs) {
            $c = db_insert("INSERT INTO conversations (user_id, subject) VALUES (?,?)", [$u['id'], post('subject')]);
            send_message($c, $admin['id'], 'admin', $body);
            notify($u['id'], 'New message from support', post('subject'), 'customer/messages/' . $c, 'info');
            redirect('admin/messages/' . $c);
        }
        foreach ($errs as $er) flash('danger', $er);
        redirect('admin/messages');
    }
}
$msgs = []; $info = null;
if ($cid) {
    $info = chat_conv_info($cid, 'admin', $admin['id']);
    if (!$info) not_found();
    db_exec("UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND sender_role = 'customer'", [$cid]);
    $msgs = array_map('chat_msg', db_all("SELECT * FROM messages WHERE conversation_id = ? ORDER BY id", [$cid]));
}
$newTo = (int)get('to'); $newUser = $newTo ? db_row("SELECT id, full_name FROM users WHERE id = ? AND role = 'customer'", [$newTo]) : null;
$chatCfg = ['role' => 'admin', 'base' => 'admin/messages', 'convId' => $cid, 'conv' => $info, 'convs' => chat_conversations('admin', $admin['id']), 'msgs' => $msgs, 'peerIcon' => 'bi-person'];
$chatNewBtn = ''; $chatBlank = 'Select a conversation to reply.';
$page_title = 'Customer Messages'; $layout = 'admin'; $page_scripts = ['chat.js'];
include APP_PATH . '/includes/header.php';
page_head('Customer Messages', 'Booking questions and change requests');
include APP_PATH . '/includes/chat-ui.php';
?>
<?php if ($newUser): ?>
<div class="modal fade" id="newMsgModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form method="post" class="modal-content needs-validation" novalidate data-once><?= csrf_field() ?><input type="hidden" name="action" value="new"><input type="hidden" name="user_id" value="<?= $newUser['id'] ?>">
  <div class="modal-header"><h5 class="modal-title">New message to <?= e($newUser['full_name']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
  <div class="modal-body row g-3">
    <div class="col-12"><label class="form-label" for="nmSubject">Subject</label><input class="form-control" id="nmSubject" name="subject" required minlength="3" maxlength="150" value="<?= e(get('subject')) ?>"></div>
    <div class="col-12"><label class="form-label" for="nmBody">Message</label><textarea class="form-control" id="nmBody" name="body" rows="4" required minlength="2" maxlength="3000"></textarea></div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-royal" type="submit">Send</button></div>
</form></div></div>
<script>window.addEventListener('load', function () { var m = document.getElementById('newMsgModal'); if (m && window.bootstrap) bootstrap.Modal.getOrCreateInstance(m).show(); });</script>
<?php endif; ?>
<?php include APP_PATH . '/includes/footer.php';
