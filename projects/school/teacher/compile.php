<?php
require __DIR__ . '/../app/bootstrap.php';
$u = require_staff('teacher.entry'); $t = current_teacher();
if (!$t) { http_response_code(403); exit('No teacher profile.'); }
$ctId = (int)qs('ct');
$ct = row('SELECT ct.*, c.name cn, a.name an, ses.year FROM class_teachers ct JOIN classes c ON c.id = ct.class_id LEFT JOIN class_arms a ON a.id = ct.arm_id JOIN academic_sessions ses ON ses.id = ct.session_id WHERE ct.id = ? AND ct.teacher_id = ?', [$ctId, $t['id']]);
if (!$ct) { http_response_code(403); flash('error', 'You are not the class teacher for that class.'); redirect('teacher/index.php'); }
$periods = rows('SELECT p.* FROM academic_periods p WHERE p.session_id = ? AND p.is_active = 1 ORDER BY p.term', [$ct['session_id']]);
if (!$periods) { flash('error', 'No active terms are configured for that session.'); redirect('teacher/index.php'); }
$pid = (int)qs('period'); $period = null;
foreach ($periods as $pp) { if ((int)$pp['id'] === $pid) { $period = $pp; } }
if (!$period) { foreach ($periods as $pp) { if ($pp['is_current']) { $period = $pp; } } $period = $period ?: $periods[0]; }
$period = period_by_id($period['id']); $pid = (int)$period['id'];
$self = 'compile.php?ct=' . $ctId . '&period=' . $pid;
$label = $ct['cn'] . ($ct['an'] ? ' ' . $ct['an'] : '');

/** Validate posted attendance/remarks for the group; returns [errors, rows]. */
function read_compile_post(array $students)
{
    $err = []; $rows = []; $open = trim($_POST['days_open'] ?? '');
    if ($open !== '' && (!ctype_digit($open) || (int)$open > 366)) { $err[] = 'Days school opened must be a whole number (0-366).'; }
    foreach ($students as $s) {
        $dp = trim($_POST['dp'][$s['id']] ?? ''); $rm = trim($_POST['rm'][$s['id']] ?? '');
        if ($dp !== '' && !ctype_digit($dp)) { $err[] = $s['admission_no'] . ': days present must be a whole number.'; continue; }
        if ($dp !== '' && $open !== '' && ctype_digit($open) && (int)$dp > (int)$open) { $err[] = $s['admission_no'] . ': days present cannot exceed days opened.'; continue; }
        if (mb_strlen($rm) > 500) { $err[] = $s['admission_no'] . ': remark is too long (max 500).'; continue; }
        $rows[$s['id']] = ['dp' => $dp === '' ? null : (int)$dp, 'open' => $open === '' ? null : (int)$open, 'rm' => $rm === '' ? null : $rm];
    }
    return [$err, $rows];
}
$st = compile_status($ct, $period); $locked = (bool)$st['approved'];

