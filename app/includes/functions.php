<?php
// ---------- Database wrappers (MySQLi prepared statements, procedural style) ----------
function db_query($sql, $params = []) {
    global $conn;
    $stmt = mysqli_prepare($conn, $sql);
    if ($params) {
        $types = '';
        foreach ($params as $p) { $types .= is_int($p) ? 'i' : (is_float($p) ? 'd' : 's'); }
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    return $stmt;
}
function db_all($sql, $params = []) {
    $stmt = db_query($sql, $params);
    $res = mysqli_stmt_get_result($stmt);
    $rows = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($stmt);
    return $rows;
}
function db_row($sql, $params = []) { $r = db_all($sql, $params); return $r[0] ?? null; }
function db_val($sql, $params = []) { $r = db_row($sql, $params); return $r ? array_values($r)[0] : null; }
function db_exec($sql, $params = []) {
    $stmt = db_query($sql, $params);
    $n = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $n;
}
function db_insert($sql, $params = []) {
    global $conn;
    $stmt = db_query($sql, $params);
    mysqli_stmt_close($stmt);
    return mysqli_insert_id($conn);
}

// ---------- URLs, redirects, flash messages ----------
function url($path = '') { return BASE_URL . '/' . ltrim($path, '/'); }
function asset($path) {
    $path = ltrim($path, '/');
    $full = APP_ROOT . '/assets/' . $path;
    $v = (is_file($full) && preg_match('/\.(css|js)$/', $path)) ? '?v=' . filemtime($full) : '';
    return BASE_URL . '/assets/' . $path . $v;
}
function upload_url($path) {
    if (!$path) return asset('images/backgrounds/placeholder.svg');
    return BASE_URL . '/' . ltrim($path, '/');
}
function redirect($path) {
    $target = (preg_match('#^https?://#', $path)) ? $path : url($path);
    header('Location: ' . $target);
    exit;
}
function flash($type, $message) { $_SESSION['flash'][] = ['type' => $type, 'message' => $message]; }
function flash_get() { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }
function json_out($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($data);
    exit;
}

// ---------- Settings ----------
function settings_all() {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (db_all("SELECT setting_key, setting_value FROM website_settings") as $r) $cache[$r['setting_key']] = $r['setting_value'];
    }
    return $cache;
}
function setting($key, $default = '') {
    $all = settings_all();
    return (isset($all[$key]) && $all[$key] !== '') ? $all[$key] : $default;
}

// ---------- Formatting ----------
function money($n) { return 'Rs. ' . number_format((float)$n, 0); }
function fmt_date($d) { return $d ? date('D, d M Y', strtotime($d)) : '-'; }
function fmt_time($t) { return $t ? date('g:i A', strtotime($t)) : '-'; }
function fmt_datetime($d) { return $d ? date('d M Y, g:i A', strtotime($d)) : '-'; }
function time_ago($d) {
    $diff = time() - strtotime($d);
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hr ago';
    if ($diff < 604800) return floor($diff / 86400) . ' day(s) ago';
    return date('d M Y', strtotime($d));
}
function status_badge($status) {
    $map = ['pending' => 'warning text-dark', 'confirmed' => 'success', 'rejected' => 'danger', 'cancelled' => 'secondary',
            'completed' => 'primary', 'verified' => 'success', 'open' => 'warning text-dark', 'in_progress' => 'info text-dark',
            'resolved' => 'success', 'closed' => 'secondary', 'approved' => 'success', 'hidden' => 'secondary', 'new' => 'warning text-dark',
            'read' => 'info text-dark', 'active' => 'success', 'inactive' => 'secondary', 'archived' => 'dark', 'quoted' => 'info text-dark'];
    $cls = $map[$status] ?? 'secondary';
    return '<span class="badge bg-' . $cls . ' status-badge">' . e(ucwords(str_replace('_', ' ', $status))) . '</span>';
}
function stars($rating, $max = 5) {
    $out = '';
    $r = round((float)$rating * 2) / 2;
    for ($i = 1; $i <= $max; $i++) {
        $out .= $r >= $i ? '<i class="bi bi-star-fill"></i>' : ($r >= $i - 0.5 ? '<i class="bi bi-star-half"></i>' : '<i class="bi bi-star"></i>');
    }
    return '<span class="stars">' . $out . '</span>';
}
function pages_total($total, $per) { return max(1, (int)ceil($total / $per)); }

// ---------- Authentication ----------
function current_user() {
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $user = db_row("SELECT id, full_name, email, phone, role, status, profile_image, created_at FROM users WHERE id = ?", [(int)$_SESSION['user_id']]);
            if (!$user || $user['status'] !== 'active') { $user = null; unset($_SESSION['user_id'], $_SESSION['role']); }
        }
    }
    return $user;
}
function is_logged_in() { return current_user() !== null; }
/* Picks a Bootstrap icon from a name (service category, convenience service, facility...).
   Admins never type an icon: it is chosen from keywords in the name. */
