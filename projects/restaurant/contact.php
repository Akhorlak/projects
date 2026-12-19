<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Contact Us | keoraEats'; $pageDesc = 'Get in touch with keoraEats for questions, feedback or support.';
$hours = []; foreach (array_filter(explode('|', env('OPENING_HOURS'))) as $row) { [$day, $time] = array_pad(explode('=', $row, 2), 2, ''); $hours[] = [trim($day), trim($time)]; }
$addr = cfg('address'); $configured = fn($v) => $v !== '' && !str_starts_with($v, '[SET_');
$subjects = ['General Enquiry', 'Order Support', 'Feedback', 'Partnership', 'Other'];
require __DIR__ . '/includes/header.php';
$heroEyebrow = 'Get in Touch'; $heroTitle = 'Contact <span>Us</span>'; $heroText = "We'd love to hear from you! Whether you have a question, feedback, or need support, our team is here to help.";
include __DIR__ . '/includes/page-hero.php';
?>
<style>
    .two input {
    padding-left: 60px !important;
    box-sizing: border-box;
}
</style>
<section class="section"><div class="container split contact">
  <div><p class="eyebrow small up">Contact Information</p><h2>Reach Out to Us</h2><p class="muted">We're always happy to help. Get in touch with us using any of the options below.</p><br>
    <div class="ci-item"><span class="ico"><i class="fa-solid fa-phone"></i></span><div><b>Phone</b><p><?= e(cfg('phone')) ?></p></div></div>
    <div class="ci-item"><span class="ico"><i class="fa-regular fa-envelope"></i></span><div><b>Email</b><p><?= e(cfg('email')) ?></p><small class="muted">We'll respond as soon as we can.</small></div></div>
    <div class="ci-item"><span class="ico"><i class="fa-solid fa-location-dot"></i></span><div><b>Our Address</b><p><?= e($addr) ?></p></div></div>
    <div class="social dark"><a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a><a href="#" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a><a href="#" aria-label="X"><i class="fa-brands fa-x-twitter"></i></a><a href="#" aria-label="YouTube"><i class="fa-brands fa-youtube"></i></a></div>
  </div>
  <form class="co-card cream-card" method="post" action="<?= url('actions/submit-contact.php') ?>" novalidate>
    <?= csrf_field() ?><p class="eyebrow small up">Send us a message</p><h2>We're Here to Help</h2>
    <div class="two"><?php field('name', 'Full Name', 'text', 'fa-regular fa-user', ['required' => 1, 'auto' => 'name']); field('email', 'Email Address', 'email', 'fa-regular fa-envelope', ['required' => 1, 'auto' => 'email']); ?></div>
    <label class="sr" for="subject">Subject</label><select id="subject" name="subject" required class="sel"><option value="">Subject</option><?php foreach ($subjects as $s): ?><option <?= ($_SESSION['old']['subject'] ?? '') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
    <label class="sr" for="message">Your Message</label><textarea id="message" name="message" rows="5" required maxlength="3000" placeholder="Your Message"><?= old('message') ?></textarea>
    <input type="text" name="website" tabindex="-1" autocomplete="off" class="hp" aria-hidden="true">
    <button class="btn btn-block btn-lg"><i class="fa-regular fa-paper-plane"></i> Send Message</button>
  </form>
</div></section>
<section class="section alt"><div class="container split">
  <div class="map-box"><i class="fa-solid fa-map-location-dot"></i>
    <?php if ($configured($addr)): ?><b><?= e(cfg('brand')) ?></b><p class="muted small"><?= e($addr) ?></p><a class="btn btn-sm" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query=<?= urlencode($addr) ?>">Get Directions</a>
    <?php else: ?><p class="muted">Map not configured. Set BUSINESS_ADDRESS in .env.</p><?php endif; ?></div>
  <div class="co-card"><p class="eyebrow small up">Opening Hours</p><h2>When We're Open</h2>
    <?php if ($hours): foreach ($hours as [$d, $t]): ?><div class="kv"><span><?= e($d) ?></span><span><?= e($t) ?></span></div><?php endforeach; else: ?><p class="muted">[SET_OPENING_HOURS] — add OPENING_HOURS to .env.</p><?php endif; ?></div>
</div></section>
<?php unset($_SESSION['old']); require __DIR__ . '/includes/footer.php'; ?>
