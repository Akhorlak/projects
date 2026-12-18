<?php
require_once __DIR__ . '/includes/bootstrap.php';

$lines = cart_lines();
if (!$lines) {
    flash('info', 'Your cart is empty. Add a card before checking out.');
    redirect('cart.php');
}
$tot  = cart_totals();
$user = current_user();
$errors = [];
$f = [
    'name'    => $user ? $user['name'] : '',
    'email'   => $user ? $user['email'] : '',
    'phone'   => '', 'address' => '', 'city' => '', 'state' => '', 'notes' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    foreach (['name', 'email', 'phone', 'address', 'city', 'state', 'notes'] as $k) { $f[$k] = post($k); }
    $f['email'] = strtolower($f['email']);

    if (str_len($f['name']) < 2 || str_len($f['name']) > 80) { $errors['name'] = 'Please enter your full name.'; }
    if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL) || strlen($f['email']) > 190) { $errors['email'] = 'Please enter a valid email address.'; }
    if (!preg_match('/^[0-9+()\-\s]{7,20}$/', $f['phone'])) { $errors['phone'] = 'Enter a phone number (digits, spaces, + - ( ) only).'; }
    if (str_len($f['address']) < 5 || str_len($f['address']) > 200) { $errors['address'] = 'Please enter your delivery address.'; }
    if (str_len($f['city']) < 2 || str_len($f['city']) > 80) { $errors['city'] = 'Please enter your city.'; }
    if (str_len($f['state']) < 2 || str_len($f['state']) > 80) { $errors['state'] = 'Please enter your state or region.'; }
    if (str_len($f['notes']) > 500) { $errors['notes'] = 'Notes can be up to 500 characters.'; }

    if (!$errors) {
        $pdo = db();
        $orderNo = 'WC-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        try {
            $pdo->beginTransaction();
            $ins = $pdo->prepare('INSERT INTO orders (order_no, user_id, customer_name, email, phone, address, city, state, notes, subtotal, shipping, total, status)
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $ins->execute([
                $orderNo, $user ? $user['id'] : null, $f['name'], $f['email'], $f['phone'], $f['address'], $f['city'], $f['state'],
                $f['notes'] !== '' ? $f['notes'] : null, $tot['subtotal'], $tot['shipping'], $tot['total'], 'Placed (demo)',
            ]);
            $orderId = (int)$pdo->lastInsertId();
            $li = $pdo->prepare('INSERT INTO order_items (order_id, product_slug, product_name, unit_price, quantity, line_total) VALUES (?, ?, ?, ?, ?, ?)');
            foreach ($lines as $l) {
                $li->execute([$orderId, $l['product']['slug'], $l['product']['name'], $l['product']['price'], $l['qty'], $l['total']]);
            }
            $pdo->commit();
        } catch (Exception $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $ex;
        }
        cart_clear();
        $_SESSION['recent_orders'][] = $orderId;
        redirect('order-confirmation.php?id=' . $orderId);
    }
}

$page_title = 'Checkout';
require __DIR__ . '/includes/header.php';
function field_err($errors, $k) { return isset($errors[$k]) ? '<p class="err">' . e($errors[$k]) . '</p>' : ''; }
function field_cls($errors, $k) { return isset($errors[$k]) ? ' has-error' : ''; }
?>
<section class="page-head">
  <div class="container"><h1>Checkout</h1><p>Almost done. Tell us where to send your cards.</p></div>
</section>
<section class="section tight">
  <div class="container">
    <div class="alert alert-info"><strong>Demonstration checkout.</strong> This is a portfolio project: no payment is collected, no card details are requested and nothing will be shipped.</div>
    <?php if ($errors): ?><div class="alert alert-error" role="alert">Please fix the highlighted fields below.</div><?php endif; ?>
    <div class="cart-layout">
      <form class="form-card" method="post" action="<?= e(url('checkout.php')) ?>" novalidate>
        <?= csrf_field() ?>
        <h2>Delivery details</h2>
        <?php if (!$user): ?><p class="muted small">Checking out as a guest. <a href="<?= e(url('login.php?next=checkout.php')) ?>">Log in</a> to save this order to your account.</p><?php endif; ?>
        <div class="form-grid">
          <div class="field<?= field_cls($errors, 'name') ?>"><label for="c-name">Full name</label>
            <input id="c-name" name="name" type="text" value="<?= e($f['name']) ?>" required maxlength="80" autocomplete="name"><?= field_err($errors, 'name') ?></div>
          <div class="field<?= field_cls($errors, 'email') ?>"><label for="c-email">Email</label>
            <input id="c-email" name="email" type="email" value="<?= e($f['email']) ?>" required maxlength="190" autocomplete="email"><?= field_err($errors, 'email') ?></div>
          <div class="field<?= field_cls($errors, 'phone') ?>"><label for="c-phone">Phone</label>
            <input id="c-phone" name="phone" type="tel" value="<?= e($f['phone']) ?>" required maxlength="20" autocomplete="tel"><?= field_err($errors, 'phone') ?></div>
          <div class="field full<?= field_cls($errors, 'address') ?>"><label for="c-address">Delivery address</label>
            <input id="c-address" name="address" type="text" value="<?= e($f['address']) ?>" required maxlength="200" autocomplete="street-address"><?= field_err($errors, 'address') ?></div>
          <div class="field<?= field_cls($errors, 'city') ?>"><label for="c-city">City</label>
            <input id="c-city" name="city" type="text" value="<?= e($f['city']) ?>" required maxlength="80" autocomplete="address-level2"><?= field_err($errors, 'city') ?></div>
          <div class="field<?= field_cls($errors, 'state') ?>"><label for="c-state">State / region</label>
            <input id="c-state" name="state" type="text" value="<?= e($f['state']) ?>" required maxlength="80" autocomplete="address-level1"><?= field_err($errors, 'state') ?></div>
          <div class="field full<?= field_cls($errors, 'notes') ?>"><label for="c-notes">Order notes <span class="muted">(optional)</span></label>
            <textarea id="c-notes" name="notes" rows="3" maxlength="500"><?= e($f['notes']) ?></textarea><?= field_err($errors, 'notes') ?></div>
        </div>
        <h2>Payment</h2>
        <p class="muted">No payment is needed for this demo. Placing the order simply records it so you can see the full flow.</p>
        <button class="btn btn-primary btn-large btn-block" type="submit">Place demo order</button>
      </form>

      <aside class="summary" aria-label="Order summary">
        <h2>Order summary</h2>
        <ul class="mini-lines">
          <?php foreach ($lines as $l): ?>
          <li><img src="<?= e(url($l['product']['image'])) ?>" alt="" width="48" height="60">
            <span><?= e($l['product']['name']) ?><small>Qty <?= (int)$l['qty'] ?></small></span>
            <b><?= e(money($l['total'])) ?></b></li>
          <?php endforeach; ?>
        </ul>
        <dl>
          <div><dt>Subtotal</dt><dd><?= e(money($tot['subtotal'])) ?></dd></div>
          <div><dt>Delivery</dt><dd><?= $tot['shipping'] === 0 ? 'Free' : e(money($tot['shipping'])) ?></dd></div>
          <div class="grand"><dt>Total</dt><dd><?= e(money($tot['total'])) ?></dd></div>
        </dl>
        <a class="btn btn-ghost btn-block" href="<?= e(url('cart.php')) ?>">Edit cart</a>
      </aside>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
