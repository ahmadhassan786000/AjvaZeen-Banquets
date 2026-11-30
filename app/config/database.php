<?php
// Default XAMPP credentials. Override them in app/config/local.php.
if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');
if (!defined('DB_NAME')) define('DB_NAME', 'ajvazeen');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    mysqli_set_charset($conn, 'utf8mb4');
    mysqli_query($conn, "SET time_zone = '+05:00'");
} catch (Throwable $e) {
    error_log('DB connection failed: ' . $e->getMessage());
    http_response_code(500);
    echo '<!doctype html><meta charset="utf-8"><title>Database error</title>'
       . '<div style="font-family:sans-serif;max-width:560px;margin:15vh auto;padding:24px;border:1px solid #ddd;border-radius:12px">'
       . '<h2>Database connection failed</h2><p>Start MySQL in XAMPP, import <code>database/ajvazeen.sql</code> and check '
       . '<code>app/config/database.php</code> (or <code>local.php</code>).</p></div>';
    exit;
}
