<?php
/* Helpers for the AJAX chat (customer <-> admin messages) */
function chat_day_label($ts) {
    $d = date('Y-m-d', $ts);
    if ($d === date('Y-m-d')) return 'Today';
    if ($d === date('Y-m-d', strtotime('-1 day'))) return 'Yesterday';
    return date('d M Y', $ts);
}
function chat_msg($m) {
    $ts = strtotime($m['created_at']);
    return ['id' => (int)$m['id'], 'role' => $m['sender_role'], 'body' => $m['body'], 'time' => date('g:i A', $ts), 'dkey' => date('Y-m-d', $ts), 'day' => chat_day_label($ts)];
}
function chat_conversation($cid, $role, $uid) {
    if ($role === 'admin') return db_row("SELECT * FROM conversations WHERE id = ?", [(int)$cid]);
    return db_row("SELECT * FROM conversations WHERE id = ? AND user_id = ?", [(int)$cid, (int)$uid]);
}
function chat_conversations($role, $uid) {
    $other = $role === 'admin' ? 'customer' : 'admin';
    $last = "(SELECT body FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1)";
    $lastId = "(SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id)";   // number of messages (lets the page notice a missing one)
    $unread = "(SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.sender_role = '$other' AND m.is_read = 0)";
    if ($role === 'admin') $rows = db_all("SELECT c.*, u.full_name, u.profile_image, $unread AS unread, $last AS last_body, $lastId AS last_id FROM conversations c JOIN users u ON u.id = c.user_id ORDER BY c.updated_at DESC, c.id DESC LIMIT 100");
    else $rows = db_all("SELECT c.*, $unread AS unread, $last AS last_body, $lastId AS last_id FROM conversations c WHERE c.user_id = ? ORDER BY c.updated_at DESC, c.id DESC", [(int)$uid]);
    $out = [];
    foreach ($rows as $c) {
        $ts = strtotime($c['updated_at']);
        $out[] = ['id' => (int)$c['id'], 'title' => $role === 'admin' ? $c['full_name'] : $c['subject'], 'sub' => $role === 'admin' ? $c['subject'] : '',
                  'last' => mb_strimwidth(str_replace(["\r", "\n"], ' ', (string)$c['last_body']), 0, 60, '...'),
                  'time' => date('Y-m-d') === date('Y-m-d', $ts) ? date('g:i A', $ts) : date('d M', $ts), 'unread' => (int)$c['unread'], 'status' => $c['status'], 'count' => (int)$c['last_id'],
                  'avatar' => ($role === 'admin' && !empty($c['profile_image'])) ? upload_url($c['profile_image']) : ''];
    }
    return $out;
}

/* Header details of one conversation (null when the person may not see it) */
function chat_conv_info($cid, $role, $uid) {
    $sql = "SELECT c.*, u.full_name, u.email, u.profile_image, b.reference FROM conversations c JOIN users u ON u.id = c.user_id LEFT JOIN bookings b ON b.id = c.booking_id WHERE c.id = ?";
    $params = [(int)$cid];
    if ($role !== 'admin') { $sql .= " AND c.user_id = ?"; $params[] = (int)$uid; }
    $c = db_row($sql, $params);
    if (!$c) return null;
    $site = setting('site_name', APP_NAME);
    return ['id' => (int)$c['id'], 'status' => $c['status'], 'ref' => (string)($c['reference'] ?? ''),
            'ref_url' => !empty($c['reference']) ? ($role === 'admin' ? 'admin/booking/' : 'customer/booking/') . (int)$c['booking_id'] : '',
            'title' => $role === 'admin' ? $c['full_name'] : $c['subject'],
            'sub' => $role === 'admin' ? $c['subject'] . ' · ' . $c['email'] : $site . ' Support Team',
            'peer' => $role === 'admin' ? $c['full_name'] : $site . ' Support',
            'avatar' => ($role === 'admin' && !empty($c['profile_image'])) ? upload_url($c['profile_image']) : ''];   // '' = no photo -> initial letter
}
