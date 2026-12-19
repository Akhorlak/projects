<?php
require __DIR__ . '/../app/bootstrap.php';
require_staff('fees.manage');
if (post_ok()) {
    $id = inp_int('id'); $name = inp('name'); $ses = inp_int('session_id'); $term = inp('term') === '' ? null : inp_int('term'); $cls = inp_int('class_id') ?: null; $amt = (float)inp('amount');
    if ($name === '' || !val('SELECT COUNT(*) FROM academic_sessions WHERE id = ?', [$ses]) || ($term !== null && !in_array($term, [1, 2, 3], true)) || $amt <= 0 || $amt > 100000000) { flash('error', 'Enter a name, session and a positive amount.'); }
    elseif ($id) { q('UPDATE fee_schedules SET name=?, session_id=?, term=?, class_id=?, amount=?, is_active=? WHERE id=?', [$name, $ses, $term, $cls, number_format($amt, 2, '.', ''), isset($_POST['is_active']) ? 1 : 0, $id]); audit('fee_schedule.updated', 'fee_schedule', $id, "amount=$amt"); flash('success', 'Fee updated. Outstanding balances recalculate automatically.'); }
    else { q('INSERT INTO fee_schedules (name, session_id, term, class_id, amount) VALUES (?,?,?,?,?)', [$name, $ses, $term, $cls, number_format($amt, 2, '.', '')]); audit('fee_schedule.created', 'fee_schedule', insert_id(), "amount=$amt"); flash('success', 'Fee added.'); }
    redirect('admin/fees.php');
}
$edit = qs('edit') ? row('SELECT * FROM fee_schedules WHERE id = ?', [(int)qs('edit')]) : null;
$sched = rows('SELECT fs.*, ses.year, c.name cn FROM fee_schedules fs JOIN academic_sessions ses ON ses.id = fs.session_id LEFT JOIN classes c ON c.id = fs.class_id ORDER BY ses.year DESC, fs.term, c.name');
$pid = (int)qs('period') ?: (int)(current_period()['id'] ?? 0); $period = $pid ? period_by_id($pid) : null;
$owing = []; $pg = null;
if ($period) {
    $pg = paginate((int)val("SELECT COUNT(*) FROM student_enrollments e JOIN students s ON s.id = e.student_id WHERE e.session_id = ? AND s.status = 'active'", [$period['session_id']]), 50);
    $list = rows("SELECT s.id, s.admission_no, s.first_name, s.last_name, c.name cn FROM student_enrollments e JOIN students s ON s.id = e.student_id JOIN classes c ON c.id = e.class_id WHERE e.session_id = ? AND s.status = 'active' ORDER BY c.name, s.last_name LIMIT ? OFFSET ?", [$period['session_id'], $pg['per'], $pg['offset']]);
    foreach ($list as $s) { $f = fee_status($s['id'], $period); if ($f['outstanding'] > 0.004) { $owing[] = $s + ['out' => $f['outstanding'], 'total' => $f['total']]; } }
}
panel_open('staff', 'Fees', 'fees');
?>
<div class="page-head"><div><h1>Fee schedules</h1><p>Balance = fees billed to the student's class/session/term minus <b>verified</b> payments. Result-blocking rule: <b><?= e(['selected_period' => 'fees for the selected term/session', 'cumulative' => 'all fees up to the selected term', 'none' => 'no blocking'][setting('fee_policy', 'selected_period')]) ?></b> (change in Settings).</p></div></div>
<div class="card" style="max-width:760px"><h3><?= $edit ? 'Edit fee' : 'Add fee' ?></h3><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>"><div class="form-grid">
<?php f_input('Fee name', 'name', $edit['name'] ?? '', 'text', 'required placeholder="e.g. Tuition"'); f_input('Amount (' . setting('currency', 'NGN') . ')', 'amount', $edit['amount'] ?? '', 'number', 'required min="1" step="0.01"');
f_select('Session', 'session_id', opt_sessions(), $edit['session_id'] ?? '', 'required', '—'); f_select('Term', 'term', [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'], $edit['term'] ?? '', '', 'Whole session');
f_select('Applies to class', 'class_id', opt_classes(false), $edit['class_id'] ?? '', '', 'All classes'); ?></div>
<?php if ($edit): ?><label><input type="checkbox" name="is_active" <?= $edit['is_active'] ? 'checked' : '' ?>> Active</label><?php endif; ?>
<div class="actions" style="margin-top:12px"><button class="btn btn-gold">Save</button><?php if ($edit): ?><a class="btn btn-line" href="fees.php">Cancel</a><?php endif; ?></div></form></div>
<div class="card"><h3>Configured fees</h3><?php if (!$sched): ?><div class="empty"><p>No fees configured. Without fees, no student is ever blocked.</p></div><?php else: ?><table><thead><tr><th>Fee</th><th>Session</th><th>Term</th><th>Class</th><th class="num">Amount</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($sched as $f): ?><tr><td><?= e($f['name']) ?></td><td><?= e($f['year']) ?></td><td><?= $f['term'] ? e(term_name($f['term'])) : 'Whole session' ?></td><td><?= e($f['cn'] ?: 'All') ?></td><td class="num"><?= e(naira($f['amount'])) ?></td><td><?= status_badge($f['is_active'] ? 'active' : 'inactive') ?></td><td><a class="btn btn-sm btn-line" href="?edit=<?= (int)$f['id'] ?>">Edit</a></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></div>
<div class="card"><h3>Outstanding balances</h3><form class="filters" method="get"><?php f_select('Term', 'period', opt_periods(), $pid, '', '—'); ?><button class="btn">Show</button></form>
<?php if (!$period): ?><p class="locked">Choose a term.</p><?php elseif (!$owing): ?><p class="locked">No outstanding balances on this page of students (<?= e(period_label($period)) ?>).</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>Student</th><th>Class</th><th class="num">Billed</th><th class="num">Outstanding</th><th></th></tr></thead><tbody><?php foreach ($owing as $o): ?><tr><td><?= e($o['last_name'] . ' ' . $o['first_name']) ?><br><small class="locked"><?= e($o['admission_no']) ?></small></td><td><?= e($o['cn']) ?></td><td class="num"><?= e(naira($o['total'])) ?></td><td class="num"><b><?= e(naira($o['out'])) ?></b></td><td><a class="btn btn-sm btn-line" href="student-view.php?id=<?= (int)$o['id'] ?>">View</a></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?><?= $pg ? pager($pg) : '' ?></div>
<?php panel_close();
