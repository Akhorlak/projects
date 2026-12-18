<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$user = current_user();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$st = db()->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
$st->execute([$id, $user['id']]);
$order = $st->fetch();
if (!$order) { flash('error', 'We could not find that order on your account.'); redirect('account.php'); }

$st = db()->prepare('SELECT product_slug, product_name, unit_price, quantity, line_total FROM order_items WHERE order_id = ? ORDER BY id');
$st->execute([$order['id']]);
$items = $st->fetchAll();

$page_title = 'Order ' . $order['order_no'];
require __DIR__ . '/includes/header.php';
?>
<section class="page-head">
  <div class="container">
    <nav class="crumbs"><a href="<?= e(url('account.php')) ?>">My account</a> / <span><?= e($order['order_no']) ?></span></nav>
    <h1>Order <?= e($order['order_no']) ?></h1>
    <p>Placed <?= e(date('j M Y, H:i', strtotime($order['created_at']))) ?> &middot; <span class="pill"><?= e($order['status']) ?></span></p>
  </div>
</section>
<section class="section tight">
  <div class="container narrow">
    <div class="form-card">
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Card</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Total</th></tr></thead>
          <tbody>
          <?php foreach ($items as $it): ?>
            <tr>
              <td><?php if (product_get($it['product_slug'])): ?><a href="<?= e(url('product.php?slug=' . rawurlencode($it['product_slug']))) ?>"><?= e($it['product_name']) ?></a><?php else: ?><?= e($it['product_name']) ?><?php endif; ?></td>
              <td class="num"><?= (int)$it['quantity'] ?></td><td class="num"><?= e(money($it['unit_price'])) ?></td><td class="num"><?= e(money($it['line_total'])) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr><td colspan="3">Subtotal</td><td class="num"><?= e(money($order['subtotal'])) ?></td></tr>
            <tr><td colspan="3">Delivery</td><td class="num"><?= (int)$order['shipping'] === 0 ? 'Free' : e(money($order['shipping'])) ?></td></tr>
            <tr class="grand"><td colspan="3">Total</td><td class="num"><?= e(money($order['total'])) ?></td></tr>
          </tfoot>
        </table>
      </div>
      <h3>Delivery to</h3>
      <p><?= e($order['customer_name']) ?><br><?= e($order['address']) ?><br><?= e($order['city']) ?>, <?= e($order['state']) ?><br><?= e($order['phone']) ?></p>
      <?php if (!empty($order['notes'])): ?><h3>Notes</h3><p><?= nl2br(e($order['notes'])) ?></p><?php endif; ?>
      <p class="muted small">Demonstration order: no payment was taken.</p>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
