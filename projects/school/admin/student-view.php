<?php
require __DIR__ . '/../app/bootstrap.php';
$u = require_staff('students.view');
$id = (int)qs('id'); $s = row('SELECT s.*, c.name AS class_name, a.name AS arm_name FROM students s LEFT JOIN classes c ON c.id = s.class_id LEFT JOIN class_arms a ON a.id = s.arm_id WHERE s.id = ?', [$id]);
if (!$s) { flash('error', 'Student not found.'); redirect('admin/students.php'); }
$newPw = null;
if (post_ok() && can('students.manage')) {
    $a = inp('action');
    if ($a === 'reset_pw') { $newPw = random_password(); q('UPDATE students SET password_hash = ?, must_change_password = 1 WHERE id = ?', [password_hash($newPw, PASSWORD_DEFAULT), $id]); audit('student.password_reset', 'student', $id); }
    elseif ($a === 'status' && in_array(inp('status'), ['active', 'inactive', 'archived'], true)) { q('UPDATE students SET status = ? WHERE id = ?', [inp('status'), $id]); audit('student.status', 'student', $id, inp('status')); flash('success', 'Status updated.'); redirect('admin/student-view.php?id=' . $id); }
    elseif ($a === 'enroll') {
        $sess = inp_int('session_id'); $cl = inp_int('class_id'); $arm = inp_int('arm_id') ?: null; $dep = inp_int('department_id') ?: null;
        if (!val('SELECT COUNT(*) FROM academic_sessions WHERE id = ?', [$sess]) || !val('SELECT COUNT(*) FROM classes WHERE id = ?', [$cl])) { flash('error', 'Choose a valid session and class.'); }
        elseif ($arm && !val('SELECT COUNT(*) FROM class_arms WHERE id = ? AND class_id = ?', [$arm, $cl])) { flash('error', 'That arm does not belong to the class.'); }
        else { set_enrollment($id, $sess, $cl, $arm, $dep); audit('student.enrollment', 'student', $id, json_encode([$sess, $cl, $arm, $dep])); flash('success', 'Enrollment saved.'); }
        redirect('admin/student-view.php?id=' . $id);
    } elseif ($a === 'exclude') {
        $sess = inp_int('session_id'); $sj = inp_int('subject_id'); $reason = inp('reason');
        $enr = student_enrollment($id, $sess);
        if (!$enr) { flash('error', 'Student is not enrolled in that session.'); }
        elseif (strlen($reason) < 3) { flash('error', 'Give a short reason (e.g. "Commercial student").'); }
        elseif (val("SELECT COUNT(*) FROM results r JOIN result_submissions rs ON rs.id = r.submission_id JOIN academic_periods p ON p.id = rs.period_id WHERE r.student_id = ? AND rs.subject_id = ? AND p.session_id = ?", [$id, $sj, $sess])) { flash('error', 'This student already has marks recorded for that subject this session, so it cannot be removed.'); }
        else { q('INSERT IGNORE INTO student_subject_exclusions (student_id, session_id, subject_id, reason, created_by) VALUES (?,?,?,?,?)', [$id, $sess, $sj, substr($reason, 0, 200), $u['id']]); audit('subject.excluded', 'student', $id, "subject=$sj session=$sess reason=$reason"); flash('success', 'Subject removed for this student. It no longer appears in their portal or on the teacher\'s roster.'); }
        redirect('admin/student-view.php?id=' . $id);
    } elseif ($a === 'restore') {
        q('DELETE FROM student_subject_exclusions WHERE id = ? AND student_id = ?', [inp_int('ex_id'), $id]); audit('subject.restored', 'student', $id, 'ex=' . inp_int('ex_id')); flash('success', 'Subject restored for this student.');
        redirect('admin/student-view.php?id=' . $id);
    }
}
$enrs = rows('SELECT e.*, ses.year, c.name cn, a.name an, dp.name dn FROM student_enrollments e LEFT JOIN departments dp ON dp.id = e.department_id JOIN academic_sessions ses ON ses.id = e.session_id JOIN classes c ON c.id = e.class_id LEFT JOIN class_arms a ON a.id = e.arm_id WHERE e.student_id = ? ORDER BY ses.year DESC', [$id]);
$access = rows("SELECT ra.*, p.term, ses.year, sc.code_hint FROM result_access ra JOIN academic_periods p ON p.id = ra.period_id JOIN academic_sessions ses ON ses.id = p.session_id LEFT JOIN scratch_codes sc ON sc.id = ra.scratch_code_id WHERE ra.student_id = ? ORDER BY ra.created_at DESC", [$id]);
$pays = can('fees.manage') ? rows('SELECT * FROM payments WHERE student_id = ? ORDER BY created_at DESC LIMIT 25', [$id]) : [];
$cur = current_period(); $fees = $cur ? fee_status($id, $cur) : null;
panel_open('staff', 'Student record', 'students');
if ($newPw): ?><div class="card"><h3>Password reset</h3><p>Shown once. The student must set a new password at next sign-in.</p><div class="codebox"><?= e($s['admission_no']) ?> / <?= e($newPw) ?></div></div><?php endif; ?>
<div class="page-head"><div><h1><?= e($s['first_name'] . ' ' . $s['last_name']) ?></h1><p><?= e($s['admission_no']) ?> · <?= status_badge($s['status']) ?></p></div>
<?php if (can('students.manage')): ?><div class="actions"><a class="btn btn-line" href="student-edit.php?id=<?= $id ?>">Edit</a>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="reset_pw"><button class="btn btn-line" data-confirm="Reset this student's password?">Reset password</button></form>
<form method="post" class="actions"><?= csrf_field() ?><input type="hidden" name="action" value="status"><select name="status" style="padding:9px"><?php foreach (['active', 'inactive', 'archived'] as $x): ?><option <?= $x === $s['status'] ? 'selected' : '' ?>><?= $x ?></option><?php endforeach; ?></select><button class="btn btn-line">Set status</button></form></div><?php endif; ?></div>
<div class="grid g2">
<div class="card"><h3>Profile</h3><dl class="kv"><dt>Class</dt><dd><?= e(($s['class_name'] ?? '—') . ($s['arm_name'] ? ' ' . $s['arm_name'] : '')) ?></dd><dt>Gender</dt><dd><?= e($s['gender'] ?: '—') ?></dd><dt>Date of birth</dt><dd><?= e(fdate($s['date_of_birth'])) ?></dd><dt>Admitted</dt><dd><?= e(fdate($s['admission_date'])) ?></dd><dt>Email</dt><dd><?= e($s['email'] ?: '—') ?></dd><dt>Phone</dt><dd><?= e($s['phone'] ?: '—') ?></dd>
<dt>Guardian</dt><dd><?= e($s['guardian_name'] ?: '—') ?> <?= e($s['guardian_phone']) ?></dd><dt>Last sign-in</dt><dd><?= e(fdatetime($s['last_login_at'])) ?></dd></dl></div>
<?php if ($fees): ?><div class="card"><h3>Fee status · <?= e(period_label($cur)) ?></h3><dl class="kv"><dt>Billed</dt><dd><?= e(naira($fees['total'])) ?></dd><dt>Paid</dt><dd><?= e(naira($fees['paid'])) ?></dd><dt>Outstanding</dt><dd><?= e(naira($fees['outstanding'])) ?></dd></dl></div><?php endif; ?>
</div>
<div class="card"><h3>Enrollment history <small class="locked">(results keep the class a student was in at the time)</small></h3>
<?php if ($enrs): ?><table><thead><tr><th>Session</th><th>Class</th><th>Department</th></tr></thead><tbody><?php foreach ($enrs as $e1): ?><tr><td><?= e($e1['year']) ?></td><td><?= e($e1['cn'] . ($e1['an'] ? ' ' . $e1['an'] : '')) ?></td><td><?= e($e1['dn'] ?: '—') ?></td></tr><?php endforeach; ?></tbody></table><?php else: ?><p class="locked">Not enrolled in any session.</p><?php endif; ?>
<?php if (can('students.manage')): ?><form method="post" class="filters" style="margin-top:14px"><?= csrf_field() ?><input type="hidden" name="action" value="enroll"><?php f_select('Session', 'session_id', opt_sessions(), '', 'required'); f_select('Class', 'class_id', opt_classes(false), '', 'required');
$armO = []; foreach (rows('SELECT a.id, a.name, c.name cn FROM class_arms a JOIN classes c ON c.id = a.class_id ORDER BY c.name, a.name') as $a) { $armO[$a['id']] = $a['cn'] . ' ' . $a['name']; } f_select('Arm', 'arm_id', $armO, '', '', '—'); f_select('Department', 'department_id', opt_departments(), '', '', '—'); ?><button class="btn btn-line">Save enrollment</button></form><?php endif; ?></div>
<?php $curEnr = $cur ? student_enrollment($id, $cur['session_id']) : null;
if ($curEnr):
    $offered = student_subjects($id, $cur['session_id'], $curEnr['class_id'], $curEnr['department_id']);
    $removed = rows('SELECT x.*, sb.name, sb.code FROM student_subject_exclusions x JOIN subjects sb ON sb.id = x.subject_id WHERE x.student_id = ? AND x.session_id = ? ORDER BY sb.name', [$id, $cur['session_id']]); ?>
