<?php
require __DIR__ . '/../app/bootstrap.php';
$u = require_staff('scratch.manage');
$generated = null;
if (post_ok()) {
    $a = inp('action');
    if ($a === 'price') { $pr = (float)inp('price'); if ($pr < 0 || $pr > 1000000) { flash('error', 'Invalid price.'); } else { set_setting('scratch_price', number_format($pr, 2, '.', '')); audit('scratch.price_changed', 'settings', 'scratch_price', (string)$pr); flash('success', 'Scratch-code price updated.'); } }
    elseif ($a === 'generate') {
        $n = max(1, min(200, inp_int('count'))); $days = inp_int('days'); $label = inp('label') ?: 'Batch ' . date('Y-m-d H:i');
        $exp = $days > 0 ? date('Y-m-d H:i:s', time() + $days * 86400) : null; $out = [];
        $pdo = db(); $pdo->beginTransaction();
        for ($i = 0; $i < $n; $i++) {
            do { $raw = random_code(12, 4); $h = code_hash($raw); } while (val('SELECT COUNT(*) FROM scratch_codes WHERE code_hash = ?', [$h]));
            q("INSERT INTO scratch_codes (code_hash, code_hint, status, source, expires_at, batch_label, created_by) VALUES (?,?, 'unused', 'admin', ?, ?, ?)", [$h, substr(normalize_code($raw), -4), $exp, $label, $u['id']]); $out[] = $raw;
        }
        $pdo->commit(); audit('scratch.generated', 'scratch_code', null, "count=$n label=$label"); $generated = ['codes' => $out, 'label' => $label, 'exp' => $exp];
    } elseif ($a === 'revoke') {
        $reason = inp('reason'); $id = inp_int('id');
        if (strlen($reason) < 5) { flash('error', 'Give a reason for revoking.'); }
        else { $n = q("UPDATE scratch_codes SET status = 'revoked', revoked_by = ?, revoked_reason = ? WHERE id = ? AND status = 'unused'", [$u['id'], substr($reason, 0, 200), $id])->rowCount(); audit('scratch.revoked', 'scratch_code', $id, $reason); flash($n ? 'success' : 'error', $n ? 'Code revoked.' : 'Only unused codes can be revoked (redeemed codes are permanent history).'); }
    }
    if (!$generated) { redirect('admin/scratch.php'); }
}
$st = qs('status'); $w = ['1=1']; $p = [];
if ($st === 'expired') { $w[] = "sc.status = 'unused' AND sc.expires_at IS NOT NULL AND sc.expires_at < NOW()"; }
elseif (in_array($st, ['unused', 'redeemed', 'revoked'], true)) { $w[] = 'sc.status = ?'; $p[] = $st; }
if (qs('source') === 'purchase' || qs('source') === 'admin') { $w[] = 'sc.source = ?'; $p[] = qs('source'); }
$wh = implode(' AND ', $w);
$pg = paginate((int)val("SELECT COUNT(*) FROM scratch_codes sc WHERE $wh", $p), 30);
$codes = rows("SELECT sc.*, s.admission_no, s.last_name, ra.created_at used_at, ses.year, pp.term FROM scratch_codes sc LEFT JOIN students s ON s.id = sc.redeemed_by LEFT JOIN result_access ra ON ra.scratch_code_id = sc.id LEFT JOIN academic_periods pp ON pp.id = sc.redeemed_period_id LEFT JOIN academic_sessions ses ON ses.id = pp.session_id WHERE $wh ORDER BY sc.id DESC LIMIT ? OFFSET ?", array_merge($p, [$pg['per'], $pg['offset']]));
$susp = rows("SELECT rl.ident, COUNT(*) n, MAX(rl.created_at) last_at, s.admission_no, s.last_name FROM rate_limits rl LEFT JOIN students s ON s.id = CAST(rl.ident AS UNSIGNED) WHERE rl.bucket = 'code' AND rl.created_at > (NOW() - INTERVAL 24 HOUR) GROUP BY rl.ident, s.admission_no, s.last_name HAVING n >= 3 ORDER BY n DESC LIMIT 20");
$counts = []; foreach (rows('SELECT status, COUNT(*) n FROM scratch_codes GROUP BY status') as $c) { $counts[$c['status']] = $c['n']; }
panel_open('staff', 'Scratch Codes', 'scratch');
if ($generated): ?><div class="card"><h3>Generated <?= count($generated['codes']) ?> code(s): <?= e($generated['label']) ?></h3><div class="alert alert-warning"><span><b>Save these now.</b> Codes are stored only as one-way hashes; they cannot be shown again. <?= $generated['exp'] ? 'Expire ' . e(fdatetime($generated['exp'])) . '.' : 'No expiry.' ?></span></div>
<div class="codebox" style="font-size:15px;line-height:2;text-align:left;letter-spacing:1px"><?php foreach ($generated['codes'] as $c) { echo e($c) . '<br>'; } ?></div><p style="margin-top:12px" class="actions"><button class="btn btn-line" onclick="window.print()">Print</button><a class="btn" href="scratch.php">Done</a></p></div>
<?php else: ?>
<div class="page-head"><div><h1>Scratch codes</h1><p>Unused: <?= (int)($counts['unused'] ?? 0) ?> · Redeemed: <?= (int)($counts['redeemed'] ?? 0) ?> · Revoked: <?= (int)($counts['revoked'] ?? 0) ?></p></div></div>
<div class="grid g2"><div class="card"><h3>Price</h3><form method="post" class="filters"><?= csrf_field() ?><input type="hidden" name="action" value="price"><?php f_input('Price per code (' . setting('currency', 'NGN') . ')', 'price', setting('scratch_price', '0'), 'number', 'min="0" step="0.01" required'); ?><button class="btn">Save</button></form><p class="locked">This is the amount charged on Paystack; students cannot alter it.</p></div>
<div class="card"><h3>Generate codes</h3><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="generate"><div class="form-grid"><?php f_input('How many (1-200)', 'count', '10', 'number', 'required min="1" max="200"'); f_input('Expires after (days, 0 = never)', 'days', setting('code_expiry_days', '365'), 'number', 'min="0"'); ?><div class="full"><?php f_input('Batch label', 'label', '', 'text', 'maxlength="80"'); ?></div></div><button class="btn btn-gold">Generate</button></form></div></div>
<?php if ($susp): ?><div class="card"><h3>Suspicious: repeated wrong-code attempts (24h)</h3><table><thead><tr><th>Student</th><th>Failed attempts</th><th>Last</th></tr></thead><tbody><?php foreach ($susp as $x): ?><tr><td><?= e(($x['last_name'] ?? '?') . ' ' . ($x['admission_no'] ?? $x['ident'])) ?></td><td><?= (int)$x['n'] ?></td><td><?= e(fdatetime($x['last_at'])) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<form class="filters" method="get"><?php f_select('Status', 'status', ['unused' => 'Unused', 'redeemed' => 'Redeemed', 'revoked' => 'Revoked', 'expired' => 'Expired (unused)'], $st, '', 'All'); f_select('Source', 'source', ['admin' => 'Admin-generated', 'purchase' => 'Purchased'], qs('source'), '', 'All'); ?><button class="btn">Filter</button></form>
<div class="card"><h3>Codes</h3><?php if (!$codes): ?><div class="empty"><p>No codes.</p></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Code</th><th>Source</th><th>Status</th><th>Expires</th><th>Redeemed by</th><th>For</th><th></th></tr></thead><tbody>
<?php foreach ($codes as $c): $exp = $c['status'] === 'unused' && $c['expires_at'] && strtotime($c['expires_at']) < time(); ?><tr><td><code class="inline">••••-••••-<?= e($c['code_hint']) ?></code></td><td><?= e($c['source']) ?><?= $c['batch_label'] ? '<br><small class="locked">' . e($c['batch_label']) . '</small>' : '' ?></td><td><?= status_badge($exp ? 'expired' : $c['status']) ?><?= $c['revoked_reason'] ? '<br><small class="locked">' . e($c['revoked_reason']) . '</small>' : '' ?></td><td><?= e($c['expires_at'] ? fdate($c['expires_at']) : 'Never') ?></td>
<td><?= $c['admission_no'] ? e($c['last_name'] . ' ' . $c['admission_no']) . '<br><small class="locked">' . e(fdatetime($c['redeemed_at'])) . '</small>' : '—' ?></td><td><?= $c['year'] ? e(term_name($c['term']) . ' ' . $c['year']) : '—' ?></td>
<td><?php if ($c['status'] === 'unused'): ?><form method="post" class="actions"><?= csrf_field() ?><input type="hidden" name="action" value="revoke"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input name="reason" placeholder="Reason" required minlength="5" style="width:100px;padding:5px"><button class="btn btn-sm btn-line">Revoke</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?= pager($pg) ?><?php endif; ?></div>
<?php endif; panel_close();
