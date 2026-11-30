<?php
// ---------- Session & security helpers ----------
function secure_session_start() {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('AZSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => (BASE_URL === '' ? '/' : BASE_URL . '/'),
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid() {
    $sent = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($sent) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $sent);
}

// Call at the top of every POST handler
function csrf_check() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_valid()) {
        http_response_code(419);
        if (is_ajax_request()) {
            header('Content-Type: application/json');
            echo json_encode(['ok' => false, 'error' => 'Security token expired. Please reload the page.']);
        } else {
            echo 'Security token invalid or expired. Please go back, reload the page and try again.';
        }
        exit;
    }
}

function is_ajax_request() {
    return (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

function client_ip() {
    return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
}

// ---------- Secure image / file upload ----------
/**
 * Validates and stores one uploaded file.
 * @return array [bool ok, string pathOrError]  path is relative to project root
 */
function save_upload($file, $subdir, $allowed = null, $maxBytes = MAX_UPLOAD_BYTES) {
    $allowed = $allowed ?? ALLOWED_IMAGE_MIMES;
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [false, 'No file selected.'];
    if ($file['error'] !== UPLOAD_ERR_OK) return [false, 'Upload failed (error code ' . (int)$file['error'] . ').'];
    if ($file['size'] <= 0 || $file['size'] > $maxBytes) return [false, 'File is too large. Maximum ' . round($maxBytes / 1048576, 1) . ' MB.'];
    if (!is_uploaded_file($file['tmp_name'])) return [false, 'Invalid upload.'];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!isset($allowed[$mime])) return [false, 'File type not allowed.'];
    if (str_starts_with($mime, 'image/') && @getimagesize($file['tmp_name']) === false) return [false, 'The file is not a valid image.'];

    $dir = APP_ROOT . '/uploads/' . trim($subdir, '/');
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];   // never use the client file name
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) return [false, 'Could not save the file.'];
    return [true, 'uploads/' . trim($subdir, '/') . '/' . $name];
}

function delete_upload($relPath) {
    if (!$relPath || !str_starts_with($relPath, 'uploads/') || str_contains($relPath, '..')) return;
    $full = APP_ROOT . '/' . $relPath;
    if (is_file($full)) @unlink($full);
}

// Normalises a multi-file $_FILES entry into a list of single-file arrays
function normalize_files($key) {
    $out = [];
    if (empty($_FILES[$key]) || !is_array($_FILES[$key]['name'])) return $out;
    foreach ($_FILES[$key]['name'] as $i => $n) {
        if ($_FILES[$key]['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        $out[] = ['name' => $n, 'type' => $_FILES[$key]['type'][$i], 'tmp_name' => $_FILES[$key]['tmp_name'][$i],
                  'error' => $_FILES[$key]['error'][$i], 'size' => $_FILES[$key]['size'][$i]];
    }
    return $out;
}

// ---------- Login throttling ----------
function login_locked($email) {
    $n = db_val("SELECT COUNT(*) FROM login_attempts WHERE (email = ? OR ip_address = ?) AND attempted_at > (NOW() - INTERVAL " . (int)LOGIN_LOCK_MINUTES . " MINUTE)", [strtolower($email), client_ip()]);
    return (int)$n >= LOGIN_MAX_ATTEMPTS;
}
function login_failed($email) {
    db_exec("INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)", [strtolower($email), client_ip()]);
}
function login_clear($email) {
    db_exec("DELETE FROM login_attempts WHERE email = ?", [strtolower($email)]);
}
