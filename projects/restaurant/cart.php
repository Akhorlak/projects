<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Shopping Cart | keoraEats';
$d = cart_detail($_SESSION['coupon'] ?? null);
require __DIR__ . '/includes/header.php';
$heroEyebrow = 'Your Cart'; $heroTitle = 'Shopping <span>Cart</span>'; $heroText = "Here are the items you've added to your cart. Review your order before proceeding to checkout.";
include __DIR__ . '/includes/page-hero.php';
$post = fn(array $f) => '<form method="post" action="' . url('actions/update-cart.php') . '">' . csrf_field() . implode('', array_map(fn($k, $v) => '<input type="hidden" name="' . $k . '" value="' . e($v) . '">', array_keys($f), $f));
?>
<div class="container section">
<?php if (!$d['lines']): ?>
  <div class="empty"><i class="fa-solid fa-cart-shopping"></i><h3>Your cart is empty</h3><p class="muted">Add something delicious to get started.</p><a class="btn" href="<?= url('menu.php') ?>">Browse menu</a></div>
<?php else: ?>
  <div class="cart-items">
    <div class="cart-head"><span>Items</span><span>Price</span><span>Quantity</span><span>Total</span><span></span></div>
    <?php foreach ($d['lines'] as $l): $p = $l['product']; ?>
    <div class="cart-row">
      <div class="ci"><img src="<?= img($p['image']) ?>" alt="" width="90" height="70" loading="lazy"><div><b><a href="<?= url('product.php?slug=' . urlencode($p['slug'])) ?>"><?= e($p['name']) ?></a></b><p class="muted small"><?= e($p['short_description']) ?></p><?php foreach ($l['options'] as $o): ?><span class="tag"><?= e($o) ?></span> <?php endforeach; ?></div></div>
      <span data-l="Price"><?= money($l['unit']) ?></span>
      <div data-l="Qty"><?= $post(['action' => 'qty', 'key' => $l['key']]) ?><div class="qty sm"><button name="qty" value="<?= $l['qty'] - 1 ?>" aria-label="Decrease">−</button><output><?= $l['qty'] ?></output><button name="qty" value="<?= $l['qty'] + 1 ?>" <?= $l['qty'] >= 20 ? 'disabled' : '' ?> aria-label="Increase">+</button></div></form></div>
      <b data-l="Total"><?= money($l['total']) ?></b>
      <?= $post(['action' => 'remove', 'key' => $l['key']]) ?><button class="x" aria-label="Remove <?= e($p['name']) ?>"><i class="fa-solid fa-xmark"></i></button></form>
    </div>
    <?php endforeach; ?>
  </div>
  <div class="cart-bottom">
    <div class="promo-box"><b>Have a Promo Code?</b><p class="muted small">Enter your code to get a discount</p>
      <?= $post(['action' => 'coupon']) ?><div class="inline"><input name="code" placeholder="Enter code" value="<?= e($_SESSION['coupon'] ?? '') ?>" aria-label="Promo code"><button class="btn btn-sm">Apply</button></div></form></div>
    <div class="totals">
      <div><span>Subtotal</span><span><?= money($d['subtotal']) ?></span></div>
      <?php if ($d['discount'] > 0): ?><div><span>Discount</span><span>−<?= money($d['discount']) ?></span></div><?php endif; ?>
      <div><span>Delivery Fee</span><span><?= money($d['delivery']) ?></span></div>
      <div><span>Tax (<?= rtrim(rtrim(number_format(cfg('tax_rate') * 100, 2), '0'), '.') ?>%)</span><span><?= money($d['tax']) ?></span></div>
      <div class="grand"><span>Total</span><span><?= money($d['total']) ?></span></div>
    </div>
  </div>
  <a class="btn btn-wide" href="<?= url('checkout.php') ?>"><i class="fa-solid fa-lock"></i> Proceed to Checkout <i class="fa-solid fa-arrow-right"></i></a>
  <p class="center"><a href="<?= url('menu.php') ?>"><i class="fa-solid fa-arrow-left"></i> Continue Shopping</a></p>
<?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