if (post_ok()) {
    $a = inp('action');
    if ($locked && $a !== 'noop') { flash('error', 'This class result is already approved and locked. Ask the administrator to reopen it if a change is needed.'); redirect('teacher/' . $self); }
    if ($a === 'return') {
        $sj = inp_int('subject_id'); $note = inp('note');
        $anyApproval = val('SELECT COUNT(*) FROM class_result_approvals WHERE period_id = ? AND class_id = ?', [$pid, $ct['class_id']]);
        $sub = row("SELECT * FROM result_submissions WHERE period_id = ? AND class_id = ? AND subject_id = ? AND status = 'submitted'", [$pid, $ct['class_id'], $sj]);
        if ($anyApproval) { flash('error', 'Another arm of this class is already approved, so a subject cannot be returned here. Ask the administrator.'); }
        elseif (!$sub) { flash('error', 'That subject is not in a returnable state.'); }
        elseif (strlen($note) < 5) { flash('error', 'Tell the subject teacher what to correct (at least 5 characters).'); }
        else { q("UPDATE result_submissions SET status = 'returned', reviewed_by = ?, reviewed_at = NOW(), review_note = ? WHERE id = ?", [$u['id'], substr($note, 0, 250), $sub['id']]); audit('submission.returned_by_class_teacher', 'submission', $sub['id'], $note); flash('success', 'Returned to the subject teacher for correction.'); }
        redirect('teacher/' . $self);
    }
    if ($a === 'save' || $a === 'approve') {
        [$err, $rows] = read_compile_post($st['students']);
        if ($err) { foreach (array_slice($err, 0, 8) as $x) { flash('error', $x); } redirect('teacher/' . $self); }
        foreach ($rows as $sid => $r) {
            q('INSERT INTO report_cards (student_id, period_id, teacher_remark, days_present, days_open) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE teacher_remark = VALUES(teacher_remark), days_present = VALUES(days_present), days_open = VALUES(days_open)', [$sid, $pid, $r['rm'], $r['dp'], $r['open']]);
        }
        audit('compile.saved', 'period', $pid, "class={$ct['class_id']} arm={$ct['arm_id']}");
        if ($a === 'save') { flash('success', 'Attendance and remarks saved.'); redirect('teacher/' . $self); }
        // ----- approve: re-check everything on the server
        $st = compile_status($ct, $period); $problems = $st['problems'];
        $cards = []; foreach (rows('SELECT student_id, teacher_remark, days_present, days_open FROM report_cards WHERE period_id = ?', [$pid]) as $r) { $cards[$r['student_id']] = $r; }
        foreach ($st['students'] as $s) {
            $c = $cards[$s['id']] ?? null;
            if (!$c || $c['days_open'] === null || $c['days_present'] === null) { $problems[] = $s['admission_no'] . ' ' . $s['last_name'] . ': attendance is missing.'; }
            if (!$c || trim((string)$c['teacher_remark']) === '') { $problems[] = $s['admission_no'] . ' ' . $s['last_name'] . ': remark is missing.'; }
        }
        if ($problems) { flash('error', 'Cannot approve yet. ' . count($problems) . ' issue(s): ' . implode(' | ', array_slice($problems, 0, 6)) . (count($problems) > 6 ? ' …' : '')); redirect('teacher/' . $self); }
        try { q('INSERT INTO class_result_approvals (period_id, class_id, arm_id, approved_by) VALUES (?,?,?,?)', [$pid, $ct['class_id'], (int)$ct['arm_id'], $t['id']]); }
        catch (Throwable $e) { flash('error', 'This class result was already approved.'); redirect('teacher/' . $self); }
        audit('class_result.approved', 'period', $pid, "class={$ct['class_id']} arm={$ct['arm_id']} students=" . count($st['students']));
        flash('success', 'Final result approved. Students can now view their results (subject to fees and scratch code).'); redirect('teacher/' . $self);
    }
}
$cards = []; foreach (rows('SELECT * FROM report_cards WHERE period_id = ?', [$pid]) as $r) { $cards[$r['student_id']] = $r; }
$daysOpen = ''; foreach ($cards as $c) { if ($c['days_open'] !== null) { $daysOpen = $c['days_open']; break; } }
panel_open('staff', 'Compile results', 'dashboard');
?>
<div class="page-head"><div><h1>Compile &amp; approve · <?= e($label) ?></h1><p><?= e(period_label($period)) ?> · You are the class teacher. <?= $locked ? '<span class="badge badge-ok">Approved ' . e(fdatetime($st['approved']['approved_at'])) . '</span>' : '<span class="badge badge-warn">Not yet approved</span>' ?></p></div><a class="btn btn-line" href="index.php"><i class="fas fa-arrow-left"></i> Back</a></div>
<form class="filters" method="get"><input type="hidden" name="ct" value="<?= $ctId ?>"><div class="field"><label>Term</label><select name="period" onchange="this.form.submit()"><?php foreach ($periods as $pp): ?><option value="<?= (int)$pp['id'] ?>" <?= (int)$pp['id'] === $pid ? 'selected' : '' ?>><?= e(term_name($pp['term'])) ?></option><?php endforeach; ?></select></div><noscript><button class="btn">Go</button></noscript></form>

