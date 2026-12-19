<?php
require_once __DIR__ . '/includes/functions.php';
$d = cart_detail($_SESSION['coupon'] ?? null);
if (!$d['lines']) { flash('error', 'Your cart is empty.'); redirect('cart.php'); }
$u = current_user(); $methods = payment_methods();
$saved = []; if ($u) { $s = db()->prepare('SELECT * FROM addresses WHERE user_id=? ORDER BY id DESC LIMIT 1'); $s->execute([$u['id']]); $saved = $s->fetch() ?: []; }
$v = fn($k, $fallback = '') => $_SESSION['old'][$k] ?? $fallback;
$pageTitle = 'Checkout | keoraEats';
require __DIR__ . '/includes/header.php';
$heroEyebrow = 'Checkout'; $heroTitle = 'Complete Your <span>Order</span>'; $heroText = 'Fill in your details and choose your payment method to complete your order.';
include __DIR__ . '/includes/page-hero.php';
?>
<div class="container section co">
  <form method="post" action="<?= url('actions/process-checkout.php') ?>" id="coForm" class="co-main" novalidate>
    <?= csrf_field() ?>
    <fieldset class="co-card"><legend><span class="step">1</span> Delivery Information</legend>
      <label>Full Name *<input name="name" required autocomplete="name" value="<?= e($v('name', $u['name'] ?? '')) ?>"></label>
      <label>Phone Number *<input name="phone" type="tel" required autocomplete="tel" placeholder="Phone number" value="<?= e($v('phone', $u['phone'] ?? '')) ?>"></label>
      <label>Email Address *<input name="email" type="email" required autocomplete="email" placeholder="you@example.com" value="<?= e($v('email', $u['email'] ?? '')) ?>"></label>
      <label>Delivery Address *<textarea name="address" rows="2" required placeholder="House number, street"><?= e($v('address', $saved['address'] ?? '')) ?></textarea></label>
      <div class="two"><label>City *<input name="city" required value="<?= e($v('city', $saved['city'] ?? '')) ?>"></label><label>State / Region *<input name="state" required value="<?= e($v('state', $saved['state'] ?? '')) ?>"></label></div>
      <?php if ($u): ?><label class="chk"><input type="checkbox" name="save_address" value="1" checked> Save this address for next time</label><?php endif; ?>
    </fieldset>
    <fieldset class="co-card"><legend><span class="step">2</span> Payment Method</legend>
      <?php if (!$methods): ?><div class="alert alert-error">No payment method is enabled yet. The store owner must enable one in the configuration (.env) before orders can be placed.</div>
      <?php else: $first = true; foreach ($methods as $k => [$label, $sub, $icon]): ?>
        <label class="pay"><input type="radio" name="payment" value="<?= e($k) ?>" <?= $first ? 'checked' : '' ?>><span><b><?= e($label) ?></b><small class="muted"><?= e($sub) ?></small></span><i class="<?= e($icon) ?>"></i></label>
      <?php $first = false; endforeach; endif; ?>
    </fieldset>
    <fieldset class="co-card"><legend><span class="step">3</span> Special Instructions (Optional)</legend>
      <textarea name="instructions" rows="3" maxlength="500" placeholder="e.g. Leave at the door, call when you arrive"><?= e($v('instructions')) ?></textarea></fieldset>
    <button class="btn btn-wide" id="placeBtn" <?= $methods ? '' : 'disabled' ?>><i class="fa-solid fa-lock"></i> Place Order</button>
  </form>
  <aside class="co-side">
    <div class="co-card"><div class="row-between"><h2>Order Summary</h2><span class="muted small"><?= cart_count() ?> items</span></div>
      <?php foreach ($d['lines'] as $l): ?><div class="sum-row"><img src="<?= img($l['product']['image']) ?>" alt="" width="54" height="44"><div><b class="small"><?= e($l['product']['name']) ?></b><p class="muted small">Qty: <?= $l['qty'] ?><?= $l['options'] ? ' · ' . e(implode(', ', $l['options'])) : '' ?></p></div><b class="small"><?= money($l['total']) ?></b></div><?php endforeach; ?>
      <div class="totals">
        <div><span>Subtotal</span><span><?= money($d['subtotal']) ?></span></div>
        <?php if ($d['discount'] > 0): ?><div><span>Discount</span><span>−<?= money($d['discount']) ?></span></div><?php endif; ?>
        <div><span>Delivery Fee</span><span><?= money($d['delivery']) ?></span></div><div><span>Tax</span><span><?= money($d['tax']) ?></span></div>
        <div class="grand"><span>Total</span><span><?= money($d['total']) ?></span></div></div>
      <p class="small muted">Totals are confirmed by our server when you place the order.</p>
      <a class="more small" href="<?= url('cart.php') ?>">← Edit cart</a>
    </div>
    <div class="co-card"><b>Need Help?</b><p class="muted small">Contact our support team</p><a class="btn btn-sm btn-ghost" href="<?= url('contact.php') ?>">Contact Us</a></div>
  </aside>
</div>
<script>document.getElementById('coForm').addEventListener('submit',function(e){var f=this,ok=true;f.querySelectorAll('[required]').forEach(function(i){if(!i.value.trim()){ok=false;i.setAttribute('aria-invalid','true')}else i.removeAttribute('aria-invalid')});if(!ok){e.preventDefault();window.keoraToast&&keoraToast('Please fill in all required fields','err');return}var b=document.getElementById('placeBtn');b.disabled=true;b.textContent='Placing order…'});</script>
<?php unset($_SESSION['old']); require __DIR__ . '/includes/footer.php'; ?>
