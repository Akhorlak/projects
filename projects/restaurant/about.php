<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'About keoraEats — Good Food, Better Moments'; $pageDesc = 'Learn the story and values behind keoraEats: fresh ingredients, authentic recipes and reliable delivery.';
require __DIR__ . '/includes/header.php';
$heroEyebrow = 'About Us'; $heroTitle = 'Good Food,<br>Better <span>Moments</span>'; $heroText = 'At keoraEats, we believe food brings people together. We serve fresh, delicious meals made with quality ingredients and lots of love.';
include __DIR__ . '/includes/page-hero.php';
?>
<section class="section"><div class="container split">
  <div><p class="eyebrow small up">Our Story</p><h2>From a Simple Idea to keoraEats</h2><br>
    <p class="muted">keoraEats started with a simple mission — to make great food easily accessible to everyone. We're passionate about creating meals that are fresh, tasty and affordable, using high-quality ingredients and authentic recipes.</p><br>
    <p class="muted">What began as a small kitchen dream has grown into a trusted food brand, serving delicious meals to families, students and food lovers everywhere.</p><br>
    <a class="btn" href="<?= url('menu.php') ?>">Our Menu <i class="fa-solid fa-arrow-right"></i></a></div>
  <div class="photo-frame"><img src="<?= img('chef.jpg') ?>" alt="keoraEats chef" loading="lazy" width="640" height="470"></div>
</div></section>
<section class="section alt cream"><div class="container split why">
  <div><p class="eyebrow small up">Why Choose Us</p><h2>More Than Just Food</h2><p class="muted">We go the extra mile to give you the best food experience, every time.</p></div>
  <div class="why-grid">
    <?php foreach ([['fa-leaf', 'Fresh Ingredients', 'We use only the freshest and highest quality ingredients.'], ['fa-hat-chef', 'Authentic Recipes', 'Traditional flavors, made with love.'], ['fa-truck-fast', 'Fast & Reliable', 'Your food, delivered on time, every time.'], ['fa-heart', 'Customer Satisfaction', 'Your happiness is our priority.']] as [$i, $t, $x]): ?>
      <div class="why-item"><span class="ico"><i class="fa-solid <?= $i ?>"></i></span><h3><?= $t ?></h3><p class="muted small"><?= $x ?></p></div>
    <?php endforeach; ?>
  </div>
</div></section>
<section class="section"><div class="container split">
  <div class="photo-frame"><img src="<?= img('jollof-rice.jpg') ?>" alt="Jollof rice and grilled chicken" loading="lazy" width="640" height="400"></div>
  <div><p class="eyebrow small up">Our Values</p><h2>Quality, Community, and You</h2><br>
    <p class="muted">We're more than just a food shop — we're a community of food lovers. Our values guide everything we do, from the kitchen to your doorstep.</p><br>
    <div class="vals"><?php foreach ([['fa-leaf', 'Quality', 'Better food. A healthier you.'], ['fa-users', 'Community', 'Good food brings people together.'], ['fa-heart', 'You', 'Your satisfaction means everything.']] as [$i, $t, $x]): ?>
      <div><span class="ico solid"><i class="fa-solid <?= $i ?>"></i></span><b><?= $t ?></b><p class="muted small"><?= $x ?></p></div><?php endforeach; ?></div>
  </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
