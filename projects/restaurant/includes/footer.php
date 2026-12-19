</main>
<footer class="site-footer">
  <div class="container foot-grid">
    <div>
      <a href="<?= url('index.php') ?>" class="flogo"><i class="fa-solid fa-hat-chef"></i>keora<span>Eats</span></a>
      <p><?= e(cfg('tagline')) ?></p>
    </div>
    <div><h4>Quick Links</h4><a href="<?= url('index.php') ?>">Home</a><a href="<?= url('menu.php') ?>">Menu</a><a href="<?= url('about.php') ?>">About</a><a href="<?= url('contact.php') ?>">Contact</a></div>
    <div><h4>Customer Care</h4><a href="<?= url('contact.php') ?>">FAQs</a><a href="<?= url('account.php') ?>">Track Order</a><a href="<?= url('contact.php') ?>">Return &amp; Refund</a><a href="<?= url('contact.php') ?>">Privacy Policy</a></div>
    <div>
      <h4>Stay Connected</h4>
      <div class="social"><a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a><a href="#" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a><a href="#" aria-label="X"><i class="fa-brands fa-x-twitter"></i></a><a href="#" aria-label="YouTube"><i class="fa-brands fa-youtube"></i></a></div>
      <form class="news" action="<?= url('actions/subscribe.php') ?>" method="post"><?= csrf_field() ?><input type="email" name="email" placeholder="Enter your email address" aria-label="Email address" required><button aria-label="Subscribe"><i class="fa-regular fa-paper-plane"></i></button></form>
    </div>
  </div>
  <div class="container copy">© <?= date('Y') ?> <?= e(cfg('brand')) ?>. All rights reserved.</div>
</footer>
<script src="<?= url('assets/js/app.js') ?>" defer></script>
</body></html>
