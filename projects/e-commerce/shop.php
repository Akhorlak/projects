<?php
$nav_active = 'shop';
require_once __DIR__ . '/includes/bootstrap.php';

$cats = categories();
$q    = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$q    = substr($q, 0, 80);
$cat  = isset($_GET['cat']) && is_string($_GET['cat']) && isset($cats[$_GET['cat']]) ? $_GET['cat'] : '';
$sorts = ['featured' => 'Featured', 'newest' => 'Newest', 'price-asc' => 'Price: low to high', 'price-desc' => 'Price: high to low', 'name' => 'Name A–Z'];
$sort = isset($_GET['sort']) && is_string($_GET['sort']) && isset($sorts[$_GET['sort']]) ? $_GET['sort'] : 'featured';

$list = [];
foreach (products_all() as $p) {
    if ($cat !== '' && category_slug_of($p['category']) !== $cat) { continue; }
    if ($q !== '') {
        $hay = $p['name'] . ' ' . $p['description'] . ' ' . $p['category'];
        if (stripos($hay, $q) === false) { continue; }
    }
    $list[] = $p;
}
usort($list, function ($a, $b) use ($sort) {
    switch ($sort) {
        case 'price-asc':  return $a['price'] - $b['price'] ?: $a['order'] - $b['order'];
        case 'price-desc': return $b['price'] - $a['price'] ?: $a['order'] - $b['order'];
        case 'name':       return strcasecmp($a['name'], $b['name']);
        case 'newest':     return ((int)$b['new'] - (int)$a['new']) ?: ($b['order'] - $a['order']);
        default:           return ((int)$b['featured'] + (int)$b['bestseller'] - (int)$a['featured'] - (int)$a['bestseller']) ?: ($a['order'] - $b['order']);
    }
});

$page_title = $cat !== '' ? $cats[$cat]['name'] . ' cards' : ($q !== '' ? 'Search: ' . $q : 'Shop all cards');
require __DIR__ . '/includes/header.php';
?>
<section class="page-head">
  <div class="container">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="<?= e(url('index.php')) ?>">Home</a> / <span>Shop</span></nav>
    <h1><?= e($cat !== '' ? $cats[$cat]['name'] : 'Shop all cards') ?></h1>
    <p><?= e($cat !== '' ? $cats[$cat]['blurb'] : 'Every design, blank inside and ready to send.') ?></p>
  </div>
</section>

<section class="section tight">
  <div class="container">
    <form class="shop-tools" method="get" action="<?= e(url('shop.php')) ?>">
      <div class="field grow">
        <label for="shop-q">Search</label>
        <input id="shop-q" type="search" name="q" value="<?= e($q) ?>" placeholder="Try “love”, “funny” or “30”" maxlength="80">
      </div>
      <div class="field">
        <label for="shop-cat">Category</label>
        <select id="shop-cat" name="cat">
          <option value="">All categories</option>
          <?php foreach ($cats as $slug => $c): ?>
          <option value="<?= e($slug) ?>"<?= $slug === $cat ? ' selected' : '' ?>><?= e($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="shop-sort">Sort by</label>
        <select id="shop-sort" name="sort">
          <?php foreach ($sorts as $k => $label): ?>
          <option value="<?= e($k) ?>"<?= $k === $sort ? ' selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button class="btn btn-primary" type="submit">Apply</button>
    </form>

    <div class="chips" aria-label="Quick category filters">
      <a class="chip<?= $cat === '' ? ' on' : '' ?>" href="<?= e(url('shop.php')) ?>">All</a>
      <?php foreach ($cats as $slug => $c): ?>
      <a class="chip<?= $slug === $cat ? ' on' : '' ?>" href="<?= e(url('shop.php?cat=' . $slug)) ?>"><?= e($c['name']) ?></a>
      <?php endforeach; ?>
    </div>

    <p class="result-count"><?= count($list) ?> card<?= count($list) === 1 ? '' : 's' ?><?= $q !== '' ? ' for “' . e($q) . '”' : '' ?></p>

    <?php if ($list): ?>
      <div class="product-grid">
        <?php foreach ($list as $p) { echo product_card($p); } ?>
      </div>
    <?php else: ?>
      <div class="empty">
        <h2>No cards found</h2>
        <p>Try a different word or clear the filters.</p>
        <a class="btn btn-primary" href="<?= e(url('shop.php')) ?>">Show all cards</a>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
