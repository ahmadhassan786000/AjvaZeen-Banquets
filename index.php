<?php
/*
 * AjwaZeen Banquets - front controller.
 * Every request is routed through this file (see .htaccess).
 */
define('APP_ROOT', __DIR__);
define('APP_PATH', __DIR__ . '/app');

require_once APP_PATH . '/config/constants.php';
require_once APP_PATH . '/config/app.php';
require_once APP_PATH . '/config/database.php';
require_once APP_PATH . '/includes/functions.php';
require_once APP_PATH . '/helpers/security.php';
require_once APP_PATH . '/helpers/validation.php';
require_once APP_PATH . '/helpers/pricing.php';
require_once APP_PATH . '/helpers/booking.php';
require_once APP_PATH . '/helpers/chat.php';
require_once APP_PATH . '/helpers/banquets.php';
require_once APP_PATH . '/helpers/refunds.php';
require_once APP_PATH . '/helpers/schema.php';

secure_session_start();
ensure_schema_updates();
restore_remembered_login();

$route = trim((string)($_GET['route'] ?? ''), '/');
$route = preg_replace('#[^a-zA-Z0-9/_\-]#', '', $route);

// Time-based booking rules (page loads only, not API polls):
//  - pending bookings whose start time has passed are rejected automatically (with a reason)
//  - confirmed bookings whose end time has passed are completed automatically
if (strpos($route, 'api/') !== 0) { auto_reject_expired_pending(); auto_complete_bookings(); }

$M = APP_PATH . '/modules/';
// pattern => [file, name of captured params]
$routes = [
    '#^(home)?$#'                          => 'public/home.php',
    '#^about$#'                            => 'public/about.php',
    '#^how-it-works$#'                     => 'public/how-it-works.php',
    '#^banquets$#'                         => 'banquets/list.php',
    '#^banquet/(\d+)$#'                    => 'banquets/details.php',
    '#^services$#'                         => 'public/services.php',
    '#^packages$#'                         => 'public/packages.php',
    '#^convenience-services$#'             => 'public/convenience.php',
    '#^contact$#'                          => 'public/contact.php',
    '#^faq$#'                              => 'public/faq.php',
    '#^privacy-policy$#'                   => 'public/privacy.php',
    '#^terms$#'                            => 'public/terms.php',
    '#^login$#'                            => 'authentication/login.php',
    '#^register$#'                         => 'authentication/register.php',
    '#^logout$#'                           => 'authentication/logout.php',
    // API (JSON)
    '#^api/(estimate|availability|simulate|weather|notifications|notifications-read|chat-poll|chat-send|chat-open|chat-toggle)$#' => 'api/handler.php',
    '#^file/receipt/(\d+)$#'               => 'payments/receipt.php',
    '#^file/refund/(\d+)$#'                => 'payments/refund-proof.php',
    // Customer panel
    '#^customer(/dashboard)?$#'            => 'public/home.php',
    '#^customer/overview$#'                => 'customer/dashboard.php',
    '#^customer/banquets$#'                => 'customer/banquets.php',
    '#^customer/banquet/(\d+)$#'           => 'customer/banquet-details.php',
    '#^customer/reserve$#'                 => 'bookings/reserve.php',
    '#^customer/bookings$#'                => 'bookings/my-bookings.php',
    '#^customer/booking/(\d+)$#'           => 'bookings/booking-details.php',
    '#^customer/booking/(\d+)/print$#'     => 'bookings/booking-print.php',
    '#^customer/simulator$#'               => 'customer/simulator.php',
    '#^customer/weather$#'                 => 'weather/customer-weather.php',
    '#^customer/builder$#'                 => 'services/builder.php',
    '#^customer/convenience$#'             => 'services/customer-convenience.php',
    '#^customer/payments$#'                => 'payments/customer-payments.php',
    '#^customer/messages(/(\d+))?$#'       => 'messages/customer-messages.php',
    '#^customer/feedback$#'                => 'customer/feedback.php',
    '#^customer/complaints$#'              => 'complaints/customer-complaints.php',
    '#^customer/complaint/(\d+)$#'         => 'complaints/customer-complaint-view.php',
    '#^customer/notifications$#'           => 'notifications/notifications.php',
    '#^customer/profile$#'                 => 'customer/profile.php',
    // Admin panel
    '#^admin(/dashboard)?$#'               => 'admin/dashboard.php',
    '#^admin/banquets$#'                   => 'admin/banquets.php',
    '#^admin/banquet-form$#'               => 'admin/banquet-form.php',
    '#^admin/bookings$#'                   => 'admin/bookings.php',
    '#^admin/booking/(\d+)$#'              => 'admin/booking-view.php',
    '#^admin/customers$#'                  => 'admin/customers.php',
    '#^admin/customer/(\d+)$#'             => 'admin/customer-view.php',
    '#^admin/services$#'                   => 'admin/services.php',
    '#^admin/service-form$#'               => 'admin/service-form.php',
    '#^admin/packages$#'                   => 'admin/packages.php',
    '#^admin/package-form$#'               => 'admin/package-form.php',
    '#^admin/categories$#'                 => 'admin/categories.php',
    '#^admin/convenience$#'                => 'admin/convenience.php',
    '#^admin/convenience-form$#'           => 'admin/convenience-form.php',
    '#^admin/payments$#'                   => 'admin/payments.php',
    '#^admin/feedback$#'                   => 'admin/feedback.php',
    '#^admin/contact$#'                    => 'admin/contact.php',
    '#^admin/messages(/(\d+))?$#'          => 'messages/admin-messages.php',
    '#^admin/complaints$#'                 => 'complaints/admin-complaints.php',
    '#^admin/complaint/(\d+)$#'            => 'complaints/admin-complaint-view.php',
    '#^admin/reports$#'                    => 'reports/reports.php',
    '#^admin/settings$#'                   => 'admin/settings.php',
    '#^admin/profile$#'                    => 'admin/profile.php',
];

$route_params = [];
foreach ($routes as $pattern => $file) {
    if (preg_match($pattern, $route, $m)) {
        array_shift($m);
        $route_params = $m;
        // Only set id from the URL when the route actually captured one,
        // otherwise keep ?id=... from the query string (e.g. admin/banquet-form?id=5)
        if (isset($m[0]) && $m[0] !== '') { $_GET['id'] = $m[0]; }
        $ROUTE_NAME = $route;
        $target = $M . $file;
        if (is_file($target)) { require $target; exit; }
    }
}
not_found();
