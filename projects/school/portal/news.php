<?php
require __DIR__ . '/../app/bootstrap.php';
$s = require_student();
$page_title = 'News & Events'; $active = 'news';
$news = rows("SELECT title, slug, summary, image, published_at FROM news WHERE status = 'published' AND published_at <= NOW() ORDER BY published_at DESC LIMIT 12");
$events = rows("SELECT id, title, venue, starts_at, ends_at FROM events WHERE status = 'published' AND COALESCE(ends_at, starts_at) >= NOW() ORDER BY starts_at LIMIT 12");
include 'includes/header.php';
?>
<div class="page-head"><div><h1>News &amp; Events</h1></div></div>
<div class="grid g2">
<div class="card"><h3>Latest news</h3><?php if (!$news): ?><div class="empty"><p>No news yet.</p></div><?php else: ?><ul class="list-plain"><?php foreach ($news as $n): ?>
<li><span><a href="<?= e(base_url('news-view.php?slug=' . urlencode($n['slug']))) ?>"><b><?= e($n['title']) ?></b></a><br><small class="locked"><?= e($n['summary']) ?></small></span><span class="locked"><?= e(fdate($n['published_at'])) ?></span></li><?php endforeach; ?></ul><?php endif; ?></div>
<div class="card"><h3>Upcoming events</h3><?php if (!$events): ?><div class="empty"><p>No upcoming events.</p></div><?php else: ?><ul class="list-plain"><?php foreach ($events as $ev): ?>
<li><span><a href="<?= e(base_url('event-view.php?id=' . (int)$ev['id'])) ?>"><b><?= e($ev['title']) ?></b></a><br><small class="locked"><?= e($ev['venue']) ?></small></span><span><?= e(fdate($ev['starts_at'], 'j M, g:i a')) ?></span></li><?php endforeach; ?></ul><?php endif; ?></div>
</div>
<?php include 'includes/footer.php'; ?>
