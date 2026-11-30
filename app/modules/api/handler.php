<?php
// JSON API used by the reservation form, simulator, builder, weather page and notification bell
require_once APP_PATH . '/modules/weather/weather-service.php';

$name = $route_params[0] ?? '';
if (!is_logged_in()) json_out(['ok' => false, 'error' => 'Please log in again.'], 401);
$user = current_user();

$body = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $raw = file_get_contents('php://input');
    $body = json_decode($raw, true);
    if (!is_array($body)) $body = $_POST;
}

function api_input($a) {
    return [
        'banquet_id' => (int)($a['banquet_id'] ?? 0), 'guests' => (int)($a['guests'] ?? 0),
        'event_date' => (string)($a['event_date'] ?? ''), 'start' => (string)($a['start'] ?? ''), 'end' => (string)($a['end'] ?? ''),
        'package_id' => (int)($a['package_id'] ?? 0), 'services' => clean_selection($a['services'] ?? []),
        'convenience' => clean_selection($a['convenience'] ?? []), 'services_only' => !empty($a['services_only']),
    ];
}

switch ($name) {
    case 'estimate':
        if (!is_customer() && !is_admin()) json_out(['ok' => false], 403);
        $in = api_input($body);
        $est = calc_estimate($in, false);
        $est['availability'] = null;
        if (!$in['services_only'] && $est['ok'] && v_date($in['event_date']) === '') {
            $c = booking_conflict($in['banquet_id'], $in['event_date'], $in['start'], $in['end']);
            $est['availability'] = ['available' => $c === '', 'message' => $c ?: 'The banquet is available for this slot (pending requests are not counted as reservations).'];
        }
        json_out($est);

    case 'availability':
        $in = api_input($body);
        $errs = clean_errors([v_date($in['event_date']), v_time($in['start']), v_time($in['end'])]);
        if ($errs) json_out(['ok' => false, 'error' => $errs[0]]);
        if ($in['end'] <= $in['start']) json_out(['ok' => false, 'error' => 'End time must be after start time.']);
        $b = db_row("SELECT id, capacity, min_guests FROM banquets WHERE id = ? AND status = 'active'", [$in['banquet_id']]);
        if (!$b) json_out(['ok' => false, 'error' => 'Banquet not found.']);
        $msg = '';
        if ($in['event_date'] < date('Y-m-d', strtotime('+' . (int)setting('min_notice_days', 2) . ' days'))) $msg = 'Bookings need at least ' . (int)setting('min_notice_days', 2) . ' day(s) notice.';
        if (!$msg) $msg = booking_conflict($in['banquet_id'], $in['event_date'], $in['start'], $in['end']);
        json_out(['ok' => true, 'available' => $msg === '', 'message' => $msg ?: 'Available. This banquet is free for the selected date and time.']);

    case 'simulate':
        if (!is_customer()) json_out(['ok' => false], 403);
        $a = api_input($body['a'] ?? []); $b = api_input($body['b'] ?? []);
        $ea = calc_estimate($a, false); $eb = calc_estimate($b, false);
        $original = $ea['total'] ?? 0; $source = 'scenario';
        $bid = (int)($body['booking_id'] ?? 0);
        if ($bid > 0) {
            $bk = db_row("SELECT total_amount, confirmed_amount, status FROM bookings WHERE id = ? AND user_id = ?", [$bid, $user['id']]);
            if ($bk) { $original = booking_payable_total($bk); $source = 'booking'; }
        }
        $avail = null;
        if ($eb['ok']) { $c = booking_conflict($b['banquet_id'], $b['event_date'], $b['start'], $b['end'], $bid); $avail = ['available' => $c === '', 'message' => $c ?: 'Available for the new date and time.']; }
        $weather = null;
        if ($eb['ok']) {
            $bq = db_row("SELECT * FROM banquets WHERE id = ?", [$b['banquet_id']]);
            if ($bq) $weather = fetch_weather_forecast($bq, $b['event_date'], $b['start'], $b['end']);
        }
        json_out(['ok' => true, 'a' => $ea, 'b' => $eb, 'original_total' => $original, 'original_source' => $source,
                  'difference' => ($eb['total'] ?? 0) - $original, 'availability' => $avail, 'weather' => $weather]);

    case 'weather':
        $bq = db_row("SELECT * FROM banquets WHERE id = ? AND status = 'active'", [(int)($_GET['banquet_id'] ?? 0)]);
        if (!$bq) json_out(['ok' => false, 'error' => 'Banquet not found.']);
        json_out(['ok' => true, 'weather' => fetch_weather_forecast($bq, (string)($_GET['date'] ?? ''), (string)($_GET['start'] ?? ''), (string)($_GET['end'] ?? ''))]);

    case 'notifications':
        $items = db_all("SELECT id, title, message, link, type, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 15", [$user['id']]);
        foreach ($items as &$it) { $it['ago'] = time_ago($it['created_at']); } unset($it);
        json_out(['ok' => true, 'unread' => unread_notifications($user['id']), 'items' => $items]);

    case 'chat-poll':
        $role = is_admin() ? 'admin' : 'customer'; $q = array_merge($_GET, is_array($body) ? $body : []); $cid = (int)($q['conversation_id'] ?? 0); $after = (int)($q['after'] ?? 0);
        $out = ['ok' => true, 'messages' => [], 'status' => null];
        if ($cid && chat_conversation($cid, $role, $user['id'])) {
            foreach (db_all("SELECT * FROM messages WHERE conversation_id = ? AND id > ? ORDER BY id", [$cid, $after]) as $m) $out['messages'][] = chat_msg($m);
            if ((string)($q['mark'] ?? '1') !== '0') db_exec("UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND sender_role = ? AND is_read = 0", [$cid, $role === 'admin' ? 'customer' : 'admin']);
            $out['status'] = db_val("SELECT status FROM conversations WHERE id = ?", [$cid]);
        }
        $out['convs'] = chat_conversations($role, $user['id']);
        $out['total_unread'] = array_sum(array_column($out['convs'], 'unread'));
        json_out($out);

    case 'chat-open':
        $role = is_admin() ? 'admin' : 'customer'; $q = array_merge($_GET, is_array($body) ? $body : []); $cid = (int)($q['conversation_id'] ?? 0);
        $info = chat_conv_info($cid, $role, $user['id']);
        if (!$info) json_out(['ok' => false, 'error' => 'Conversation not found.'], 404);
        db_exec("UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND sender_role = ? AND is_read = 0", [$cid, $role === 'admin' ? 'customer' : 'admin']);
        $msgs = array_map('chat_msg', db_all("SELECT * FROM messages WHERE conversation_id = ? ORDER BY id", [$cid]));
        $convs = chat_conversations($role, $user['id']);
        json_out(['ok' => true, 'conv' => $info, 'messages' => $msgs, 'convs' => $convs, 'total_unread' => array_sum(array_column($convs, 'unread'))]);

    case 'chat-toggle':
        if (!is_admin()) json_out(['ok' => false], 403);
        $cid = (int)($body['conversation_id'] ?? 0);
        if (!chat_conversation($cid, 'admin', $user['id'])) json_out(['ok' => false, 'error' => 'Conversation not found.'], 404);
        db_exec("UPDATE conversations SET status = IF(status = 'open','closed','open') WHERE id = ?", [$cid]);
        json_out(['ok' => true, 'status' => db_val("SELECT status FROM conversations WHERE id = ?", [$cid])]);

    case 'chat-send':
        $role = is_admin() ? 'admin' : 'customer'; $cid = (int)($body['conversation_id'] ?? 0); $text = trim((string)($body['body'] ?? ''));
        $conv = chat_conversation($cid, $role, $user['id']);
        if (!$conv) json_out(['ok' => false, 'error' => 'Conversation not found.'], 404);
        if ($text === '' || mb_strlen($text) > 3000) json_out(['ok' => false, 'error' => 'Message must be 1 to 3000 characters.'], 422);
        $mid = send_message($cid, $user['id'], $role, $text);
        $prevUnread = (int)db_val("SELECT COUNT(*) FROM messages WHERE conversation_id = ? AND sender_role = ? AND is_read = 0 AND id < ?", [$cid, $role, $mid]);
        if ($role === 'customer') db_exec("UPDATE conversations SET status = 'open' WHERE id = ?", [$cid]);
        if ($prevUnread === 0) {   // one notification per burst of messages
            if ($role === 'admin') notify($conv['user_id'], 'New message from support', mb_strimwidth($text, 0, 100, '...'), 'customer/messages/' . $cid, 'info');
            else notify_admins('New reply', $user['full_name'] . ' sent a message', 'admin/messages/' . $cid, 'info');
        }
        json_out(['ok' => true, 'message' => chat_msg(db_row("SELECT * FROM messages WHERE id = ?", [$mid]))]);

    case 'notifications-read':
        if (!empty($body['all'])) db_exec("UPDATE notifications SET is_read = 1 WHERE user_id = ?", [$user['id']]);
        elseif (!empty($body['id'])) db_exec("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?", [(int)$body['id'], $user['id']]);
        json_out(['ok' => true]);
}
json_out(['ok' => false, 'error' => 'Unknown endpoint'], 404);
