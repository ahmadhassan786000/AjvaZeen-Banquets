<?php foreach ($perr as $x) echo '<div class="alert alert-danger alert-dismissible fade show py-2" role="alert">' . e($x) . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>'; ?>
<div class="row g-4"><div class="col-lg-6"><div class="card"><div class="card-body"><h5>Profile</h5><div class="mb-3"><?= user_avatar($cu, 72) ?></div>
 <form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
 <div class="mb-2"><label class="form-label">Full name</label><input name="full_name" class="form-control" required value="<?= e($cu['full_name']) ?>"></div>
 <div class="mb-2"><label class="form-label">Phone</label><input name="phone" class="form-control" required value="<?= e($cu['phone']) ?>"></div>
 <div class="mb-3"><label class="form-label">Profile image</label><input type="file" name="image" accept="image/*" class="form-control"></div><button class="btn btn-royal">Save Profile</button></form></div></div></div>
<div class="col-lg-6"><div class="card mb-4"><div class="card-body"><h5>Change Email</h5><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="email">
 <div class="mb-2"><label class="form-label">New email</label><input type="email" name="email" class="form-control" required value="<?= e($cu['email']) ?>"></div>
 <div class="mb-3"><label class="form-label">Current password (required)</label><input type="password" name="current_password" class="form-control" required></div><button class="btn btn-outline-royal">Update Email</button></form></div></div>
 <div class="card"><div class="card-body"><h5>Change Password</h5><form method="post" class="needs-validation" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="password">
 <div class="mb-2"><label class="form-label">Current password</label><input type="password" name="current_password" class="form-control" required></div>
 <div class="mb-2"><label class="form-label">New password</label><input type="password" name="password" class="form-control" required minlength="8"></div>
 <div class="mb-3"><label class="form-label">Confirm new password</label><input type="password" name="confirm_password" class="form-control" required></div><button class="btn btn-outline-royal">Change Password</button></form></div></div></div></div>
