<?php
$area = $area ?? 'public';
$layout = $area === 'customer' ? 'customer' : 'public';
$id = (int)($route_params[0] ?? 0);
$b = db_row("SELECT * FROM banquets WHERE id = ? AND status = 'active'", [$id]);
if (!$b) not_found();
$images = banquet_images($id); $facs = banquet_facilities($id);
$cats = db_all("SELECT c.name FROM banquet_categories bc JOIN event_categories c ON c.id = bc.category_id WHERE bc.banquet_id = ? ORDER BY c.id", [$id]);
$rating = banquet_rating($id);
$reviews = db_all("SELECT f.*, u.full_name FROM feedback f JOIN users u ON u.id = f.user_id WHERE f.banquet_id = ? AND f.status = 'approved' ORDER BY f.created_at DESC LIMIT 10", [$id]);
$map = '';
if ($b['map_embed_url'] && str_starts_with($b['map_embed_url'], 'https://www.google.com/maps')) $map = $b['map_embed_url'];
elseif ($b['latitude'] !== null) $map = 'https://www.google.com/maps?q=' . $b['latitude'] . ',' . $b['longitude'] . '&output=embed';
$page_title = $b['name'];
include APP_PATH . '/includes/header.php';
echo $layout === 'public' ? '<section class="section"><div class="container">' : '';
?>
<nav class="small mb-3"><a href="<?= url($area === 'customer' ? 'customer/banquets' : 'banquets') ?>">&larr; All banquets</a></nav>
<div class="row g-4">
  <div class="col-lg-7">
    <img id="mainImg" class="gallery-main" src="<?= e(upload_url($images[0]['image_path'] ?? '')) ?>" alt="<?= e($b['name']) ?>">
    <div class="row g-2 mt-1">
      <?php foreach ($images as $i => $im): ?><div class="col-3"><img class="gallery-thumb <?= $i === 0 ? 'active' : '' ?>" src="<?= e(upload_url($im['image_path'])) ?>" alt="Photo <?= $i + 1 ?> of <?= e($b['name']) ?>" loading="lazy"></div><?php endforeach; ?>
    </div>
  </div>
  <div class="col-lg-5">
    <h1 class="font-display display-6 mb-1"><?= e($b['name']) ?></h1>
    <div class="mb-2"><?php if ($rating['avg']): echo stars($rating['avg']); ?> <strong><?= $rating['avg'] ?></strong> <span class="text-muted">(<?= $rating['count'] ?> review<?= $rating['count'] > 1 ? 's' : '' ?>)</span><?php else: ?><span class="text-muted small">No reviews yet</span><?php endif; ?></div>
    <p class="text-muted mb-1"><i class="bi bi-geo-alt text-gold"></i> <?= e($b['address'] . ', ' . $b['city']) ?></p>
    <p class="mb-1"><i class="bi bi-people text-gold"></i> Capacity: <strong><?= (int)$b['capacity'] ?></strong> guests<?= $b['min_guests'] > 1 ? ' &middot; minimum ' . (int)$b['min_guests'] . ' guests' : '' ?></p>
    <div class="my-3 p-3 bg-lavender rounded-4"><small class="text-muted d-block">Starting price</small><span class="price fs-3 fw-bold"><?= money($b['base_price']) ?></span> <span class="text-muted">/ event (<?= (int)setting('included_hours', 5) ?> hours included)</span>
      <div class="small text-muted mt-1">Extra hour: <?= money($b['extra_hour_charge']) ?> &middot; Weekend surcharge: <?= (float)setting('weekend_surcharge_percent', 10) ?>% of base price</div></div>

    <?php if ($area === 'customer'): ?>
      <div class="card p-3 mb-3"><h2 class="h6">Check availability</h2>
        <div class="row g-2"><div class="col-12"><input type="date" class="form-control" id="avDate" min="<?= date('Y-m-d') ?>" aria-label="Event date"></div>
          <div class="col-6"><input type="time" class="form-control" id="avStart" value="<?= DEFAULT_EVENT_START ?>" aria-label="Start time"></div><div class="col-6"><input type="time" class="form-control" id="avEnd" value="<?= default_event_end() ?>" aria-label="End time"></div>
          <div class="col-12"><button class="btn btn-outline-royal w-100" id="avBtn" type="button">Check Availability</button></div></div>
        <div id="avResult" class="small mt-2" aria-live="polite"></div></div>
      <a class="btn btn-royal btn-lg w-100" href="<?= url('customer/reserve?banquet=' . $id) ?>">Reserve this banquet</a>
    <?php else: ?>
      <a class="btn btn-royal btn-lg w-100" href="<?= url(is_logged_in() ? 'customer/banquet/' . $id : 'login') ?>"><i class="bi bi-calendar-check"></i> Check Availability</a>
      <p class="small text-muted mt-2 mb-0">Log in to check live availability and reserve.</p>
    <?php endif; ?>
  </div>
