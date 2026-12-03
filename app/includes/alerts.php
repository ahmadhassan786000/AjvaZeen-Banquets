<?php
/* Flash messages. In the panels and public pages they float on screen (position: fixed) so they are always
   visible wherever the page is scrolled, and removing them after 5 seconds never moves the page.
   The login / sign-up pages keep their inline messages. */
$__flash = flash_get();
if ($__flash):
    $__toast = ($layout ?? '') !== 'auth';
    if ($__toast): ?><div class="flash-stack" aria-live="polite"><?php endif;
    foreach ($__flash as $f):
        $cls = ['success' => 'success', 'error' => 'danger', 'danger' => 'danger', 'warning' => 'warning', 'info' => 'info'][$f['type']] ?? 'info'; ?>
  <div class="alert alert-<?= $cls ?> alert-dismissible fade show" role="alert">
    <span class="flash-text" title="<?= e($f['message']) ?>"><?= e($f['message']) ?></span>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php endforeach;
    if ($__toast): ?></div><?php endif;
endif;
