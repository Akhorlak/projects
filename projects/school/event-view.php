<?php
include 'layouts/header.php';
$ev = row('SELECT * FROM events WHERE id = ?', [(int)qs('id')]);
$visible = $ev && ($ev['status'] === 'published' || can('content.manage'));
if (!$visible) { http_response_code(404); }
?>
<section style="max-width:820px;margin:40px auto;padding:0 20px;min-height:50vh">
<?php if (!$visible): ?><h2>Event not found</h2><p><a href="events.php">Back to events</a></p>
<?php else: ?>
<?php if ($ev['status'] !== 'published'): ?><p style="background:#fff6e0;padding:10px 14px;border-left:4px solid #c9a227"><b>Preview:</b> this event is <?= e($ev['status']) ?>.</p><?php endif; ?>
<h1 style="font-family:Georgia,serif;margin:14px 0 6px"><?= e($ev['title']) ?></h1>
<p style="color:#555;margin-bottom:18px"><b><?= e(fdatetime($ev['starts_at'])) ?></b><?= $ev['ends_at'] ? ' – ' . e(fdatetime($ev['ends_at'])) : '' ?><?= $ev['venue'] ? ' · ' . e($ev['venue']) : '' ?></p>
<?php if ($ev['image']): ?><img src="<?= e(img_src($ev['image'])) ?>" alt="" style="width:100%;max-height:420px;object-fit:cover;margin-bottom:20px"><?php endif; ?>
<div style="line-height:1.8"><?= nl2br(e($ev['description'])) ?></div><p style="margin-top:28px"><a href="events.php">&larr; All events</a></p>
<?php endif; ?></section>
<?php include 'layouts/footer.php'; ?>