</div>

<div class="row g-4 mt-2">
  <div class="col-lg-7">
    <h2 class="h4 font-display">About this banquet</h2><p><?= nl2br(e($b['description'])) ?></p>
    <h2 class="h4 font-display mt-4">Facilities</h2>
    <div class="row g-2"><?php foreach ($facs as $fc): ?><div class="col-6 col-md-4"><i class="bi <?= e($fc['icon'] ?: 'bi-check2') ?> text-gold"></i> <?= e($fc['facility_name']) ?></div><?php endforeach; ?></div>
    <h2 class="h4 font-display mt-4">Available event types</h2>
    <div class="facility-tags"><?php foreach ($cats as $c): ?><span><?= e($c['name']) ?></span><?php endforeach; ?></div>
    <?php if ($b['rules_policies']): ?><h2 class="h4 font-display mt-4">Rules &amp; policies</h2><ul><?php foreach (preg_split('/\R/', $b['rules_policies']) as $r) if (trim($r) !== '') echo '<li>' . e($r) . '</li>'; ?></ul><?php endif; ?>
  </div>
  <div class="col-lg-5">
    <?php if ($map): ?><h2 class="h4 font-display">Location</h2><div class="ratio ratio-4x3 rounded-4 overflow-hidden shadow-sm"><iframe src="<?= e($map) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Map of <?= e($b['name']) ?>"></iframe></div><?php endif; ?>
  </div>
</div>

<h2 class="h4 font-display mt-5">Customer reviews</h2>
<div class="row g-3">
  <?php foreach ($reviews as $r): ?><div class="col-md-6"><div class="testimonial"><?= stars($r['rating']) ?> <small class="text-muted ms-2"><?= fmt_date($r['created_at']) ?></small><p class="mt-2 mb-1"><?= nl2br(e($r['review'])) ?></p><strong class="small"><?= e($r['full_name']) ?></strong>
    <?php if ($r['image']): ?><div class="mt-2"><img src="<?= e(upload_url($r['image'])) ?>" alt="Review photo" style="max-height:120px;border-radius:10px"></div><?php endif; ?></div></div><?php endforeach; ?>
  <?php if (!$reviews): ?><div class="col-12 text-muted">No approved reviews yet.</div><?php endif; ?>
</div>
<script>
document.querySelectorAll('.gallery-thumb').forEach(t => t.addEventListener('click', () => {
  document.getElementById('mainImg').src = t.src; document.querySelectorAll('.gallery-thumb').forEach(x => x.classList.remove('active')); t.classList.add('active');
}));
</script>
<?php if ($area === 'customer'): $page_scripts = ['banquet-check.js']; endif; ?>
<?php echo $layout === 'public' ? '</div></section>' : ''; ?>
<script>window.AZ_BANQUET_ID = <?= $id ?>;</script>
<?php include APP_PATH . '/includes/footer.php';
