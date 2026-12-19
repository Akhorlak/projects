<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/catalog.php';
$slug = preg_replace('/[^a-z0-9-]/', '', $_GET['category'] ?? '') ?: null;
$q = trim($_GET['q'] ?? ''); $sort = $_GET['sort'] ?? 'popular';
[$products, $total, $page, $pages] = catalog($slug, $q, $sort, (int) ($_GET['page'] ?? 1));
$cats = db()->query('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id=c.id AND p.is_active=1) n FROM categories c WHERE c.is_active=1 ORDER BY sort_order')->fetchAll();
$all = array_sum(array_column($cats, 'n'));
$activeName = 'All Foods'; foreach ($cats as $c) if ($c['slug'] === $slug) $activeName = $c['name'];
$pageTitle = $activeName . ' — Menu | keoraEats'; $pageDesc = 'Browse the keoraEats menu: ' . $activeName . '.';
require __DIR__ . '/includes/header.php';
$heroEyebrow = 'Delicious Meals, Made Fresh'; $heroTitle = 'Our <span>Menu</span>'; $heroText = 'Explore our delicious meals, carefully prepared with fresh ingredients and authentic flavors.';
include __DIR__ . '/includes/page-hero.php';
?>
<div class="container menu-layout">
  <aside class="side">
    <h2>Categories</h2>
    <a class="side-link <?= !$slug ? 'on' : '' ?>" href="<?= url('menu.php') ?>">All Foods <span><?= $all ?></span></a>
    <?php foreach ($cats as $c): ?><a class="side-link <?= $slug === $c['slug'] ? 'on' : '' ?>" href="<?= url('menu.php?category=' . urlencode($c['slug'])) ?>"><?= e($c['name']) ?> <span><?= (int) $c['n'] ?></span></a><?php endforeach; ?>
  </aside>
  <section class="menu-main">
    <div class="menu-top">
      <div><h2><?= e($activeName) ?></h2><p class="muted">Our full menu, all in one place.</p></div>
      <form method="get" class="filters">
        <?php if ($slug): ?><input type="hidden" name="category" value="<?= e($slug) ?>"><?php endif; ?>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search food…" aria-label="Search food">
        <select name="sort" aria-label="Sort by" onchange="this.form.submit()">
          <?php foreach (['popular' => 'Popular', 'price_asc' => 'Price: Low to High', 'price_desc' => 'Price: High to Low', 'rating' => 'Rating'] as $k => $l): ?><option value="<?= $k ?>" <?= $sort === $k ? 'selected' : '' ?>>Sort by: <?= $l ?></option><?php endforeach; ?>
        </select>
      </form>
    </div>
    <?php if (!$products): ?>
      <div class="empty"><i class="fa-regular fa-face-frown"></i><h3>No dishes found</h3><p class="muted">Try another search or category.</p><a class="btn btn-sm" href="<?= url('menu.php') ?>">View all foods</a></div>
    <?php else: ?>
      <div class="grid grid-3"><?php $show_desc = true; foreach ($products as $p) include __DIR__ . '/includes/product-card.php'; ?></div>
      <?php include __DIR__ . '/includes/pagination.php'; ?>
    <?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
