<?php
// Streams a refund proof (screenshot / receipt of the money sent back) only to its owner or an admin
if (!is_logged_in()) { http_response_code(403); exit('Forbidden'); }
$r = db_row("SELECT user_id, proof_path FROM refunds WHERE id = ?", [(int)($route_params[0] ?? 0)]);
if (!$r || !$r['proof_path'] || (!is_admin() && (int)$r['user_id'] !== (int)current_user()['id'])) { http_response_code(404); exit('Not found'); }
$full = realpath(APP_ROOT . '/' . $r['proof_path']);
$base = realpath(APP_ROOT . '/uploads/payments');
if (!$full || !$base || strpos($full, $base) !== 0 || !is_file($full)) { http_response_code(404); exit('Not found'); }
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($full);
header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: inline; filename="refund-' . (int)$route_params[0] . '.' . pathinfo($full, PATHINFO_EXTENSION) . '"');
header('Content-Length: ' . filesize($full));
readfile($full);
