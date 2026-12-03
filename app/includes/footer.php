<?php $layout = $layout ?? 'public'; $custFooter = $layout === 'customer' || ($layout === 'public' && is_customer_logged_in()); ?>
<?php if ($layout === 'public' || $layout === 'customer'): ?>
  </main>
  <footer class="site-footer">
    <div class="container">
      <div class="row g-4">
        <div class="col-lg-4">
          <?= site_logo_html(true) ?>
          <p class="mt-3 text-white-50"><?= e(setting('tagline', 'Plan Smart. Celebrate Beautifully.')) ?> Reserve banquet halls, customise services and manage your event in one place.</p>
          <div class="social d-flex gap-2">
            <?php foreach (['facebook_url' => 'bi-facebook', 'instagram_url' => 'bi-instagram'] as $k => $ic): if (setting($k)): ?>
              <a href="<?= e(setting($k)) ?>" target="_blank" rel="noopener" aria-label="<?= e($k) ?>"><i class="bi <?= $ic ?>"></i></a>
            <?php endif; endforeach; ?>
            <?php if (setting('whatsapp_number')): ?><a href="https://wa.me/<?= e(preg_replace('/\D/', '', setting('whatsapp_number'))) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a><?php endif; ?>
          </div>
        </div>
        <div class="col-6 col-lg-2"><h6>Explore</h6><ul class="list-unstyled">
          <li><a href="<?= url('banquets') ?>">Banquets</a></li><li><a href="<?= url('services') ?>">Services</a></li><li><a href="<?= url('packages') ?>">Packages</a></li><li><a href="<?= url('convenience-services') ?>">Convenience Services</a></li></ul></div>
        <?php if ($custFooter): ?>
        <div class="col-6 col-lg-2"><h6>My Account</h6><ul class="list-unstyled">
          <li><a href="<?= url('customer/dashboard') ?>">Dashboard</a></li><li><a href="<?= url('customer/bookings') ?>">My Bookings</a></li><li><a href="<?= url('customer/profile') ?>">My Profile</a></li><li><a href="<?= url('customer/payments') ?>">Payments</a></li></ul></div>
        <?php else: ?>
        <div class="col-6 col-lg-2"><h6>Help</h6><ul class="list-unstyled">
          <li><a href="<?= url('how-it-works') ?>">How It Works</a></li><li><a href="<?= url('faq') ?>">FAQ</a></li><li><a href="<?= url('contact') ?>">Contact</a></li><li><a href="<?= url('about') ?>">About Us</a></li></ul></div>
        <?php endif; ?>
        <div class="col-lg-4"><h6>Contact</h6><ul class="list-unstyled text-white-50">
          <li><i class="bi bi-geo-alt me-2"></i><?= e(setting('business_address')) ?></li>
          <li><i class="bi bi-telephone me-2"></i><?= e(setting('contact_phone')) ?></li>
          <li><i class="bi bi-envelope me-2"></i><?= e(setting('contact_email')) ?></li></ul></div>
      </div>
      <div class="footer-bottom d-flex flex-wrap justify-content-between gap-2">
        <span>&copy; <?= date('Y') ?> <?= e(setting('site_name', APP_NAME)) ?>. All rights reserved.</span>
        <span><a href="<?= url('privacy-policy') ?>">Privacy Policy</a> &middot; <a href="<?= url('terms') ?>">Terms &amp; Conditions</a></span>
      </div>
    </div>
  </footer>
<?php elseif ($layout === 'auth'): ?>
  </main>
<?php else: ?>
      </main>
    </div>
  </div>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php if (!empty($use_chart)): ?><script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script><?php endif; ?>
<script>window.AZ = { base: <?= json_encode(BASE_URL) ?>, loggedIn: <?= is_logged_in() ? 'true' : 'false' ?>, area: <?= json_encode($layout) ?> };</script>
<script src="<?= asset('js/main.js') ?>"></script>
<script src="<?= asset('js/validation.js') ?>"></script>
<?php if ($layout === 'admin'): ?><script src="<?= asset('js/admin.js') ?>"></script><?php endif; ?>
<?php foreach (($page_scripts ?? []) as $s): ?><script src="<?= asset('js/' . $s) ?>"></script><?php endforeach; ?>
</body>
</html>
