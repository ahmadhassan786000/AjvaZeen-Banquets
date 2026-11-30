<?php
$perr = array();
if (is_post()) {
    $act = post('action');
    $row = db_one('SELECT * FROM users WHERE id=?', 'i', array($cu['id']));
    if ($act === 'profile') {
        $name = post('full_name'); $phone = post('phone');
        if (!v_name($name)) $perr[] = 'Please enter a valid name.';
        if (!v_phone($phone)) $perr[] = 'Please enter a valid phone number.';
        $img = $row['profile_image'];
        if (!$perr) { list($ok, $res) = upload_file(isset($_FILES['image']) ? $_FILES['image'] : null, 'profiles'); if ($ok === false) $perr[] = $res; elseif ($ok === true) { delete_upload($img); $img = $res; } }
        if (!$perr) { db_exec('UPDATE users SET full_name=?, phone=?, profile_image=? WHERE id=?', 'sssi', array($name, $phone, $img, $cu['id'])); flash('success', 'Profile updated.'); redirect($profile_route); }
    } elseif ($act === 'email') {
        $em = strtolower(post('email')); $cur = isset($_POST['current_password']) ? (string)$_POST['current_password'] : '';
        if (!password_verify($cur, $row['password_hash'])) $perr[] = 'Current password is incorrect.';
        if (!v_email($em)) $perr[] = 'Please enter a valid email.';
        elseif (!$perr && db_val('SELECT COUNT(*) FROM users WHERE email=? AND id<>?', 'si', array($em, $cu['id'])) > 0) $perr[] = 'That email is already in use.';
        if (!$perr) { db_exec('UPDATE users SET email=? WHERE id=?', 'si', array($em, $cu['id'])); flash('success', 'Email updated (confirmed with your password; email-link verification needs SMTP, which is not configured).'); redirect($profile_route); }
    } elseif ($act === 'password') {
        $cur = isset($_POST['current_password']) ? (string)$_POST['current_password'] : ''; $np = isset($_POST['password']) ? (string)$_POST['password'] : ''; $cf = isset($_POST['confirm_password']) ? (string)$_POST['confirm_password'] : '';
        if (!password_verify($cur, $row['password_hash'])) $perr[] = 'Current password is incorrect.';
        if (!v_password($np)) $perr[] = 'New password must be at least 8 characters with letters and numbers.';
        if ($np !== $cf) $perr[] = 'New passwords do not match.';
        if (!$perr) { db_exec('UPDATE users SET password_hash=? WHERE id=?', 'si', array(password_hash($np, PASSWORD_DEFAULT), $cu['id'])); session_regenerate_id(true); flash('success', 'Password changed.'); redirect($profile_route); }
    }
}
unset($GLOBALS['_user']); $cu = current_user();
