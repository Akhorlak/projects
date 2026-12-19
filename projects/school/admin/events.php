<?php
require __DIR__ . '/../app/bootstrap.php';
$u = require_staff('content.manage');
$id = (int)qs('id'); $ev = $id ? row('SELECT * FROM events WHERE id = ?', [$id]) : null; $mode = qs('new') || $id;
if (post_ok()) {
    if (inp('action') === 'status') { $nid = inp_int('id'); $ns = inp('status'); if (in_array($ns, ['draft', 'published', 'archived'], true)) { q('UPDATE events SET status = ? WHERE id = ?', [$ns, $nid]); audit('event.' . $ns, 'event', $nid); flash('success', 'Updated.'); } redirect('admin/events.php'); }
    $title = inp('title'); $desc = inp('description'); $venue = inp('venue'); $stt = in_array(inp('status'), ['draft', 'published', 'archived'], true) ? inp('status') : 'draft'; $err = [];
    $s = strtotime(inp('starts_at')); $e2 = inp('ends_at') !== '' ? strtotime(inp('ends_at')) : null;
    if ($title === '') { $err[] = 'Title is required.'; } if (!$s) { $err[] = 'A valid start date/time is required.'; } if ($e2 !== null && (!$e2 || $e2 < $s)) { $err[] = 'End must be after start.'; }
    [$ok, $img] = handle_image_field('image', 'image_url', 'events', $ev['image'] ?? null); if (!$ok) { $err[] = $img; }
    if ($err) { foreach ($err as $x) { flash('error', $x); } $ev = array_merge($ev ?: [], $_POST); $mode = true; }
    else {
        $sa = date('Y-m-d H:i:s', $s); $ea = $e2 ? date('Y-m-d H:i:s', $e2) : null;
        if ($id && $ev) { q('UPDATE events SET title=?, description=?, venue=?, image=?, starts_at=?, ends_at=?, status=? WHERE id=?', [$title, $desc ?: null, $venue ?: null, $img, $sa, $ea, $stt, $id]); audit('event.updated', 'event', $id); }
        else { q('INSERT INTO events (title, description, venue, image, starts_at, ends_at, status, author_id) VALUES (?,?,?,?,?,?,?,?)', [$title, $desc ?: null, $venue ?: null, $img, $sa, $ea, $stt, $u['id']]); $id = insert_id(); audit('event.created', 'event', $id); }
        flash('success', 'Event saved.'); redirect('admin/events.php');
    }
}
$pg = paginate((int)val('SELECT COUNT(*) FROM events'), 20);
$list = rows('SELECT * FROM events ORDER BY starts_at DESC LIMIT ? OFFSET ?', [$pg['per'], $pg['offset']]);
panel_open('staff', 'Events', 'events');
if ($mode): $v = function ($k, $d = '') use ($ev) { return $ev[$k] ?? $d; }; $dt = function ($k) use ($v) { return $v($k) ? date('Y-m-d\TH:i', strtotime($v($k))) : ''; }; ?>
<div class="page-head"><div><h1><?= $id ? 'Edit event' : 'New event' ?></h1></div><div class="actions"><?php if ($id): ?><a class="btn btn-line" target="_blank" href="<?= e(base_url('event-view.php?id=' . $id)) ?>">Preview</a><?php endif; ?><a class="btn btn-line" href="events.php">Back</a></div></div>
<form method="post" enctype="multipart/form-data" class="card"><?= csrf_field() ?><?php f_input('Title', 'title', $v('title'), 'text', 'required maxlength="200"'); f_textarea('Description', 'description', $v('description'), 6); ?>
<div class="form-grid"><?php f_input('Venue', 'venue', $v('venue')); f_select('Status', 'status', ['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'], $v('status', 'draft')); f_input('Starts', 'starts_at', $dt('starts_at'), 'datetime-local', 'required'); f_input('Ends (optional)', 'ends_at', $dt('ends_at'), 'datetime-local'); ?>
<div class="field"><label>Featured image</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></div><?php f_input('…or approved HTTPS image URL', 'image_url', ''); ?></div><button class="btn btn-gold">Save event</button></form>
<?php else: ?>
<div class="page-head"><div><h1>Events</h1></div><a class="btn btn-gold" href="?new=1"><i class="fas fa-plus"></i> New event</a></div>
<div class="card"><?php if (!$list): ?><div class="empty"><i class="fas fa-calendar"></i><h3>No events yet</h3></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Event</th><th>When</th><th>Venue</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($list as $x): ?><tr><td><b><?= e($x['title']) ?></b></td><td><?= e(fdatetime($x['starts_at'])) ?></td><td><?= e($x['venue']) ?></td><td><?= status_badge($x['status']) ?></td>
<td class="actions"><a class="btn btn-sm btn-line" href="?id=<?= (int)$x['id'] ?>">Edit</a><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><input type="hidden" name="status" value="<?= $x['status'] === 'archived' ? 'draft' : 'archived' ?>"><button class="btn btn-sm btn-line"><?= $x['status'] === 'archived' ? 'Restore' : 'Archive' ?></button></form></td></tr><?php endforeach; ?></tbody></table></div><?= pager($pg) ?><?php endif; ?></div>
<?php endif; panel_close();
