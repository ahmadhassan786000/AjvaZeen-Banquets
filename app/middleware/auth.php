<?php
// Customer area guard: must be logged in as an active customer
if (!is_logged_in()) {
    flash('warning', 'Please log in to continue.');
    $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '';
    redirect('login');
}
if (!is_customer()) {
    flash('warning', 'Administrators use the admin panel.');
    redirect('admin/dashboard');
}
