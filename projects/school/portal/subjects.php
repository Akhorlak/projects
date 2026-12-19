<?php
require __DIR__ . '/../app/bootstrap.php';
$s = require_student();
$page_title = 'My Subjects'; $active = 'subjects';
$cur = current_period();
$enr = $cur ? student_enrollment($s['id'], $cur['session_id']) : null;
$subjects = $enr ? student_subjects($s['id'], $cur['session_id'], $enr['class_id'], $enr['department_id']) : [];
$deptName = ($enr && $enr['department_id']) ? val('SELECT name FROM departments WHERE id = ?', [$enr['department_id']]) : null;
include 'includes/header.php';
?>
<div class="page-head"><div><h1>My Subjects</h1>
<p><?= $enr && $cur ? e($enr['class_name'] . ($enr['arm_name'] ? ' ' . $enr['arm_name'] : '') . ($deptName ? ' · ' . $deptName : '') . ' · ' . period_label($cur)) : 'Subjects for your class and current term' ?></p></div></div>
<div class="card">
<?php if (!$cur): ?><div class="empty"><i class="fas fa-calendar"></i><h3>No current term</h3><p>The school has not set the current term yet.</p></div>
<?php elseif (!$enr): ?><div class="empty"><i class="fas fa-user-slash"></i><h3>Not enrolled</h3><p>You are not enrolled for the current session. Please contact the school office.</p></div>
<?php elseif (!$subjects): ?><div class="empty"><i class="fas fa-book"></i><h3>No subjects registered</h3><p>No subjects have been assigned to your class yet.</p></div>
<?php else: ?><div class="table-wrap"><table><thead><tr><th>#</th><th>Subject</th><th>Code</th><th>Class</th><th>Term</th><th>Session</th></tr></thead><tbody>
<?php foreach ($subjects as $i => $sb): ?><tr><td><?= $i + 1 ?></td><td><b><?= e($sb['name']) ?></b></td><td><?= e($sb['code']) ?></td><td><?= e($enr['class_name'] . ($enr['arm_name'] ? ' ' . $enr['arm_name'] : '')) ?></td><td><?= e(term_name($cur['term'])) ?></td><td><?= e($cur['year']) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></div>
<?php include 'includes/footer.php'; ?>
