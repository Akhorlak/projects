<?php
$page_title = 'Your cart';
require_once __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/header.php';
$lines = cart_lines();
$tot = cart_totals();
$free = (int)config('free_shipping_over');
?>
<section class="page-head">
  <div class="container"><h1>Your cart</h1><p><?= $lines ? 'Review your cards, then head to checkout.' : 'Nothing here yet.' ?></p></div>
</section>
<section class="section tight">
  <div class="container">
  <?php if (!$lines): ?>
    <div class="empty">
      <h2>Your cart is empty</h2>
      <p>Find the perfect card and it will wait for you here.</p>
      <a class="btn btn-primary btn-large" href="<?= e(url('shop.php')) ?>">Start shopping</a>
    </div>
  <?php else: ?>
    <div class="cart-layout">
      <div class="cart-lines">
        <?php foreach ($lines as $l): $p = $l['product']; ?>
        <article class="cart-line">
          <a href="<?= e(url('product.php?slug=' . rawurlencode($p['slug']))) ?>"><img src="<?= e(url($p['image'])) ?>" alt="<?= e($p['name']) ?>" width="84" height="105"></a>
          <div class="cart-info">
            <h3><a href="<?= e(url('product.php?slug=' . rawurlencode($p['slug']))) ?>"><?= e($p['name']) ?></a></h3>
            <p class="muted small"><?= e(category_label($p)) ?> &middot; <?= e(money($p['price'])) ?> each</p>
            <div class="cart-controls">
              <form method="post" action="<?= e(url('cart_action.php')) ?>" class="qty-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="slug" value="<?= e($p['slug']) ?>">
                <div class="qty" data-qty>
                  <button type="button" data-step="-1" aria-label="Decrease quantity of <?= e($p['name']) ?>">&minus;</button>
                  <input type="number" name="qty" value="<?= (int)$l['qty'] ?>" min="1" max="<?= (int)cart_max_qty($p) ?>" inputmode="numeric" aria-label="Quantity of <?= e($p['name']) ?>">
                  <button type="button" data-step="1" aria-label="Increase quantity of <?= e($p['name']) ?>">+</button>
                </div>
                <button class="btn btn-ghost btn-small js-hide-when-js" type="submit">Update</button>
              </form>
              <form method="post" action="<?= e(url('cart_action.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="slug" value="<?= e($p['slug']) ?>">
                <button class="link-btn danger" type="submit">Remove</button>
              </form>
            </div>
          </div>
          <p class="cart-total"><?= e(money($l['total'])) ?></p>
        </article>
        <?php endforeach; ?>
        <form method="post" action="<?= e(url('cart_action.php')) ?>" class="cart-clear">
          <?= csrf_field() ?><input type="hidden" name="action" value="clear">
          <button class="link-btn" type="submit">Empty cart</button>
        </form>
      </div>

      <aside class="summary" aria-label="Order summary">
        <h2>Order summary</h2>
        <dl>
          <div><dt>Subtotal</dt><dd><?= e(money($tot['subtotal'])) ?></dd></div>
          <div><dt>Delivery</dt><dd><?= $tot['shipping'] === 0 ? 'Free' : e(money($tot['shipping'])) ?></dd></div>
          <div class="grand"><dt>Total</dt><dd><?= e(money($tot['total'])) ?></dd></div>
        </dl>
        <?php if ($tot['shipping'] > 0): ?>
          <p class="muted small">Add <?= e(money($free - $tot['subtotal'])) ?> more for free delivery.</p>
        <?php endif; ?>
        <a class="btn btn-primary btn-large btn-block" href="<?= e(url('checkout.php')) ?>">Proceed to checkout</a>
        <a class="btn btn-ghost btn-block" href="<?= e(url('shop.php')) ?>">Continue shopping</a>
        <p class="demo-note">Demo checkout: no payment is taken.</p>
      </aside>
    </div>
  <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
