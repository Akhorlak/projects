</main>
<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <a class="brand brand-light" href="<?= e(url('index.php')) ?>">
        <img src="<?= e(asset('img/logo-mark.svg')) ?>" width="36" height="36" alt="">
        <span class="brand-word">Wish<span>Craft</span></span>
      </a>
      <p class="footer-blurb">Thoughtfully designed birthday cards for every person and every moment.</p>
    </div>
    <div>
      <h4>Shop</h4>
      <ul class="footer-links">
        <?php foreach (categories() as $slug => $c): ?>
        <li><a href="<?= e(url('shop.php?cat=' . $slug)) ?>"><?= e($c['name']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div>
      <h4>Company</h4>
      <ul class="footer-links">
        <li><a href="<?= e(url('about.php')) ?>">About WishCraft</a></li>
        <li><a href="<?= e(url('contact.php')) ?>">Contact us</a></li>
        <li><a href="<?= e(url('cart.php')) ?>">Your cart</a></li>
        <li><a href="<?= e(url('account.php')) ?>">My account</a></li>
      </ul>
    </div>
    <div>
      <h4>Get 10% off</h4>
      <p class="footer-blurb">Join our newsletter for new arrivals and offers.</p>
      <form class="newsletter" method="post" action="<?= e(url('subscribe.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="return" value="<?= e(current_ref('index.php')) ?>">
        <label class="sr-only" for="nl-email">Email address</label>
        <input id="nl-email" type="email" name="email" placeholder="you@example.com" required maxlength="190" autocomplete="email">
        <button class="btn btn-primary btn-small" type="submit">Subscribe</button>
      </form>
    </div>
  </div>
  <div class="container footer-base">
    <p>&copy; <?= date('Y') ?> WishCraft. A demonstration store built for a web development portfolio. Checkout is simulated.</p>
  </div>
</footer>
<div class="toast" id="toast" role="status" aria-live="polite" hidden></div>
</body>
</html>
