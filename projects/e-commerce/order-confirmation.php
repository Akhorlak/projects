<?php
require_once __DIR__ . '/includes/bootstrap.php';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user = current_user();
$recent = isset($_SESSION['recent_orders']) && is_array($_SESSION['recent_orders']) ? $_SESSION['recent_orders'] : [];

$order = null;
if ($id > 0) {
    $st = db()->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
    $st->execute([$id]);
    $row = $st->fetch();
    $mine = $row && (in_array($id, $recent, true) || ($user && $row['user_id'] !== null && (int)$row['user_id'] === (int)$user['id']));
    if ($mine) { $order = $row; }
}
if (!$order) { flash('error', 'We could not find that order.'); redirect('index.php'); }

$st = db()->prepare('SELECT product_name, unit_price, quantity, line_total FROM order_items WHERE order_id = ? ORDER BY id');
$st->execute([$order['id']]);
$items = $st->fetchAll();

$page_title = 'Order confirmed';
require __DIR__ . '/includes/header.php';
?>
<section class="section">
  <div class="container narrow">
    <div class="confirm">
      <div class="tick" aria-hidden="true"><svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></div>
      <h1>Thank you, <?= e(preg_split('/\s+/', trim($order['customer_name']))[0]) ?>!</h1>
      <p class="lead-dark">Your demo order <strong><?= e($order['order_no']) ?></strong> has been placed.</p>
      <div class="alert alert-info">This was a demonstration order. No payment was taken and nothing will be delivered.</div>
    </div>
    <div class="form-card">
      <h2>Order summary</h2>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Card</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Total</th></tr></thead>
          <tbody>
          <?php foreach ($items as $it): ?>
            <tr><td><?= e($it['product_name']) ?></td><td class="num"><?= (int)$it['quantity'] ?></td><td class="num"><?= e(money($it['unit_price'])) ?></td><td class="num"><?= e(money($it['line_total'])) ?></td></tr>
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
      <p><?= e($order['customer_name']) ?><br><?= e($order['address']) ?><br><?= e($order['city']) ?>, <?= e($order['state']) ?><br><?= e($order['phone']) ?> &middot; <?= e($order['email']) ?></p>
      <p class="hero-cta"><a class="btn btn-primary" href="<?= e(url('shop.php')) ?>">Keep shopping</a>
        <?php if ($user): ?><a class="btn btn-outline" href="<?= e(url('account.php')) ?>">View my orders</a><?php endif; ?></p>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
