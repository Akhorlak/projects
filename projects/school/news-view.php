<?php
include 'layouts/header.php';
$slug = qs('slug');
$n = row("SELECT * FROM news WHERE slug = ?", [$slug]);
// Unpublished/future articles are visible only to authorised staff (preview)
$visible = $n && (($n['status'] === 'published' && strtotime($n['published_at']) <= time()) || can('content.manage'));
if (!$visible) { http_response_code(404); }
?>
<section style="max-width:820px;margin:40px auto;padding:0 20px;min-height:50vh">
<?php if (!$visible): ?><h2>Article not found</h2><p><a href="news.php">Back to news</a></p>
<?php else: ?>
<?php if ($n['status'] !== 'published'): ?><p style="background:#fff6e0;padding:10px 14px;border-left:4px solid #c9a227"><b>Preview:</b> this article is <?= e($n['status']) ?> and not visible to the public.</p><?php endif; ?>
<h1 style="font-family:Georgia,serif;margin:14px 0 6px"><?= e($n['title']) ?></h1><p style="color:#888;margin-bottom:18px"><?= e(fdate($n['published_at'])) ?></p>
<?php if ($n['image']): ?><img src="<?= e(img_src($n['image'])) ?>" alt="" style="width:100%;max-height:420px;object-fit:cover;margin-bottom:20px"><?php endif; ?>
<div style="line-height:1.8"><?= nl2br(e($n['body'])) ?></div><p style="margin-top:28px"><a href="news.php">&larr; All news</a></p>
<?php endif; ?></section>
<?php include 'layouts/footer.php'; ?>