<div class="card"><h3>1. Subject teachers' submissions</h3>
<?php if (!$st['subjects']): ?><p class="locked">No subjects are configured for this class yet.</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>Subject</th><th>Subject teacher</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($st['subjects'] as $r): ?><tr><td><?= e($r['subject']['name']) ?></td><td><?= e($r['teacher'] ?: 'No teacher assigned') ?></td><td><?= status_badge($r['ok'] ? 'submitted' : ($r['status'] === 'not started' ? 'draft' : $r['status'])) ?><?= $r['status'] === 'not started' ? ' <small class="locked">not started</small>' : '' ?></td>
<td><?php if ($r['status'] === 'submitted' && !$locked): ?><form method="post" class="actions"><?= csrf_field() ?><input type="hidden" name="action" value="return"><input type="hidden" name="subject_id" value="<?= (int)$r['subject']['id'] ?>"><input name="note" placeholder="What to correct" required minlength="5" style="width:170px;padding:5px"><button class="btn btn-sm btn-line" data-confirm="Return this subject to its teacher?">Return</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>

<?php if (!$st['ready'] && !$locked): ?><div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i><span><b>Not ready to approve.</b> Every subject must be submitted and every student must have a mark:<br><?= implode('<br>', array_map('e', array_slice($st['problems'], 0, 20))) ?></span></div><?php endif; ?>
<?php if ($st['ready'] && !$locked): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i><span>All subject teachers have submitted. Enter attendance and remarks below, then approve.</span></div><?php endif; ?>

<form method="post" class="card"><?= csrf_field() ?><h3>2. Attendance &amp; remarks (<?= count($st['students']) ?> students)</h3>
<div class="field" style="max-width:260px"><label>Days school opened this term</label><input type="number" min="0" max="366" name="days_open" value="<?= e($daysOpen) ?>" <?= $locked ? 'readonly' : '' ?>><small>Applied to every student below.</small></div>
<?php if (!$st['students']): ?><div class="empty"><p>No active students in this class.</p></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>#</th><th>Student</th><th class="num">Total</th><th class="num">Avg</th><th class="num">Pos.</th><th>Days present</th><th>Your remark</th></tr></thead><tbody>
<?php foreach ($st['students'] as $i => $s): $tt = $st['totals'][$s['id']] ?? null; $c = $cards[$s['id']] ?? null; ?><tr><td><?= $i + 1 ?></td><td><?= e($s['last_name'] . ' ' . $s['first_name']) ?><br><small class="locked"><?= e($s['admission_no']) ?></small></td>
<td class="num"><?= $tt && $tt['n'] ? e(fnum($tt['sum'])) : '—' ?></td><td class="num"><?= $tt && $tt['avg'] !== null ? e(fnum(round($tt['avg'], 1))) : '—' ?></td><td class="num"><?= $tt && !empty($tt['pos']) ? e(ordinal($tt['pos'])) : '—' ?></td>
<td><input type="number" min="0" max="366" name="dp[<?= (int)$s['id'] ?>]" value="<?= e($c['days_present'] ?? '') ?>" style="width:80px;padding:6px" <?= $locked ? 'readonly' : '' ?>></td>
<td><input name="rm[<?= (int)$s['id'] ?>]" maxlength="500" value="<?= e($c['teacher_remark'] ?? '') ?>" style="width:100%;min-width:220px;padding:6px" <?= $locked ? 'readonly' : '' ?>></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<?php if (!$locked): ?><div class="actions" style="margin-top:16px"><button class="btn btn-line" name="action" value="save">Save attendance &amp; remarks</button>
<button class="btn btn-gold" name="action" value="approve" <?= $st['ready'] ? '' : 'disabled' ?> data-confirm="Approve the final result for <?= e($label) ?>? Students will be able to see it, and it will be locked.">Approve final result</button></div>
<p class="locked" style="margin-top:8px">Approval needs: all subjects submitted, a mark for every student in every subject they offer, and attendance + a remark for each student. After approval the result is locked.</p><?php endif; ?></form>
<?php panel_close();
