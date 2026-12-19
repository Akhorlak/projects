<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'keoraEats — Good Food. Happy You.';
$cats = db()->query('SELECT * FROM categories WHERE is_active=1 ORDER BY sort_order')->fetchAll();
$featured = db()->query('SELECT * FROM products WHERE is_active=1 AND is_featured=1 ORDER BY popularity DESC LIMIT 4')->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<section class="hero" style="--hero:url('<?= img('hero-food.jpg') ?>')">
  <div class="container hero-in">
    <p class="eyebrow">Fresh Food · Great Taste · Always</p>
    <h1>Welcome to<br>keora<span>Eats</span></h1>
    <p class="lead">Delicious meals, made fresh and delivered to your doorstep. Taste the difference!</p>
    <a class="btn" href="<?= url('menu.php') ?>">Order Now <i class="fa-solid fa-arrow-right"></i></a>
  </div>
</section>

<section class="section"><div class="container">
  <div class="sec-head"><div><h2>Shop by Category</h2><p class="muted">Find your favorite meal, all in one place.</p></div><a class="more" href="<?= url('menu.php') ?>">View All <i class="fa-solid fa-arrow-right"></i></a></div>
  <div class="cat-grid">
    <?php foreach ($cats as $c): ?>
      <a class="cat" href="<?= url('menu.php?category=' . urlencode($c['slug'])) ?>"><img src="<?= img($c['image']) ?>" alt="" loading="lazy" width="96" height="76"><span><?= e($c['name']) ?></span></a>
    <?php endforeach; ?>
  </div>
</div></section>

<section class="section alt"><div class="container">
  <div class="sec-head"><div><h2>Featured Dishes</h2><p class="muted">Our most popular meals, loved by our customers.</p></div><a class="more" href="<?= url('menu.php') ?>">View All <i class="fa-solid fa-arrow-right"></i></a></div>
  <div class="grid grid-4"><?php foreach ($featured as $p) include __DIR__ . '/includes/product-card.php'; ?></div>
  <div class="promo" style="--bg:url('<?= img('delivery-banner.jpg') ?>')">
    <i class="fa-solid fa-truck-fast"></i>
    <div><h3>Fast &amp; Reliable Delivery</h3><p>Hot meals. Fresh ingredients. Right to your door.</p><a class="btn btn-sm" href="<?= url('menu.php') ?>">Order Now <i class="fa-solid fa-arrow-right"></i></a></div>
  </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
