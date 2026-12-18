<?php
$page_title = 'Birthday Cards for Every Moment';
$nav_active = 'home';
require __DIR__ . '/includes/header.php';

$all = products_all();
$pick = function ($flag, $n) use ($all) {
    $out = [];
    foreach ($all as $p) { if (!empty($p[$flag]) && $p['stock'] > 0) { $out[] = $p; } }
    return array_slice($out, 0, $n);
};
$catImg = ['kids' => 'kids', 'partners' => 'partners', 'funny' => 'funny', 'milestones' => 'milestones', 'family' => 'family'];
?>
<section class="hero">
  <div class="container hero-grid">
    <div class="hero-copy">
      <p class="eyebrow eyebrow-light">Birthday cards, beautifully made</p>
      <h1>Magical birthday cards for magical moments</h1>
      <p class="lead">Unique, heartwarming and funny cards for kids, partners, family and friends. Blank inside, envelope included, ready for your words.</p>
      <div class="hero-cta">
        <a class="btn btn-primary btn-large" href="<?= e(url('shop.php')) ?>">Shop all cards</a>
        <a class="btn btn-outline-light btn-large" href="#categories">Browse by occasion</a>
      </div>
      <ul class="hero-points">
        <li>Free delivery over <?= e(money(config('free_shipping_over'))) ?></li>
        <li>Recycled card stock</li>
        <li>16 designs, 5 occasions</li>
      </ul>
    </div>
    <div class="hero-art">
      <img src="<?= e(asset('img/hero.svg')) ?>" alt="A fan of colourful WishCraft birthday cards" width="980" height="760">
    </div>
  </div>
</section>

<section class="section" id="categories">
  <div class="container">
    <div class="section-head"><h2>Shop by category</h2><p>Find the right card for the right person.</p></div>
    <div class="category-grid">
      <?php foreach (categories() as $slug => $c): ?>
      <a class="category-card reveal" href="<?= e(url('shop.php?cat=' . $slug)) ?>">
        <img src="<?= e(asset('img/categories/' . $catImg[$slug] . '.svg')) ?>" alt="" width="800" height="520" loading="lazy">
        <span class="category-label"><strong><?= e($c['name']) ?></strong><small><?= e($c['blurb']) ?></small></span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section-tint">
  <div class="container">
    <div class="section-head row"><div><h2>Featured cards</h2><p>Hand-picked favourites from our studio.</p></div><a class="text-link" href="<?= e(url('shop.php')) ?>">View all &rarr;</a></div>
    <div class="product-grid">
      <?php foreach ($pick('featured', 4) as $p) { echo product_card($p); } ?>
    </div>
  </div>
</section>

<section class="promo">
  <div class="container promo-grid">
    <div>
      <p class="eyebrow eyebrow-light">Milestone birthdays</p>
      <h2>Sixteen, thirty, fifty. Make the big ones count.</h2>
      <p>Bold numbers, confetti and room for a long message. Every milestone deserves its own card.</p>
    </div>
    <a class="btn btn-primary btn-large" href="<?= e(url('shop.php?cat=milestones')) ?>">Shop milestones</a>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head row"><div><h2>New arrivals</h2><p>Fresh designs, just in.</p></div><a class="text-link" href="<?= e(url('shop.php?sort=newest')) ?>">See what&rsquo;s new &rarr;</a></div>
    <div class="product-grid">
      <?php foreach ($pick('new', 4) as $p) { echo product_card($p); } ?>
    </div>
  </div>
</section>

<section class="section section-tint">
  <div class="container">
    <div class="section-head row"><div><h2>Best sellers</h2><p>The cards our customers send most.</p></div></div>
    <div class="product-grid">
      <?php foreach ($pick('bestseller', 4) as $p) { echo product_card($p); } ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container narrow">
    <div class="section-head"><h2>What our customers say</h2></div>
    <div class="testimonials">
      <figure class="testimonial reveal"><blockquote>Absolutely loved the card! It was really good, and arrived on time.</blockquote><figcaption>Desmond E., Imo</figcaption></figure>
      <figure class="testimonial reveal"><blockquote>High quality prints and loves the uniqueness. Definitely ordering again.</blockquote><figcaption>John D., Ogun</figcaption></figure>
      <figure class="testimonial reveal"><blockquote>Pleasure shopping with you. Your card made my day.</blockquote><figcaption>Denrele T., Lagos</figcaption></figure>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
