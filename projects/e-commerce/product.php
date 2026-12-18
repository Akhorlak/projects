<?php
require_once __DIR__ . '/includes/bootstrap.php';
$slug = isset($_GET['slug']) && is_string($_GET['slug']) ? $_GET['slug'] : '';
$p = product_get($slug);

if (!$p) {
    http_response_code(404);
    $page_title = 'Card not found';
    require __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container narrow empty"><h1>Card not found</h1><p>That design is not in our collection.</p>'
       . '<a class="btn btn-primary" href="' . e(url('shop.php')) . '">Browse all cards</a></div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$nav_active = 'shop';
$page_title = $p['name'] . ' birthday card';
$page_desc  = $p['description'];
require __DIR__ . '/includes/header.php';

$max = cart_max_qty($p);
$related = [];
foreach (products_all() as $r) {
    if ($r['slug'] !== $p['slug'] && $r['category'] === $p['category']) { $related[] = $r; }
}
if (count($related) < 4) {
    foreach (products_all() as $r) {
        if ($r['slug'] !== $p['slug'] && $r['category'] !== $p['category'] && count($related) < 4) { $related[] = $r; }
    }
}
$related = array_slice($related, 0, 4);
?>
<section class="section tight">
  <div class="container">
    <nav class="crumbs" aria-label="Breadcrumb">
      <a href="<?= e(url('index.php')) ?>">Home</a> /
      <a href="<?= e(url('shop.php')) ?>">Shop</a> /
      <a href="<?= e(url('shop.php?cat=' . category_slug_of($p['category']))) ?>"><?= e(category_label($p)) ?></a> /
      <span><?= e($p['name']) ?></span>
    </nav>
    <div class="detail">
      <div class="detail-media">
        <img src="<?= e(url($p['image'])) ?>" alt="<?= e($p['name']) ?> birthday card" width="600" height="750">
      </div>
      <div class="detail-info">
        <p class="eyebrow"><?= e(category_label($p)) ?></p>
        <h1><?= e($p['name']) ?></h1>
        <p class="detail-price"><?= e(money($p['price'])) ?></p>
        <p class="stock <?= $p['stock'] < 1 ? 'out' : ($p['stock'] <= 5 ? 'low' : 'in') ?>">
          <?php if ($p['stock'] < 1): ?>Out of stock
          <?php elseif ($p['stock'] <= 5): ?>Low stock: only <?= (int)$p['stock'] ?> left
          <?php else: ?>In stock, ready to ship<?php endif; ?>
        </p>
        <p class="detail-desc"><?= e($p['description']) ?></p>

        <?php if ($max > 0): ?>
        <form class="buy-form js-add-form" method="post" action="<?= e(url('cart_action.php')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add">
          <input type="hidden" name="slug" value="<?= e($p['slug']) ?>">
          <input type="hidden" name="return" value="<?= e(current_ref('cart.php')) ?>">
          <div class="qty" data-qty>
            <button type="button" data-step="-1" aria-label="Decrease quantity">&minus;</button>
            <input type="number" name="qty" value="1" min="1" max="<?= (int)$max ?>" inputmode="numeric" aria-label="Quantity">
            <button type="button" data-step="1" aria-label="Increase quantity">+</button>
          </div>
          <button class="btn btn-primary btn-large" type="submit">Add to cart</button>
        </form>
        <?php else: ?>
        <p><a class="btn btn-outline" href="<?= e(url('shop.php?cat=' . category_slug_of($p['category']))) ?>">See similar cards</a></p>
        <?php endif; ?>

        <ul class="spec-list">
          <li><strong>Size</strong> A5 (148 &times; 210 mm)</li>
          <li><strong>Paper</strong> 350gsm recycled card</li>
          <li><strong>Inside</strong> Blank, ready for your message</li>
          <li><strong>Includes</strong> Kraft envelope</li>
          <li><strong>Delivery</strong> <?= e(money(config('shipping_flat'))) ?> flat, free over <?= e(money(config('free_shipping_over'))) ?></li>
        </ul>
      </div>
    </div>
  </div>
</section>

<?php if ($related): ?>
<section class="section section-tint">
  <div class="container">
    <div class="section-head"><h2>You might also like</h2></div>
    <div class="product-grid">
      <?php foreach ($related as $r) { echo product_card($r); } ?>
    </div>
  </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
