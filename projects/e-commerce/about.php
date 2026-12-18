<?php
$page_title = 'About WishCraft';
$nav_active = 'about';
require __DIR__ . '/includes/header.php';
?>
<section class="page-head">
  <div class="container"><h1>About WishCraft</h1><p>Cards with a little more heart.</p></div>
</section>
<section class="section tight">
  <div class="container narrow prose">
    <p>WishCraft started with a simple idea: a birthday card should feel like it was chosen just for the person opening it. So we design cards for real people, the giggly kid, the partner who deserves something romantic, the friend who loves a bad joke and the parent who has seen it all.</p>
    <p>Every design is blank inside so your own words take centre stage. Cards are printed on recycled card stock and come with a kraft envelope, ready to sign and send.</p>
    <div class="values">
      <div class="value"><h3>Designed with care</h3><p>Sixteen original designs across five occasions, with new ones added often.</p></div>
      <div class="value"><h3>Made to keep</h3><p>Thick recycled card with clean, colourful printing that lasts on the mantelpiece.</p></div>
      <div class="value"><h3>Easy to send</h3><p>Simple ordering, clear delivery fees and free delivery on larger orders.</p></div>
    </div>
    <p class="muted small">WishCraft is a demonstration store created for a web development portfolio. Orders are simulated and no products are shipped.</p>
    <p><a class="btn btn-primary" href="<?= e(url('shop.php')) ?>">Browse the collection</a></p>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