function auto_icon($name, $default = 'bi-stars') {
    static $map = [
        '/\b(cater|food|menu|meal|dining|buffet|bbq|dessert|drink|beverage)/i'   => 'bi-cup-hot',
        '/\b(decor|flower|floral|theme|balloon)/i'                               => 'bi-flower1',
        '/\b(photo)/i'                                                           => 'bi-camera',
        '/\b(video|film|cinema|drone)/i'                                         => 'bi-camera-video',
        '/\b(sound|dj|speaker|audio|music|mic)/i'                                => 'bi-speaker',
        '/\b(stage|throne|backdrop)/i'                                           => 'bi-easel',
        '/\b(light|led|truss)/i'                                                 => 'bi-lightbulb',
        '/\b(generator|power|electric)/i'                                        => 'bi-lightning-charge',
        '/\b(air condition|a\/c|cooling|cooler|heater|heating)/i'                => 'bi-snow',
        '/\b(parking|valet)/i'                                                   => 'bi-car-front',
        '/\b(transport|vehicle|coaster|bus|limo|pick|drop|travel|ride)/i'        => 'bi-bus-front',
        '/\b(accommodation|hotel|room|stay|lodging|suite)/i'                     => 'bi-building',
        '/\b(invit|card|print)/i'                                                => 'bi-envelope-paper-heart',
        '/\b(makeup|make-up|beauty|salon|hair|bridal makeup|mehndi artist)/i'    => 'bi-brush',
        '/\b(wi-?fi|internet)/i'                                                 => 'bi-wifi',
        '/\b(bridal|groom|gem|jewel)/i'                                          => 'bi-gem',
        '/\b(lawn|garden|open air|outdoor|park)/i'                               => 'bi-tree',
        '/\b(tent|umbrella|canopy|shade)/i'                                      => 'bi-umbrella',
        '/\b(rooftop|terrace|view)/i'                                            => 'bi-building',
        '/\b(security|guard|cctv)/i'                                             => 'bi-shield-check',
        '/\b(kitchen)/i'                                                         => 'bi-egg-fried',
        '/\b(lift|elevator)/i'                                                   => 'bi-arrow-down-up',
        '/\b(wheelchair|accessib)/i'                                             => 'bi-person-wheelchair',
        '/\b(prayer|mosque|namaz)/i'                                             => 'bi-moon-stars',
        '/\b(washroom|restroom|toilet|water)/i'                                  => 'bi-droplet',
        '/\b(table|chair|seating|furniture|sofa)/i'                              => 'bi-grid-3x3-gap',
        '/\b(cake)/i'                                                            => 'bi-cake2',
        '/\b(gift|favour|favor)/i'                                               => 'bi-gift',
        '/\b(equipment|tool|setup|set-up|screen|carpet)/i'                       => 'bi-tools',
    ];
    foreach ($map as $re => $icon) if (preg_match($re, (string)$name)) return $icon;
    return $default;
}
function is_customer_logged_in() { $u = current_user(); return $u && $u['role'] !== ROLE_ADMIN; }
function is_admin() { $u = current_user(); return $u && $u['role'] === ROLE_ADMIN; }
function is_customer() { $u = current_user(); return $u && $u['role'] === ROLE_CUSTOMER; }

