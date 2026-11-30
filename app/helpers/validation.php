<?php
// Small procedural validation helpers. Each returns an error string or '' when valid.
function v_text($v, $label, $min = 1, $max = 255) {
    $v = trim((string)$v);
    $len = mb_strlen($v);
    if ($len < $min) return $min <= 1 ? "$label is required." : "$label must be at least $min characters.";
    if ($len > $max) return "$label must not exceed $max characters.";
    return '';
}
function v_email($v) {
    $v = trim((string)$v);
    if ($v === '') return 'Email is required.';
    if (!filter_var($v, FILTER_VALIDATE_EMAIL) || mb_strlen($v) > 150) return 'Enter a valid email address.';
    return '';
}
function v_phone($v) {
    $v = trim((string)$v);
    if ($v === '') return 'Phone number is required.';
    if (!preg_match('/^\+?[0-9][0-9\s\-]{8,16}$/', $v)) return 'Enter a valid phone number (digits, spaces, dashes, optional +).';
    return '';
}
function v_password($v) {
    if (strlen((string)$v) < 8) return 'Password must be at least 8 characters.';
    if (!preg_match('/[A-Za-z]/', $v) || !preg_match('/[0-9]/', $v)) return 'Password must contain letters and numbers.';
    if (strlen($v) > 72) return 'Password must not exceed 72 characters.';
    return '';
}
function v_date($v, $label = 'Date') {
    $d = DateTime::createFromFormat('Y-m-d', (string)$v);
    if (!$d || $d->format('Y-m-d') !== $v) return "$label is not a valid date.";
    return '';
}
function v_time($v, $label = 'Time') {
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)$v)) return "$label is not a valid time.";
    return '';
}
function v_int($v, $label, $min = 0, $max = PHP_INT_MAX) {
    if (!is_numeric($v) || (string)(int)$v !== trim((string)$v) || (int)$v < $min || (int)$v > $max) return "$label must be a whole number between $min and $max.";
    return '';
}
function v_money($v, $label) {
    if (!is_numeric($v) || (float)$v < 0 || (float)$v > 100000000) return "$label must be a valid amount.";
    return '';
}
function v_in($v, array $allowed, $label) {
    return in_array($v, $allowed, true) ? '' : "Invalid $label.";
}
// Removes empty strings from an error array
function clean_errors(array $errs) { return array_values(array_filter($errs, fn($x) => $x !== '' && $x !== null)); }
function old($key, $default = '') { return isset($_POST[$key]) ? (string)$_POST[$key] : (string)$default; }
