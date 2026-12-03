<?php
// ---------- Banquet queries shared by public & customer pages ----------
function banquet_cover($banquet_id) {
    $p = db_val("SELECT image_path FROM banquet_images WHERE banquet_id = ? ORDER BY is_primary DESC, sort_order, id LIMIT 1", [(int)$banquet_id]);
    return upload_url($p);
}
function banquet_images($banquet_id) {
    return db_all("SELECT * FROM banquet_images WHERE banquet_id = ? ORDER BY is_primary DESC, sort_order, id", [(int)$banquet_id]);
}
function banquet_facilities($banquet_id) {
    return db_all("SELECT facility_name, icon FROM banquet_facilities WHERE banquet_id = ? ORDER BY id", [(int)$banquet_id]);
}
function banquet_rating($banquet_id) {
    $r = db_row("SELECT AVG(rating) AS avg_rating, COUNT(*) AS cnt FROM feedback WHERE banquet_id = ? AND status = 'approved'", [(int)$banquet_id]);
    return ['avg' => $r['cnt'] > 0 ? round($r['avg_rating'], 1) : null, 'count' => (int)$r['cnt']];
}

/**
 * Filtered list of ACTIVE banquets.
 * filters: q, city, min_capacity, min_price, max_price, min_rating, facilities[], category, date, sort, featured, limit
 */
function search_banquets(array $f = []) {
    $where = ["b.status = 'active'"]; $params = [];
    if (!empty($f['q'])) { $where[] = "(b.name LIKE ? OR b.address LIKE ?)"; $params[] = '%' . $f['q'] . '%'; $params[] = '%' . $f['q'] . '%'; }
    if (!empty($f['city'])) { $where[] = "b.city = ?"; $params[] = $f['city']; }
    if (!empty($f['min_capacity'])) { $where[] = "b.capacity >= ?"; $params[] = (int)$f['min_capacity']; }
    if (!empty($f['min_price'])) { $where[] = "b.base_price >= ?"; $params[] = (float)$f['min_price']; }
    if (!empty($f['max_price'])) { $where[] = "b.base_price <= ?"; $params[] = (float)$f['max_price']; }
    if (!empty($f['min_rating'])) { $where[] = "(SELECT AVG(rating) FROM feedback fr WHERE fr.banquet_id = b.id AND fr.status = 'approved') >= ?"; $params[] = (float)$f['min_rating']; }
    if (!empty($f['category'])) { $where[] = "EXISTS (SELECT 1 FROM banquet_categories bc WHERE bc.banquet_id = b.id AND bc.category_id = ?)"; $params[] = (int)$f['category']; }
    if (!empty($f['featured'])) { $where[] = "b.is_featured = 1"; }
    foreach (($f['facilities'] ?? []) as $fac) {
        $where[] = "EXISTS (SELECT 1 FROM banquet_facilities bf WHERE bf.banquet_id = b.id AND bf.facility_name = ?)"; $params[] = $fac;
    }
    if (!empty($f['date']) && v_date($f['date']) === '') {
        $where[] = "NOT EXISTS (SELECT 1 FROM banquet_availability ba WHERE ba.banquet_id = b.id AND ba.blocked_date = ?)";
        $params[] = $f['date'];
        $where[] = "NOT EXISTS (SELECT 1 FROM bookings bk WHERE bk.banquet_id = b.id AND bk.event_date = ? AND bk.status = 'confirmed')";   // a hall with a confirmed event that day is not free
        $params[] = $f['date'];
    }
    $order = match ($f['sort'] ?? '') {
        'price_asc' => 'b.base_price ASC', 'price_desc' => 'b.base_price DESC',
        'capacity_asc' => 'b.capacity ASC', 'capacity_desc' => 'b.capacity DESC', 'rating_desc' => 'avg_rating IS NULL, avg_rating DESC, b.name ASC', default => 'b.is_featured DESC, b.name ASC',
    };
    $sql = "SELECT b.*, (SELECT AVG(rating) FROM feedback fb WHERE fb.banquet_id = b.id AND fb.status='approved') AS avg_rating,
                   (SELECT COUNT(*) FROM feedback fb WHERE fb.banquet_id = b.id AND fb.status='approved') AS review_count
            FROM banquets b WHERE " . implode(' AND ', $where) . " ORDER BY $order";
    if (!empty($f['limit'])) $sql .= " LIMIT " . (int)$f['limit'];
    return db_all($sql, $params);
}

function render_banquet_card($b, $area = 'public') {
    $facs = array_slice(banquet_facilities($b['id']), 0, 3);
    $detail = $area === 'customer' ? url('customer/banquet/' . $b['id']) : url('banquet/' . $b['id']);
    ob_start(); ?>
    <div class="col-md-6 col-xl-4">
      <article class="banquet-card h-100">
        <a href="<?= e($detail) ?>" class="banquet-card-img"><img src="<?= e(banquet_cover($b['id'])) ?>" alt="<?= e($b['name']) ?>" loading="lazy"></a>
        <div class="banquet-card-body">
          <div class="d-flex justify-content-between align-items-start gap-2">
            <h3 class="h5 font-display mb-1"><?= e($b['name']) ?></h3>
            <span class="rating-pill"><?= $b['review_count'] > 0 ? '<i class="bi bi-star-fill"></i> ' . number_format($b['avg_rating'], 1) : 'New' ?></span>
          </div>
          <p class="text-muted small mb-2"><i class="bi bi-geo-alt"></i> <?= e($b['city']) ?></p>
          <div class="d-flex gap-3 small mb-2">
            <span><i class="bi bi-people"></i> Up to <?= (int)$b['capacity'] ?> guests</span>
          </div>
          <div class="facility-tags mb-3">
            <?php foreach ($facs as $f): ?><span><i class="bi <?= e($f['icon'] ?: 'bi-check2') ?>"></i> <?= e($f['facility_name']) ?></span><?php endforeach; ?>
          </div>
          <div class="d-flex justify-content-between align-items-end">
            <div><small class="text-muted d-block">Starting from</small><strong class="price"><?= money($b['base_price']) ?></strong><small class="text-muted"> / event</small></div>
            <a href="<?= e($detail) ?>" class="btn btn-sm btn-royal">View details</a>
          </div>
        </div>
      </article>
    </div>
    <?php return ob_get_clean();
}

// Default end time shown in the forms: DEFAULT_EVENT_START + DEFAULT_EVENT_HOURS (18:00 -> 22:00)
function default_event_end() { return date('H:i', strtotime(DEFAULT_EVENT_START . ' +' . DEFAULT_EVENT_HOURS . ' hours')); }

// Event types each banquet offers (admin: Banquet > Available event types). A banquet with none configured accepts every active event type.
function banquet_event_type_map() {
    $all = array_map('intval', array_column(db_all("SELECT id FROM event_categories WHERE is_active = 1 ORDER BY id"), 'id'));
    $map = [];
    foreach (db_all("SELECT bc.banquet_id, bc.category_id FROM banquet_categories bc JOIN event_categories c ON c.id = bc.category_id WHERE c.is_active = 1 ORDER BY bc.category_id") as $r) $map[(int)$r['banquet_id']][] = (int)$r['category_id'];
    return ['map' => $map, 'all' => $all];
}
function banquet_allowed_event_types($banquet_id) {
    $t = banquet_event_type_map();
    return $t['map'][(int)$banquet_id] ?? $t['all'];
}