function login_user($user, $remember = false) {
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    if ($remember && $user['role'] === ROLE_CUSTOMER) set_remember_cookie((int)$user['id']);
}
function set_remember_cookie($user_id) {
    $selector = bin2hex(random_bytes(9));
    $validator = bin2hex(random_bytes(32));
    $expires = time() + REMEMBER_DAYS * 86400;
    db_exec("INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at) VALUES (?,?,?,?)",
            [$user_id, $selector, hash('sha256', $validator), date('Y-m-d H:i:s', $expires)]);
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    setcookie('az_remember', $selector . ':' . $validator, ['expires' => $expires, 'path' => (BASE_URL === '' ? '/' : BASE_URL . '/'),
        'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
}
function restore_remembered_login() {
    if (!empty($_SESSION['user_id']) || empty($_COOKIE['az_remember'])) return;
    $parts = explode(':', $_COOKIE['az_remember']);
    if (count($parts) !== 2) return;
    $row = db_row("SELECT * FROM remember_tokens WHERE selector = ? AND expires_at > NOW()", [$parts[0]]);
    if ($row && hash_equals($row['token_hash'], hash('sha256', $parts[1]))) {
        $u = db_row("SELECT id, role, status FROM users WHERE id = ?", [(int)$row['user_id']]);
        if ($u && $u['status'] === 'active' && $u['role'] === ROLE_CUSTOMER) {
            db_exec("DELETE FROM remember_tokens WHERE id = ?", [(int)$row['id']]);   // rotate token
            login_user($u, true);
        }
    }
}
function logout_user() {
    if (!empty($_COOKIE['az_remember'])) {
        $parts = explode(':', $_COOKIE['az_remember']);
        db_exec("DELETE FROM remember_tokens WHERE selector = ?", [$parts[0]]);
        setcookie('az_remember', '', time() - 3600, (BASE_URL === '' ? '/' : BASE_URL . '/'));
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
function user_avatar($user) {
    return !empty($user['profile_image']) ? upload_url($user['profile_image']) : asset('images/logo/avatar.svg');
}

// ---------- Notifications ----------
function notify($user_id, $title, $message, $link = '', $type = 'info') {
    return db_insert("INSERT INTO notifications (user_id, title, message, link, type) VALUES (?,?,?,?,?)",
                     [(int)$user_id, mb_substr($title, 0, 150), mb_substr($message, 0, 500), $link, $type]);
}
function notify_admins($title, $message, $link = '', $type = 'info') {
    foreach (db_all("SELECT id FROM users WHERE role = 'admin' AND status = 'active'") as $a) notify($a['id'], $title, $message, $link, $type);
}
function unread_notifications($user_id) {
    return (int)db_val("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0", [(int)$user_id]);
}

// ---------- Mail (only when explicitly enabled) ----------
function send_mail($to, $subject, $body) {
    if (!MAIL_ENABLED) return false;
    $headers = "From: " . MAIL_FROM . "\r\nContent-Type: text/plain; charset=UTF-8";
    return @mail($to, $subject, $body, $headers);
}

// ---------- Misc ----------
function csv_download($filename, array $header, array $rows) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $header);
    foreach ($rows as $r) fputcsv($out, $r);
    fclose($out);
    exit;
}
function post($key, $default = '') { return isset($_POST[$key]) && !is_array($_POST[$key]) ? trim($_POST[$key]) : $default; }
function get($key, $default = '') { return isset($_GET[$key]) && !is_array($_GET[$key]) ? trim($_GET[$key]) : $default; }
function not_found() {
    http_response_code(404);
    $page_title = 'Page not found'; $layout = 'public';
    include APP_PATH . '/includes/header.php';
    echo '<section class="container py-5 text-center"><h1 class="display-4 font-display">404</h1><p class="lead">The page you are looking for does not exist.</p><a class="btn btn-royal" href="' . url() . '">Back to home</a></section>';
    include APP_PATH . '/includes/footer.php';
    exit;
}
function forbidden() {
    http_response_code(403);
    $page_title = 'Access denied'; $layout = 'public';
    include APP_PATH . '/includes/header.php';
    echo '<section class="container py-5 text-center"><h1 class="display-4 font-display">403</h1><p class="lead">You do not have permission to open this page.</p><a class="btn btn-royal" href="' . url() . '">Back to home</a></section>';
    include APP_PATH . '/includes/footer.php';
    exit;
}

// ---------- Layout helpers ----------
function site_logo_html($light = false) {
    $logo = setting('logo');
    if ($logo) return '<img src="' . e(upload_url($logo)) . '" alt="' . e(setting('site_name', APP_NAME)) . '" class="site-logo">';
    return '<img src="' . e(asset('images/logo/' . ($light ? 'logo-light.svg' : 'logo.svg'))) . '" alt="' . e(setting('site_name', APP_NAME)) . '" class="site-logo">';
}
function page_head($title, $subtitle = '', $actionsHtml = '') {
    echo '<div class="page-head d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4"><div><h1 class="page-title">' . e($title) . '</h1>'
       . ($subtitle ? '<p class="text-muted mb-0">' . e($subtitle) . '</p>' : '') . '</div>' . ($actionsHtml ? '<div>' . $actionsHtml . '</div>' : '') . '</div>';
}
function pagination_html($total, $per, $page, $extraQuery = []) {
    $pages = pages_total($total, $per);
    if ($pages <= 1) return '';
    $h = '<nav><ul class="pagination pagination-sm justify-content-center mt-3">';
    for ($i = 1; $i <= $pages; $i++) {
        $q = http_build_query(array_merge($extraQuery, ['page' => $i]));
        $h .= '<li class="page-item ' . ($i === $page ? 'active' : '') . '"><a class="page-link" href="?' . e($q) . '">' . $i . '</a></li>';
    }
    return $h . '</ul></nav>';
}
function page_banner($title, $sub = '') {
    echo '<section class="page-banner"><div class="container"><h1 class="font-display mb-1">' . e($title) . '</h1>' . ($sub ? '<p class="mb-0 text-white-50">' . e($sub) . '</p>' : '') . '</div></section>';
}
function service_price_label($s) {
    if ($s['pricing_type'] === 'per_guest') return money($s['price']) . ' / guest';
    if ($s['pricing_type'] === 'per_unit') return money($s['price']) . ' / ' . ($s['unit_label'] ?: 'unit');
    return money($s['price']);
}