<div class="card"><h3>Subjects this student offers (<?= e($cur['year']) ?> session)</h3>
<p class="locked" style="margin-bottom:10px">Based on class <b><?= e($curEnr['class_name']) ?></b><?php $dn = $curEnr['department_id'] ? val('SELECT name FROM departments WHERE id = ?', [$curEnr['department_id']]) : null; ?> and department <b><?= e($dn ?: 'none (core subjects only)') ?></b>. Remove a subject below if this particular student does not take it.</p>
<?php if (!$offered): ?><p class="locked">No subjects configured for this class/department yet.</p><?php else: ?><table><thead><tr><th>Subject</th><th>Code</th><?php if (can('students.manage')): ?><th>Remove for this student</th><?php endif; ?></tr></thead><tbody>
<?php foreach ($offered as $o): ?><tr><td><?= e($o['name']) ?></td><td><?= e($o['code']) ?></td><?php if (can('students.manage')): ?><td><form method="post" class="actions"><?= csrf_field() ?><input type="hidden" name="action" value="exclude"><input type="hidden" name="session_id" value="<?= (int)$cur['session_id'] ?>"><input type="hidden" name="subject_id" value="<?= (int)$o['id'] ?>"><input name="reason" placeholder="Reason" required minlength="3" style="width:150px;padding:5px"><button class="btn btn-sm btn-line" data-confirm="Remove this subject from this student?">Remove</button></form></td><?php endif; ?></tr><?php endforeach; ?></tbody></table><?php endif; ?>
<?php if ($removed): ?><h3 style="margin-top:18px">Removed for this student</h3><ul class="list-plain"><?php foreach ($removed as $r): ?><li><span><?= e($r['name']) ?> <small class="locked">— <?= e($r['reason']) ?> (<?= e(fdate($r['created_at'])) ?>)</small></span><?php if (can('students.manage')): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="restore"><input type="hidden" name="ex_id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-line">Restore</button></form><?php endif; ?></li><?php endforeach; ?></ul><?php endif; ?></div>
<?php endif; ?>
<div class="card"><h3>Result access history</h3><?php if (!$access): ?><p class="locked">No results unlocked yet.</p><?php else: ?><table><thead><tr><th>Period</th><th>Method</th><th>Code</th><th>When</th></tr></thead><tbody><?php foreach ($access as $a): ?><tr><td><?= e(term_name($a['term']) . ' ' . $a['year']) ?></td><td><?= e($a['method']) ?></td><td><?= $a['code_hint'] ? '…' . e($a['code_hint']) : '—' ?></td><td><?= e(fdatetime($a['created_at'])) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></div>
<?php if (can('fees.manage')): $led = fee_ledger($id); ?><div class="card"><h3>Fee ledger</h3><?php if (!$led): ?><p class="locked">No fees apply to this student (check class/session enrollment and the fee schedule).</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>Fee</th><th>Session</th><th>Term</th><th class="num">Billed</th><th class="num">Paid</th><th class="num">Balance</th></tr></thead><tbody><?php foreach ($led as $f): ?><tr><td><?= e($f['name']) ?></td><td><?= e($f['year']) ?></td><td><?= $f['term'] ? e(term_name($f['term'])) : 'Whole session' ?></td><td class="num"><?= e(naira($f['amount'])) ?></td><td class="num"><?= e(naira($f['paid'])) ?></td><td class="num"><b><?= e(naira($f['balance'])) ?></b></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<p style="margin-top:10px"><a class="btn btn-sm btn-line" href="payments.php?student=<?= urlencode($s['admission_no']) ?>">Record payment</a></p></div>
<div class="card"><h3>Payment history</h3><?php if (!$pays): ?><p class="locked">No payments.</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>Date</th><th>Reference</th><th>For</th><th>Method</th><th class="num">Amount</th><th>Status</th></tr></thead><tbody><?php foreach ($pays as $p): ?><tr><td><?= e(fdatetime($p['created_at'])) ?></td><td><code class="inline"><?= e($p['reference']) ?></code></td><td><?= e($p['purpose']) ?></td><td><?= e($p['method']) ?></td><td class="num"><?= e(naira($p['amount'])) ?></td><td><?= status_badge($p['status']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div><?php endif; ?>
<?php panel_close();
