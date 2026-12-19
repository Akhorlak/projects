<?php
require __DIR__ . '/../app/bootstrap.php';
$u = require_staff('teacher.entry'); $t = current_teacher();
if (!$t) { flash('error', 'No teacher profile is linked to your account.'); redirect('admin/logout.php'); }
$list = rows("SELECT ta.id, c.name cn, sb.name sn, p.term, p.marks_open, p.is_active, ses.year, rs.status, rs.review_note,
   (SELECT COUNT(*) FROM student_enrollments e JOIN students s ON s.id = e.student_id WHERE e.session_id = p.session_id AND e.class_id = ta.class_id AND s.status = 'active'" . takes_subject_sql('ta.subject_id', 'ta.class_id') . ") roster
   FROM teacher_assignments ta JOIN classes c ON c.id = ta.class_id JOIN subjects sb ON sb.id = ta.subject_id JOIN academic_periods p ON p.id = ta.period_id JOIN academic_sessions ses ON ses.id = p.session_id
   LEFT JOIN result_submissions rs ON rs.period_id = ta.period_id AND rs.class_id = ta.class_id AND rs.subject_id = ta.subject_id
   WHERE ta.teacher_id = ? ORDER BY ses.year DESC, p.term DESC, c.name, sb.name", [$t['id']]);
$myClasses = rows('SELECT ct.id, ct.session_id, c.name cn, a.name an, ses.year FROM class_teachers ct JOIN classes c ON c.id = ct.class_id LEFT JOIN class_arms a ON a.id = ct.arm_id JOIN academic_sessions ses ON ses.id = ct.session_id WHERE ct.teacher_id = ? ORDER BY ses.year DESC, c.name', [$t['id']]);
panel_open('staff', 'My Assignments', 'dashboard');
?>
<div class="page-head"><div><h1>My Assignments</h1><p>Enter marks for the classes and subjects assigned to you.</p></div></div>
<?php if ($myClasses): ?><div class="card"><h3><i class="fas fa-user-check" style="color:var(--gold)"></i> Class teacher duties: compile, remark &amp; approve</h3><div class="table-wrap"><table><thead><tr><th>Class</th><th>Session</th><th>Terms</th></tr></thead><tbody>
<?php foreach ($myClasses as $mc): $pers = rows('SELECT p.id, p.term, (SELECT COUNT(*) FROM class_result_approvals ca WHERE ca.period_id = p.id AND ca.class_id = (SELECT class_id FROM class_teachers WHERE id = ?) AND ca.arm_id = (SELECT arm_id FROM class_teachers WHERE id = ?)) done FROM academic_periods p WHERE p.session_id = ? AND p.is_active = 1 ORDER BY p.term', [$mc['id'], $mc['id'], $mc['session_id']]); ?>
<tr><td><b><?= e($mc['cn'] . ($mc['an'] ? ' ' . $mc['an'] : '')) ?></b></td><td><?= e($mc['year']) ?></td><td class="actions"><?php foreach ($pers as $pp): ?><a class="btn btn-sm <?= $pp['done'] ? 'btn-line' : 'btn-gold' ?>" href="compile.php?ct=<?= (int)$mc['id'] ?>&period=<?= (int)$pp['id'] ?>"><?= e(term_name($pp['term'])) ?><?= $pp['done'] ? ' ✓' : '' ?></a><?php endforeach; ?></td></tr><?php endforeach; ?></tbody></table></div></div><?php endif; ?>
<div class="card"><?php if (!$list): ?><div class="empty"><i class="fas fa-chalkboard"></i><h3>No assignments yet</h3><p>The administrator has not assigned you to a class and subject.</p></div>
<?php else: ?><div class="table-wrap"><table><thead><tr><th>Term</th><th>Class</th><th>Subject</th><th>Students</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($list as $r): $st = $r['status'] ?: 'draft'; ?><tr><td><?= e(term_name($r['term']) . ' ' . $r['year']) ?></td><td><?= e($r['cn']) ?></td><td><b><?= e($r['sn']) ?></b></td><td><?= (int)$r['roster'] ?></td>
<td><?= status_badge($st) ?><?= !$r['status'] ? ' <small class="locked">not started</small>' : '' ?><?= $st === 'returned' && $r['review_note'] ? '<br><small class="locked">Note: ' . e($r['review_note']) . '</small>' : '' ?></td>
<td><a class="btn btn-sm <?= $r['marks_open'] && $r['is_active'] ? 'btn-gold' : 'btn-line' ?>" href="entry.php?a=<?= (int)$r['id'] ?>"><?= $r['marks_open'] && in_array($st, ['draft', 'returned'], true) ? 'Enter marks' : 'View' ?></a></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php panel_close();
