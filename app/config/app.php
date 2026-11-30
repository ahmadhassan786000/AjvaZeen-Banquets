<?php
/*
 * Main application configuration.
 * Machine specific values (database password, OpenWeather key, mail) belong in
 * app/config/local.php - copy local.example.php to local.php and edit it.
 * local.php is optional; the repository never contains real secrets.
 */
date_default_timezone_set('Asia/Karachi');

$__local = __DIR__ . '/local.php';
if (file_exists($__local)) {
    require $__local;
}

if (!defined('APP_DEBUG'))           define('APP_DEBUG', false);
if (!defined('OPENWEATHER_API_KEY')) define('OPENWEATHER_API_KEY', '');
if (!defined('MAIL_ENABLED'))        define('MAIL_ENABLED', false);   // true only if PHP mail()/SMTP really works on this machine
if (!defined('MAIL_FROM'))           define('MAIL_FROM', 'no-reply@ajvazeen.local');

ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', APP_ROOT . '/storage/logs/php-error.log');
error_reporting(E_ALL);

// Base URL = folder in which index.php lives, e.g. "/AjvaZeen-Banquets" (or "" on a virtual host)
$__base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
define('BASE_URL', $__base);
