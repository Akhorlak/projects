<?php /** @var array $p */ $link = url('product.php?slug=' . urlencode($p['slug'])); ?>
<article class="card">
  <a href="<?= $link ?>" class="card-img"><img src="<?= img($p['image']) ?>" alt="<?= e($p['name']) ?>" loading="lazy" width="440" height="270"></a>
  <button class="fav" aria-label="Add to favourites"><i class="fa-regular fa-heart"></i></button>
  <div class="card-body">
    <h3><a href="<?= $link ?>"><?= e($p['name']) ?></a></h3>
    <?php if (!empty($show_desc)): ?><p class="muted small"><?= e($p['short_description']) ?></p><?php endif; ?>
    <div class="price"><?= money((float) $p['price']) ?></div>
    <div class="rating"><i class="fa-solid fa-star"></i> <b><?= number_format((float) $p['rating'], 1) ?></b> <span>(<?= (int) $p['review_count'] ?>)</span></div>
    <button class="btn btn-block add-cart" data-id="<?= (int) $p['id'] ?>"><i class="fa-solid fa-cart-shopping"></i> Add to Cart</button>
  </div>
</article>
