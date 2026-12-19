<?php
require_once __DIR__ . '/includes/functions.php';
$ref = trim($_GET['ref'] ?? ''); $u = current_user();
$st = db()->prepare('SELECT * FROM orders WHERE reference=?'); $st->execute([$ref]); $o = $st->fetch();
// Ownership: the logged-in owner, or the guest session that placed it
$allowed = $o && (($u && (int) $o['user_id'] === (int) $u['id']) || in_array($ref, $_SESSION['my_orders'] ?? [], true));
$pageTitle = 'Order Confirmation | keoraEats';
require __DIR__ . '/includes/header.php';
if (!$allowed): ?><div class="container empty section"><h3>Order not found</h3><a class="btn btn-sm" href="<?= url('index.php') ?>">Go home</a></div>
<?php else: $its = db()->prepare('SELECT * FROM order_items WHERE order_id=?'); $its->execute([$o['id']]); ?>
<section class="section"><div class="container narrow-lg">
  <div class="done"><i class="fa-solid fa-circle-check"></i><h1>Thank you, <?= e(explode(' ', $o['customer_name'])[0]) ?>!</h1><p class="muted">Your order has been received.</p></div>
  <div class="co-card">
    <div class="kv"><span>Order reference</span><b><?= e($o['reference']) ?></b></div>
    <div class="kv"><span>Date</span><b><?= e($o['created_at']) ?></b></div>
    <div class="kv"><span>Order status</span><b><?= e(ucwords(str_replace('_', ' ', $o['status']))) ?></b></div>
    <div class="kv"><span>Payment method</span><b><?= e(payment_methods()[$o['payment_method']][0] ?? $o['payment_method']) ?></b></div>
    <div class="kv"><span>Payment status</span><b><?= e(ucfirst($o['payment_status'])) ?></b></div>
    <div class="kv"><span>Delivery address</span><b><?= e($o['address'] . ', ' . $o['city'] . ', ' . $o['state']) ?></b></div>
    <div class="totals"><?php foreach ($its->fetchAll() as $i): ?><div><span><?= (int) $i['quantity'] ?> × <?= e($i['product_name']) ?><?= $i['options_text'] ? ' <small class="muted">(' . e($i['options_text']) . ')</small>' : '' ?></span><span><?= money((float) $i['line_total']) ?></span></div><?php endforeach; ?>
      <div><span>Delivery</span><span><?= money((float) $o['delivery_fee']) ?></span></div><div><span>Tax</span><span><?= money((float) $o['tax']) ?></span></div>
      <?php if ($o['discount'] > 0): ?><div><span>Discount</span><span>−<?= money((float) $o['discount']) ?></span></div><?php endif; ?>
      <div class="grand"><span>Total</span><span><?= money((float) $o['total']) ?></span></div></div>
  </div>
  <p class="center"><a class="btn" href="<?= url('menu.php') ?>">Continue Shopping</a></p>
</div></section>
<?php endif; require __DIR__ . '/includes/footer.php'; ?>
