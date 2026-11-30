<?php
require APP_PATH . '/middleware/admin-auth.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (in_array(post('status'), ['new', 'read', 'resolved'], true)) db_exec("UPDATE contact_messages SET status = ? WHERE id = ?", [post('status'), (int)post('id')]);
    redirect('admin/messages?tab=contact' . (get('status') ? '&status=' . urlencode(get('status')) : ''));
}
redirect('admin/messages?tab=contact' . ((int)get('read') ? '&read=' . (int)get('read') : '') . (get('status') ? '&status=' . urlencode(get('status')) : ''));
