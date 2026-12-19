<?php
/** @var int $page, $pages */
if ($pages > 1):
  $q = $_GET; ?>
<nav class="pager" aria-label="Pagination">
  <?php if ($page > 1): $q['page'] = $page - 1; ?><a href="?<?= e(http_build_query($q)) ?>" aria-label="Previous"><i class="fa-solid fa-chevron-left"></i></a><?php endif; ?>
  <?php for ($i = 1; $i <= $pages; $i++): $q['page'] = $i; ?><a href="?<?= e(http_build_query($q)) ?>" class="<?= $i === $page ? 'on' : '' ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a><?php endfor; ?>
  <?php if ($page < $pages): $q['page'] = $page + 1; ?><a href="?<?= e(http_build_query($q)) ?>" aria-label="Next"><i class="fa-solid fa-chevron-right"></i></a><?php endif; ?>
</nav>
<?php endif; ?>
