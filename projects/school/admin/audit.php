<?php
require __DIR__ . '/../app/bootstrap.php';
require_staff('audit.view');
$act = qs('action'); $ent = qs('entity'); $w = ['1=1']; $p = [];
if ($act !== '') { $w[] = 'a.action LIKE ?'; $p[] = '%' . $act . '%'; } if ($ent !== '') { $w[] = 'a.entity = ?'; $p[] = $ent; }
$wh = implode(' AND ', $w); $pg = paginate((int)val("SELECT COUNT(*) FROM audit_logs a WHERE $wh", $p), 50);
$list = rows("SELECT a.*, su.username FROM audit_logs a LEFT JOIN staff_users su ON a.actor_type = 'staff' AND su.id = a.actor_id WHERE $wh ORDER BY a.id DESC LIMIT ? OFFSET ?", array_merge($p, [$pg['per'], $pg['offset']]));
panel_open('staff', 'Audit Log', 'audit');
?>
<div class="page-head"><div><h1>Audit log</h1><p>Append-only record of sensitive actions.</p></div></div>
<form class="filters" method="get"><?php f_input('Action contains', 'action', $act); f_input('Entity', 'entity', $ent); ?><button class="btn">Filter</button></form>
<div class="card"><div class="table-wrap"><table><thead><tr><th>When</th><th>Who</th><th>Action</th><th>Entity</th><th>Detail</th><th>IP</th></tr></thead><tbody><?php foreach ($list as $a): ?><tr><td><?= e(fdatetime($a['created_at'])) ?></td><td><?= e($a['actor_type'] . ($a['username'] ? ': ' . $a['username'] : ($a['actor_id'] ? ' #' . $a['actor_id'] : ''))) ?></td><td><code class="inline"><?= e($a['action']) ?></code></td><td><?= e($a['entity'] . ' ' . $a['entity_id']) ?></td><td style="max-width:280px;word-break:break-word"><?= e($a['detail']) ?></td><td><?= e($a['ip']) ?></td></tr><?php endforeach; ?></tbody></table></div><?= pager($pg) ?></div>
<?php panel_close();
