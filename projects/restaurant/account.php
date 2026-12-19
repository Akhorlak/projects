<?php
require_once __DIR__ . '/includes/functions.php';
$u = require_login(); $pageTitle = 'My Account | keoraEats';
$tab = in_array($_GET['tab'] ?? '', ['profile', 'addresses', 'orders']) ? $_GET['tab'] : 'orders';
$ref = trim($_GET['order'] ?? '');
require __DIR__ . '/includes/header.php';
$post = fn(array $f) => '<form method="post" action="' . url('actions/account-update.php') . '">' . csrf_field() . implode('', array_map(fn($k, $v) => '<input type="hidden" name="' . $k . '" value="' . e((string) $v) . '">', array_keys($f), $f));
?>
<section class="section"><div class="container acct-layout">
  <aside class="side"><h2>Hi, <?= e(explode(' ', $u['name'])[0]) ?></h2>
    <?php foreach (['orders' => 'Order History', 'profile' => 'Profile', 'addresses' => 'Saved Addresses'] as $k => $l): ?><a class="side-link <?= $tab === $k ? 'on' : '' ?>" href="?tab=<?= $k ?>"><?= $l ?></a><?php endforeach; ?>
    <form method="post" action="<?= url('logout.php') ?>"><?= csrf_field() ?><button class="side-link logout">Log out</button></form>
  </aside>
  <div>
  <?php if ($tab === 'orders' && $ref !== ''):
    $o = db()->prepare('SELECT * FROM orders WHERE reference=? AND user_id=?'); $o->execute([$ref, $u['id']]); $o = $o->fetch(); // ownership enforced
    if (!$o): ?><div class="empty"><h3>Order not found</h3><a class="btn btn-sm" href="?tab=orders">Back to orders</a></div>
    <?php else: $its = db()->prepare('SELECT * FROM order_items WHERE order_id=?'); $its->execute([$o['id']]); ?>
      <h2>Order <?= e($o['reference']) ?></h2><p class="muted"><?= e($o['created_at']) ?> · <span class="tag"><?= e(str_replace('_', ' ', $o['status'])) ?></span> · Payment: <?= e($o['payment_method']) ?> (<?= e($o['payment_status']) ?>)</p><br>
      <div class="totals"><?php foreach ($its->fetchAll() as $i): ?><div><span><?= (int) $i['quantity'] ?> × <?= e($i['product_name']) ?><?= $i['options_text'] ? ' <small class="muted">(' . e($i['options_text']) . ')</small>' : '' ?></span><span><?= money((float) $i['line_total']) ?></span></div><?php endforeach; ?>
        <div><span>Delivery</span><span><?= money((float) $o['delivery_fee']) ?></span></div><div><span>Tax</span><span><?= money((float) $o['tax']) ?></span></div>
        <?php if ($o['discount'] > 0): ?><div><span>Discount</span><span>−<?= money((float) $o['discount']) ?></span></div><?php endif; ?>
        <div class="grand"><span>Total</span><span><?= money((float) $o['total']) ?></span></div></div>
      <p class="muted small"><br>Delivering to: <?= e($o['address'] . ', ' . $o['city'] . ', ' . $o['state']) ?></p><p><a class="more" href="?tab=orders">← All orders</a></p>
    <?php endif; ?>
  <?php elseif ($tab === 'orders'):
    $os = db()->prepare('SELECT reference,created_at,total,status FROM orders WHERE user_id=? ORDER BY id DESC LIMIT 50'); $os->execute([$u['id']]); $orders = $os->fetchAll(); ?>
    <h2>Order History</h2><br>
    <?php if (!$orders): ?><div class="empty"><i class="fa-solid fa-bag-shopping"></i><h3>No orders yet</h3><a class="btn btn-sm" href="<?= url('menu.php') ?>">Browse menu</a></div><?php endif; ?>
    <?php foreach ($orders as $o): ?><a class="order-row" href="?tab=orders&order=<?= urlencode($o['reference']) ?>"><b><?= e($o['reference']) ?></b><span class="muted small"><?= e(substr($o['created_at'], 0, 10)) ?></span><span class="tag"><?= e(str_replace('_', ' ', $o['status'])) ?></span><b><?= money((float) $o['total']) ?></b></a><?php endforeach; ?>
  <?php elseif ($tab === 'profile'): ?>
    <h2>Profile</h2><br><div class="auth-box"><?= $post(['action' => 'profile']) ?>
      <?php field('name', 'Full Name', 'text', 'fa-regular fa-user', ['value' => e($u['name']), 'required' => 1]); field('phone', 'Phone Number', 'tel', 'fa-solid fa-phone', ['value' => e($u['phone'])]); ?>
      <p class="muted small">Email: <?= e($u['email']) ?></p><br><button class="btn">Save Changes</button></form></div>
  <?php else: $as = db()->prepare('SELECT * FROM addresses WHERE user_id=?'); $as->execute([$u['id']]); ?>
    <h2>Saved Addresses</h2><br>
    <?php foreach ($as->fetchAll() as $a): ?><div class="order-row"><span><?= e($a['address'] . ', ' . $a['city'] . ', ' . $a['state']) ?></span><?= $post(['action' => 'del_address', 'id' => $a['id']]) ?><button class="x" aria-label="Remove address"><i class="fa-regular fa-trash-can"></i></button></form></div><?php endforeach; ?>
    <div class="auth-box"><h3>Add address</h3><?= $post(['action' => 'add_address']) ?><?php field('address', 'Street address', 'text', 'fa-solid fa-location-dot', ['required' => 1, 'value' => '']); field('city', 'City', 'text', '', ['required' => 1, 'value' => '']); field('state', 'State / Region', 'text', '', ['required' => 1, 'value' => '']); ?><button class="btn">Save Address</button></form></div>
  <?php endif; ?>
  </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
