<?php
include 'layouts/header.php';
$total = (int)val("SELECT COUNT(*) FROM news WHERE status = 'published' AND published_at <= NOW()");
$pg = paginate($total, 9);
$items = rows("SELECT title, slug, summary, image, published_at FROM news WHERE status = 'published' AND published_at <= NOW() ORDER BY published_at DESC LIMIT ? OFFSET ?", [$pg['per'], $pg['offset']]);
?>
<section class="news-section" style="padding-top:40px"><div class="section-header"><h2>School News</h2><p>The latest from Great Heights College.</p></div>
<div class="news-wrapper">
<?php if (!$items): ?><p style="text-align:center;color:#666">No news has been published yet.</p><?php endif; ?>
<?php foreach ($items as $n): ?>
<div class="news-item"><div class="news-image"><img loading="lazy" src="<?= e(img_src($n['image'], 'assets/images/news1.png')) ?>" alt="<?= e($n['title']) ?>"></div>
<div class="news-content"><small style="color:#888"><?= e(fdate($n['published_at'])) ?></small><h3><?= e($n['title']) ?></h3><p><?= e($n['summary']) ?></p><a class="news-btn" href="news-view.php?slug=<?= urlencode($n['slug']) ?>">Read More</a></div></div>
<?php endforeach; ?></div>
<div style="max-width:900px;margin:20px auto"><?= pager($pg) ?></div></section>
<?php include 'layouts/footer.php'; ?>
