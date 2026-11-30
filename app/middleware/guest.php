<?php
// Guest-only pages (login/register): logged-in users are sent to their dashboard
if (is_logged_in()) {
    redirect(is_admin() ? 'admin/dashboard' : 'customer/dashboard');
}
