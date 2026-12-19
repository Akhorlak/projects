<?php /** @var string $heroTitle, $heroEyebrow, $heroText */ ?>
<section class="hero hero-sm" style="--hero:url('<?= img('hero-food.jpg') ?>')"><div class="container hero-in">
  <?php if (!empty($heroEyebrow)): ?><p class="eyebrow"><?= e($heroEyebrow) ?></p><?php endif; ?>
  <h1><?= $heroTitle /* trusted markup */ ?></h1><?php if (!empty($heroText)): ?><p class="lead"><?= e($heroText) ?></p><?php endif; ?>
</div></section>
