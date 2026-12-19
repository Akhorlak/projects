<?php
include 'layouts/header.php';
$past = qs('when') === 'past';
$cond = $past ? "COALESCE(ends_at, starts_at) < NOW()" : "COALESCE(ends_at, starts_at) >= NOW()";
$total = (int)val("SELECT COUNT(*) FROM events WHERE status = 'published' AND $cond");
$pg = paginate($total, 9);
$items = rows("SELECT id, title, image, venue, starts_at FROM events WHERE status = 'published' AND $cond ORDER BY starts_at " . ($past ? 'DESC' : 'ASC') . " LIMIT ? OFFSET ?", [$pg['per'], $pg['offset']]);
?>
<section class="events-section" style="padding-top:40px"><h2 class="section-title"><?= $past ? 'Past Events' : 'Upcoming Events' ?></h2>
<p style="text-align:center;margin-bottom:20px"><a href="events.php">Upcoming</a> · <a href="events.php?when=past">Past</a></p>
<div class="events-container">
<?php if (!$items): ?><p style="text-align:center;color:#666;width:100%">No events to show.</p><?php endif; ?>
<?php foreach ($items as $ev): ?><div class="event-card"><img loading="lazy" src="<?= e(img_src($ev['image'], 'assets/images/event1.png')) ?>" alt="">
<div class="event-content"><h3><?= e($ev['title']) ?></h3><p><?= e(fdate($ev['starts_at'], 'F j, Y')) ?><?= $ev['venue'] ? ' · ' . e($ev['venue']) : '' ?></p><a class="btn small-btn" href="event-view.php?id=<?= (int)$ev['id'] ?>">View Event</a></div></div><?php endforeach; ?></div>
<div style="max-width:900px;margin:20px auto"><?= pager($pg) ?></div></section>
<?php include 'layouts/footer.php'; ?>
