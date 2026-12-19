<?php
require __DIR__ . '/../app/bootstrap.php';
$u = require_staff('content.manage');
$id = (int)qs('id'); $n = $id ? row('SELECT * FROM news WHERE id = ?', [$id]) : null; $mode = qs('new') || $id;
if (post_ok()) {
    $a = inp('action');
    if ($a === 'status') { $nid = inp_int('id'); $ns = inp('status'); if (in_array($ns, ['draft', 'published', 'archived'], true)) { q('UPDATE news SET status = ?, published_at = CASE WHEN ? = \'published\' AND published_at IS NULL THEN NOW() ELSE published_at END WHERE id = ?', [$ns, $ns, $nid]); audit('news.' . $ns, 'news', $nid); flash('success', 'Updated.'); } redirect('admin/news.php'); }
    $title = inp('title'); $sum = inp('summary'); $body = inp('body'); $stt = in_array(inp('status'), ['draft', 'published', 'archived'], true) ? inp('status') : 'draft'; $pub = inp('published_at'); $err = [];
    if ($title === '' || mb_strlen($title) > 200) { $err[] = 'Title is required (max 200).'; }
    if ($body === '') { $err[] = 'Article content is required.'; }
    if (mb_strlen($sum) > 500) { $err[] = 'Summary max 500 characters.'; }
    $pubAt = null; if ($pub !== '') { $ts = strtotime($pub); if (!$ts) { $err[] = 'Invalid publication date.'; } else { $pubAt = date('Y-m-d H:i:s', $ts); } }
    [$ok, $img] = handle_image_field('image', 'image_url', 'news', $n['image'] ?? null); if (!$ok) { $err[] = $img; }
    if ($err) { foreach ($err as $x) { flash('error', $x); } $n = array_merge($n ?: [], $_POST); $mode = true; }
    else {
        if ($stt === 'published' && !$pubAt) { $pubAt = $n['published_at'] ?? date('Y-m-d H:i:s'); }
        if ($id && $n) { q('UPDATE news SET title=?, slug=?, summary=?, body=?, image=?, status=?, published_at=? WHERE id=?', [$title, unique_slug('news', $title, $id), $sum ?: null, $body, $img, $stt, $pubAt, $id]); audit('news.updated', 'news', $id); }
        else { q('INSERT INTO news (title, slug, summary, body, image, status, published_at, author_id) VALUES (?,?,?,?,?,?,?,?)', [$title, unique_slug('news', $title), $sum ?: null, $body, $img, $stt, $pubAt, $u['id']]); $id = insert_id(); audit('news.created', 'news', $id); }
        flash('success', 'Article saved.'); redirect('admin/news.php?id=' . $id);
    }
}
$pg = paginate((int)val('SELECT COUNT(*) FROM news'), 20);
$list = rows('SELECT n.*, su.full_name FROM news n LEFT JOIN staff_users su ON su.id = n.author_id ORDER BY n.created_at DESC LIMIT ? OFFSET ?', [$pg['per'], $pg['offset']]);
panel_open('staff', 'News', 'news');
if ($mode): $v = function ($k, $d = '') use ($n) { return $n[$k] ?? $d; }; ?>
<div class="page-head"><div><h1><?= $id ? 'Edit article' : 'New article' ?></h1></div><div class="actions"><?php if ($id && $n): ?><a class="btn btn-line" target="_blank" href="<?= e(base_url('news-view.php?slug=' . urlencode($n['slug']))) ?>">Preview</a><?php endif; ?><a class="btn btn-line" href="news.php">Back</a></div></div>
<form method="post" enctype="multipart/form-data" class="card"><?= csrf_field() ?>
<?php f_input('Title', 'title', $v('title'), 'text', 'required maxlength="200"'); f_textarea('Summary', 'summary', $v('summary'), 2, 'maxlength="500"'); f_textarea('Full article', 'body', $v('body'), 12, 'required'); ?>
<div class="form-grid"><?php f_select('Status', 'status', ['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'], $v('status', 'draft')); f_input('Publish date/time', 'published_at', $v('published_at') ? date('Y-m-d\TH:i', strtotime($v('published_at'))) : '', 'datetime-local', '', 'Future date = scheduled; leave blank to publish immediately.'); ?>
<div class="field"><label>Featured image (upload)</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp"><small>JPG/PNG/WEBP up to 2 MB.</small></div><?php f_input('…or approved HTTPS image URL', 'image_url', ''); ?></div>
<?php if ($v('image')): ?><p class="locked">Current image: <img src="<?= e(img_src($v('image'))) ?>" alt="" style="height:60px;vertical-align:middle"></p><?php endif; ?>
<div class="actions" style="margin-top:12px"><button class="btn btn-gold">Save article</button></div></form>
<?php else: ?>
<div class="page-head"><div><h1>News</h1></div><a class="btn btn-gold" href="?new=1"><i class="fas fa-plus"></i> New article</a></div>
<div class="card"><?php if (!$list): ?><div class="empty"><i class="fas fa-newspaper"></i><h3>No articles yet</h3></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Title</th><th>Status</th><th>Published</th><th>Author</th><th></th></tr></thead><tbody><?php foreach ($list as $x): ?><tr><td><b><?= e($x['title']) ?></b></td><td><?= status_badge($x['status']) ?></td><td><?= e(fdatetime($x['published_at'])) ?></td><td><?= e($x['full_name'] ?: '—') ?></td>
<td class="actions"><a class="btn btn-sm btn-line" href="?id=<?= (int)$x['id'] ?>">Edit</a><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><input type="hidden" name="status" value="<?= $x['status'] === 'archived' ? 'draft' : 'archived' ?>"><button class="btn btn-sm btn-line"><?= $x['status'] === 'archived' ? 'Restore' : 'Archive' ?></button></form></td></tr><?php endforeach; ?></tbody></table></div><?= pager($pg) ?><?php endif; ?></div>
<?php endif; panel_close();
