<?php
// Admin area guard: server-side role verification on every admin request
if (!is_logged_in()) {
    redirect('login');
}
if (!is_admin()) {
    forbidden();
}
