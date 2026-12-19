<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/catalog.php';
$q = trim($_GET['q'] ?? '');
[$products, $total, $page, $pages] = catalog(null, $q, 'popular', (int) ($_GET['page'] ?? 1), 12);
$pageTitle = 'Search: ' . $q . ' | keoraEats';
require __DIR__ . '/includes/header.php';
?>
<section class="section"><div class="container">
  <h2>Search results for “<?= e($q) ?>”</h2><p class="muted"><?= $total ?> dish<?= $total === 1 ? '' : 'es' ?> found</p><br>
  <?php if (!$products): ?>
    <div class="empty"><i class="fa-solid fa-magnifying-glass"></i><h3>No matches</h3><p class="muted">Check the spelling or browse the menu.</p><a class="btn btn-sm" href="<?= url('menu.php') ?>">Browse menu</a></div>
  <?php else: ?><div class="grid grid-4"><?php $show_desc = false; foreach ($products as $p) include __DIR__ . '/includes/product-card.php'; ?></div><?php include __DIR__ . '/includes/pagination.php'; endif; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
