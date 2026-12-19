<?php
require __DIR__ . '/../app/bootstrap.php';
$u = require_staff();
if ($u['role'] === 'teacher') { redirect('teacher/index.php'); }
$cur = current_period();
$stat = function ($sql, $p = []) { return (int)val($sql, $p); };
$active = $stat("SELECT COUNT(*) FROM students WHERE status = 'active'");
$teachers = $stat('SELECT COUNT(*) FROM teachers t JOIN staff_users u ON u.id = t.user_id WHERE u.is_active = 1');
$classes = $stat('SELECT COUNT(*) FROM classes WHERE is_active = 1');
$subjects = $stat('SELECT COUNT(*) FROM subjects WHERE is_active = 1');
$awaiting = $cur ? $stat("SELECT COUNT(*) FROM class_teachers ct WHERE ct.session_id = ? AND NOT EXISTS (SELECT 1 FROM class_result_approvals ca WHERE ca.period_id = ? AND ca.class_id = ct.class_id AND ca.arm_id = ct.arm_id)", [$cur['session_id'], $cur['id']]) : 0;
$owing = 0;
if ($cur && can('fees.manage')) {
    foreach (rows("SELECT id FROM students WHERE status = 'active' LIMIT 2000") as $st) { if (fee_status($st['id'], $cur)['outstanding'] > 0.004) { $owing++; } }
}
$pending = $stat("SELECT COUNT(*) FROM payments WHERE status = 'pending' AND method = 'paystack' AND created_at < (NOW() - INTERVAL 1 HOUR)");
$noClass = $stat("SELECT COUNT(*) FROM students WHERE status = 'active' AND class_id IS NULL");
$noMarks = $cur ? $stat("SELECT COUNT(*) FROM teacher_assignments ta LEFT JOIN result_submissions rs ON rs.period_id = ta.period_id AND rs.class_id = ta.class_id AND rs.subject_id = ta.subject_id WHERE ta.period_id = ? AND (rs.id IS NULL OR rs.status IN ('draft','returned'))", [$cur['id']]) : 0;
$recentPay = can('fees.manage') ? rows("SELECT p.*, s.first_name, s.last_name, s.admission_no FROM payments p JOIN students s ON s.id = p.student_id ORDER BY p.created_at DESC LIMIT 6") : [];
$newStudents = can('students.view') ? rows('SELECT id, admission_no, first_name, last_name, created_at FROM students ORDER BY id DESC LIMIT 6') : [];
$events = rows("SELECT title, starts_at FROM events WHERE status = 'published' AND COALESCE(ends_at, starts_at) >= NOW() ORDER BY starts_at LIMIT 5");
$acts = can('audit.view') ? rows('SELECT action, entity, created_at, actor_type, actor_id FROM audit_logs ORDER BY id DESC LIMIT 8') : [];
panel_open('staff', 'Dashboard', 'dashboard');
?>
<div class="page-head"><div><h1>Welcome, <?= e(explode(' ', $u['full_name'])[0]) ?></h1><p><?= $cur ? e(period_label($cur)) . ' is the current term.' : 'No current term is set. Configure one under Sessions & Terms.' ?></p></div></div>
<?php if (!$cur): ?><div class="alert alert-warning"><span>No current term is configured; students will see "no current term".</span></div><?php endif; ?>
<?php if ($noClass): ?><div class="alert alert-warning"><span><?= $noClass ?> active student(s) have no class assigned. <a href="students.php?class=none">Review</a></span></div><?php endif; ?>
<?php if ($pending): ?><div class="alert alert-warning"><span><?= $pending ?> online payment(s) have been pending for over an hour. <?php if (can('fees.manage')): ?><a href="payments.php?status=pending">Reconcile</a><?php endif; ?></span></div><?php endif; ?>
<div class="grid g4" style="margin-bottom:22px">
<div class="stat"><i class="fas fa-user-graduate"></i><small>Active students</small><b><?= $active ?></b></div>
<div class="stat"><i class="fas fa-chalkboard-teacher"></i><small>Teachers</small><b><?= $teachers ?></b></div>
<div class="stat"><i class="fas fa-sitemap"></i><small>Classes</small><b><?= $classes ?></b></div>
<div class="stat"><i class="fas fa-book"></i><small>Subjects</small><b><?= $subjects ?></b></div>
<?php if (can('fees.manage')): ?><div class="stat warn"><i class="fas fa-money-bill-wave"></i><small>Students owing (current term)</small><b><?= $owing ?></b></div><?php endif; ?>
<?php if (can('results.review')): ?><div class="stat"><i class="fas fa-clipboard-check"></i><small>Classes not yet approved (current term)</small><b><?= $awaiting ?></b><a href="results.php">Monitor</a></div>
<div class="stat"><i class="fas fa-hourglass-half"></i><small>Assignments without submitted marks</small><b><?= $noMarks ?></b></div><?php endif; ?>
</div>
<div class="grid g2">
<?php if ($recentPay): ?><div class="card"><h3>Recent payments</h3><div class="table-wrap"><table><tbody><?php foreach ($recentPay as $p): ?><tr><td><?= e($p['first_name'] . ' ' . $p['last_name']) ?><br><small class="locked"><?= e($p['admission_no']) ?></small></td><td class="num"><?= e(naira($p['amount'])) ?></td><td><?= status_badge($p['status']) ?></td></tr><?php endforeach; ?></tbody></table></div></div><?php endif; ?>
<?php if ($newStudents): ?><div class="card"><h3>Recently added students</h3><ul class="list-plain"><?php foreach ($newStudents as $s): ?><li><a href="student-view.php?id=<?= (int)$s['id'] ?>"><?= e($s['first_name'] . ' ' . $s['last_name']) ?></a><span class="locked"><?= e($s['admission_no']) ?> · <?= e(fdate($s['created_at'])) ?></span></li><?php endforeach; ?></ul></div><?php endif; ?>
<div class="card"><h3>Upcoming events</h3><?php if (!$events): ?><div class="empty"><p>None scheduled.</p></div><?php else: ?><ul class="list-plain"><?php foreach ($events as $e1): ?><li><?= e($e1['title']) ?><span class="locked"><?= e(fdate($e1['starts_at'])) ?></span></li><?php endforeach; ?></ul><?php endif; ?></div>
<?php if ($acts): ?><div class="card"><h3>Recent administrative activity</h3><ul class="list-plain"><?php foreach ($acts as $a): ?><li><span><code class="inline"><?= e($a['action']) ?></code></span><span class="locked"><?= e($a['actor_type']) ?> #<?= (int)$a['actor_id'] ?> · <?= e(fdatetime($a['created_at'])) ?></span></li><?php endforeach; ?></ul></div><?php endif; ?>
</div>
<?php panel_close();
