<?php
require __DIR__ . '/../app/bootstrap.php';
require_staff('results.review');
if (post_ok() && inp('action') === 'reopen') {
    $ap = row('SELECT * FROM class_result_approvals WHERE id = ?', [inp_int('id')]); $reason = inp('reason');
    if (!can('results.publish')) { flash('error', 'You do not have permission to reopen approved results.'); }
    elseif (!$ap) { flash('error', 'Approval not found.'); }
    elseif (strlen($reason) < 5) { flash('error', 'Give a reason for reopening (at least 5 characters).'); }
    else { q('DELETE FROM class_result_approvals WHERE id = ?', [$ap['id']]); audit('class_result.reopened', 'period', $ap['period_id'], "class={$ap['class_id']} arm={$ap['arm_id']} reason=$reason"); flash('success', 'Class result reopened. Students can no longer see it until the class teacher approves again.'); }
    redirect('admin/results.php?period=' . (int)($ap['period_id'] ?? 0));
}
$pid = (int)qs('period') ?: (int)(current_period()['id'] ?? 0); $status = qs('status'); $classF = (int)qs('class');
$w = ['1=1']; $p = [];
if ($pid) { $w[] = 'rs.period_id = ?'; $p[] = $pid; }
if (in_array($status, ['draft', 'submitted', 'returned', 'approved', 'rejected'], true)) { $w[] = 'rs.status = ?'; $p[] = $status; }
if ($classF) { $w[] = 'rs.class_id = ?'; $p[] = $classF; }
$wh = implode(' AND ', $w);
$pg = paginate((int)val("SELECT COUNT(*) FROM result_submissions rs WHERE $wh", $p), 30);
$subs = rows("SELECT rs.*, c.name cn, sb.name sn, su.full_name tn, pp.term, ses.year,
   (SELECT COUNT(*) FROM results r WHERE r.submission_id = rs.id) n_results,
   (SELECT COUNT(*) FROM results r WHERE r.submission_id = rs.id AND r.total IS NULL) n_missing,
   (SELECT COUNT(*) FROM student_enrollments e JOIN students s ON s.id = e.student_id WHERE e.session_id = pp.session_id AND e.class_id = rs.class_id AND s.status = 'active'" . takes_subject_sql('rs.subject_id', 'rs.class_id') . ") roster
   FROM result_submissions rs JOIN classes c ON c.id = rs.class_id JOIN subjects sb ON sb.id = rs.subject_id JOIN academic_periods pp ON pp.id = rs.period_id JOIN academic_sessions ses ON ses.id = pp.session_id
   LEFT JOIN teachers t ON t.id = rs.teacher_id LEFT JOIN staff_users su ON su.id = t.user_id
   WHERE $wh ORDER BY FIELD(rs.status,'submitted','returned','draft','rejected','approved'), c.name, sb.name LIMIT ? OFFSET ?", array_merge($p, [$pg['per'], $pg['offset']]));
// assignments that have no submission row at all (nothing started)
$notStarted = $pid ? rows("SELECT c.name cn, sb.name sn, su.full_name tn FROM teacher_assignments ta JOIN classes c ON c.id = ta.class_id JOIN subjects sb ON sb.id = ta.subject_id JOIN teachers t ON t.id = ta.teacher_id JOIN staff_users su ON su.id = t.user_id
   LEFT JOIN result_submissions rs ON rs.period_id = ta.period_id AND rs.class_id = ta.class_id AND rs.subject_id = ta.subject_id WHERE ta.period_id = ? AND rs.id IS NULL ORDER BY c.name, sb.name", [$pid]) : [];
$perRow = $pid ? period_by_id($pid) : null; $classRows = [];
if ($perRow) {
    foreach (rows('SELECT ct.*, c.name cn, a.name an, su.full_name tn FROM class_teachers ct JOIN classes c ON c.id = ct.class_id LEFT JOIN class_arms a ON a.id = ct.arm_id JOIN teachers t ON t.id = ct.teacher_id JOIN staff_users su ON su.id = t.user_id WHERE ct.session_id = ? ORDER BY c.sort_order, c.name, a.name', [$perRow['session_id']]) as $ctr) {
        $cs = compile_status($ctr, $perRow); $okN = 0; foreach ($cs['subjects'] as $x) { if ($x['ok']) { $okN++; } }
        $classRows[] = ['ct' => $ctr, 'cs' => $cs, 'ok' => $okN];
    }
}
panel_open('staff', 'Results Review', 'results');
?>
<div class="page-head"><div><h1>Results oversight</h1><p>Subject teachers submit; each <b>class teacher</b> compiles attendance &amp; remarks and gives the final approval. You monitor progress here.</p></div></div>
<form class="filters" method="get"><?php f_select('Term', 'period', opt_periods(), $pid, '', 'All'); f_select('Status', 'status', ['draft' => 'Draft', 'submitted' => 'Awaiting review', 'returned' => 'Returned', 'approved' => 'Approved', 'rejected' => 'Rejected'], $status, '', 'All'); f_select('Class', 'class', opt_classes(false), $classF, '', 'All'); ?><button class="btn">Filter</button></form>
<?php if ($perRow): ?><div class="card"><h3>Class approval status · <?= e(period_label($perRow)) ?></h3>
<?php if (!$classRows): ?><div class="empty"><p>No class teachers are assigned for this session. Assign them under <a href="teachers.php">Teachers &amp; Links</a>. Without a class teacher, a class's results can never be approved.</p></div>
<?php else: ?><div class="table-wrap"><table><thead><tr><th>Class</th><th>Class teacher</th><th>Subjects submitted</th><th>Students</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($classRows as $cr): $ct = $cr['ct']; $ap = $cr['cs']['approved']; ?><tr><td><b><?= e($ct['cn'] . ($ct['an'] ? ' ' . $ct['an'] : '')) ?></b></td><td><?= e($ct['tn']) ?></td><td><?= (int)$cr['ok'] ?> / <?= count($cr['cs']['subjects']) ?></td><td><?= count($cr['cs']['students']) ?></td>
<td><?= $ap ? '<span class="badge badge-ok">Approved ' . e(fdate($ap['approved_at'])) . '</span>' : ($cr['cs']['ready'] ? '<span class="badge badge-warn">Ready: awaiting class teacher</span>' : '<span class="badge badge-muted">In progress</span>') ?></td>
<td><?php if ($ap && can('results.publish')): ?><form method="post" class="actions"><?= csrf_field() ?><input type="hidden" name="action" value="reopen"><input type="hidden" name="id" value="<?= (int)$ap['id'] ?>"><input name="reason" placeholder="Reason to reopen" required minlength="5" style="width:150px;padding:5px"><button class="btn btn-sm btn-line" data-confirm="Reopen? Students lose access until it is approved again.">Reopen</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div><?php endif; ?>
<div class="card"><h3>Subject submissions</h3><?php if (!$subs): ?><div class="empty"><i class="fas fa-clipboard"></i><h3>No submissions</h3></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Term</th><th>Class</th><th>Subject</th><th>Teacher</th><th>Marks</th><th>Missing</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($subs as $s): ?><tr><td><?= e(term_name($s['term']) . ' ' . $s['year']) ?></td><td><?= e($s['cn']) ?></td><td><?= e($s['sn']) ?></td><td><?= e($s['tn'] ?: '—') ?></td><td><?= (int)$s['n_results'] ?>/<?= (int)$s['roster'] ?></td>
<td><?= ($s['n_missing'] + max(0, $s['roster'] - $s['n_results'])) ?></td><td><?= status_badge($s['status']) ?></td><td><a class="btn btn-sm btn-line" href="submission.php?id=<?= (int)$s['id'] ?>">Open</a></td></tr><?php endforeach; ?></tbody></table></div><?= pager($pg) ?><?php endif; ?></div>
<?php if ($notStarted): ?><div class="card"><h3>Assigned but not started (<?= count($notStarted) ?>)</h3><ul class="list-plain"><?php foreach ($notStarted as $n): ?><li><span><?= e($n['cn'] . ' · ' . $n['sn']) ?></span><span class="locked"><?= e($n['tn']) ?></span></li><?php endforeach; ?></ul></div><?php endif; ?>
<?php panel_close();
