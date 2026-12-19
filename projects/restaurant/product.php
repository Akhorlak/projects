<?php
require_once __DIR__ . '/includes/functions.php';
$st = db()->prepare('SELECT p.*, c.name cat_name, c.slug cat_slug FROM products p JOIN categories c ON c.id=p.category_id WHERE p.slug=? AND p.is_active=1');
$st->execute([$_GET['slug'] ?? '']); $p = $st->fetch();
if (!$p) { http_response_code(404); $pageTitle = 'Not found'; require __DIR__ . '/includes/header.php'; echo '<div class="container empty"><h3>Dish not found</h3><a class="btn btn-sm" href="' . url('menu.php') . '">Back to menu</a></div>'; require __DIR__ . '/includes/footer.php'; exit; }
$imgs = db()->prepare('SELECT image FROM product_images WHERE product_id=? ORDER BY sort_order'); $imgs->execute([$p['id']]);
$gallery = array_column($imgs->fetchAll(), 'image') ?: [$p['image']];
$os = db()->prepare('SELECT * FROM product_options WHERE product_id=? ORDER BY id'); $os->execute([$p['id']]);
$groups = []; foreach ($os->fetchAll() as $o) $groups[$o['group_name']][] = $o;
$rv = db()->prepare('SELECT r.*, u.name FROM reviews r JOIN users u ON u.id=r.user_id WHERE r.product_id=? ORDER BY r.created_at DESC LIMIT 10'); $rv->execute([$p['id']]); $reviews = $rv->fetchAll();
$rel = db()->prepare('SELECT * FROM products WHERE is_active=1 AND id<>? ORDER BY (category_id=?) DESC, popularity DESC LIMIT 5'); $rel->execute([$p['id'], $p['category_id']]);
$pageTitle = $p['name'] . ' | keoraEats'; $pageDesc = $p['short_description'];
require __DIR__ . '/includes/header.php';
?>
<div class="container crumbs"><a href="<?= url('index.php') ?>">Home</a> <i class="fa-solid fa-chevron-right"></i> <a href="<?= url('menu.php') ?>">All Foods</a> <i class="fa-solid fa-chevron-right"></i> <span><?= e($p['name']) ?></span></div>
<div class="container pd">
  <div class="pd-gal">
    <img id="mainImg" src="<?= img($gallery[0]) ?>" alt="<?= e($p['name']) ?>" width="640" height="430">
    <?php if (count($gallery) > 1): ?><div class="thumbs"><?php foreach ($gallery as $i => $g): ?><button type="button" class="<?= $i ? '' : 'on' ?>" data-src="<?= img($g) ?>" aria-label="Image <?= $i + 1 ?>"><img src="<?= img($g) ?>" alt="" loading="lazy"></button><?php endforeach; ?></div><?php endif; ?>
  </div>
  <div class="pd-info">
    <a class="eyebrow small" href="<?= url('menu.php?category=' . urlencode($p['cat_slug'])) ?>"><?= e($p['cat_name']) ?></a>
    <h1><?= e($p['name']) ?></h1>
    <div class="rating"><i class="fa-solid fa-star"></i> <b><?= number_format((float) $p['rating'], 1) ?></b> (<?= (int) $p['review_count'] ?> reviews)</div>
    <div class="pd-price" id="pdPrice" data-base="<?= e((string) $p['price']) ?>" data-sym="<?= e(cfg('currency_symbol')) ?>"><?= money((float) $p['price']) ?></div>
    <p class="muted"><?= e($p['short_description']) ?></p>
    <?php foreach ($groups as $g => $opts): ?>
      <fieldset class="opt"><legend><?= e($g) ?></legend>
        <?php foreach ($opts as $o): ?><label><input type="radio" name="g_<?= md5($g) ?>" value="<?= (int) $o['id'] ?>" data-delta="<?= e((string) $o['price_delta']) ?>" <?= $o['is_default'] ? 'checked' : '' ?>> <?= e($o['label']) ?><?= $o['price_delta'] > 0 ? ' (+' . money((float) $o['price_delta']) . ')' : '' ?></label><?php endforeach; ?>
      </fieldset>
    <?php endforeach; ?>
    <div class="buy">
      <div class="qty" id="pdQty"><button type="button" data-d="-1" aria-label="Decrease">−</button><output id="qtyVal">1</output><button type="button" data-d="1" aria-label="Increase">+</button></div>
      <button class="btn add-cart" id="pdAdd" data-id="<?= (int) $p['id'] ?>" data-qty="1"><i class="fa-solid fa-cart-shopping"></i> Add to Cart</button>
    </div>
    <ul class="perks"><li><i class="fa-solid fa-leaf"></i> Fresh Ingredients</li><li><i class="fa-solid fa-shield-halved"></i> Hygienically Prepared</li><li><i class="fa-solid fa-truck-fast"></i> Fast Delivery</li></ul>
  </div>
</div>
<div class="container tabs-wrap">
  <div class="tabs" role="tablist"><?php foreach (['desc' => 'Description', 'ing' => 'Ingredients', 'nut' => 'Nutrition', 'rev' => 'Reviews (' . (int) $p['review_count'] . ')'] as $k => $l): ?><button role="tab" data-tab="<?= $k ?>" class="<?= $k === 'desc' ? 'on' : '' ?>"><?= e($l) ?></button><?php endforeach; ?></div>
  <div class="panel on" id="tab-desc"><h2>Description</h2><p><?= nl2br(e($p['description'] ?: $p['short_description'])) ?></p></div>
  <div class="panel" id="tab-ing"><h2>Ingredients</h2><p><?= e($p['ingredients'] ?: 'Not available yet.') ?></p></div>
  <div class="panel" id="tab-nut"><h2>Nutrition</h2><p><?= e($p['nutrition'] ?: 'Not available yet.') ?></p></div>
  <div class="panel" id="tab-rev"><h2>Customer Reviews</h2>
    <?php if (!$reviews): ?><p class="muted">No written reviews yet.</p><?php endif; ?>
    <?php foreach ($reviews as $r): ?><div class="review"><b><?= e($r['name']) ?></b> <span class="rating"><?= str_repeat('★', (int) $r['rating']) ?></span><p><?= e($r['comment']) ?></p></div><?php endforeach; ?>
  </div>
</div>
<section class="section alt"><div class="container">
  <p class="eyebrow small">You might also like</p><h2>Popular Choices</h2><br>
  <div class="grid grid-5"><?php foreach ($rel->fetchAll() as $p) include __DIR__ . '/includes/product-card.php'; ?></div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
