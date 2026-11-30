<?php
$wasAdmin = is_admin();
logout_user();
secure_session_start();
flash('success', 'You have been logged out.');
redirect($wasAdmin ? 'admin/login' : 'login');
