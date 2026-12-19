<?php
require __DIR__ . '/../app/bootstrap.php';
require_staff('results.review');
$pid = (int)qs('period'); $cid = (int)qs('class'); $period = $pid ? period_by_id($pid) : null;
$students = [];
if ($period && $cid) {
    $students = rows("SELECT s.id, s.admission_no, s.first_name, s.last_name, rc.teacher_remark, rc.principal_remark FROM student_enrollments e JOIN students s ON s.id = e.student_id
        LEFT JOIN report_cards rc ON rc.student_id = s.id AND rc.period_id = ? WHERE e.session_id = ? AND e.class_id = ? AND s.status = 'active' ORDER BY s.last_name, s.first_name", [$pid, $period['session_id'], $cid]);
}
if (post_ok() && $students) {
    $n = 0;
    foreach ($students as $s) {
        $pr = trim($_POST['r'][$s['id']]['p'] ?? '');
        q('INSERT INTO report_cards (student_id, period_id, principal_remark) VALUES (?,?,?) ON DUPLICATE KEY UPDATE principal_remark = VALUES(principal_remark)', [$s['id'], $pid, mb_substr($pr, 0, 500) ?: null]); $n++;
    }
    audit('principal_remarks.saved', 'period', $pid, "class=$cid students=$n"); flash('success', 'Principal remarks saved.'); redirect('admin/remarks.php?period=' . $pid . '&class=' . $cid);
}
panel_open('staff', 'Principal Remarks', 'remarks');
?>
<div class="page-head"><div><h1>Principal's remarks</h1><p>Optional. Class teachers enter attendance and their own remarks when they compile results; the principal's remark printed on the sheet is entered here.</p></div></div>
<form class="filters" method="get"><?php f_select('Term', 'period', opt_periods(), $pid, 'required', '—'); f_select('Class', 'class', opt_classes(false), $cid, 'required', '—'); ?><button class="btn">Load</button></form>
<?php if ($students): ?><form method="post" class="card"><?= csrf_field() ?><div class="table-wrap"><table><thead><tr><th>Student</th><th>Class teacher's remark (read-only)</th><th>Principal's remark</th></tr></thead><tbody>
<?php foreach ($students as $s): ?><tr><td><?= e($s['last_name'] . ' ' . $s['first_name']) ?><br><small class="locked"><?= e($s['admission_no']) ?></small></td>
<td><small class="locked"><?= e($s['teacher_remark'] ?: '—') ?></small></td><td><input name="r[<?= (int)$s['id'] ?>][p]" maxlength="500" value="<?= e($s['principal_remark']) ?>" style="width:100%;min-width:220px;padding:6px"></td></tr><?php endforeach; ?></tbody></table></div>
<button class="btn btn-gold" style="margin-top:14px">Save all</button></form><?php elseif ($period && $cid): ?><div class="card"><div class="empty"><p>No active students are enrolled in that class for the session.</p></div></div><?php endif; ?>
<?php panel_close();
