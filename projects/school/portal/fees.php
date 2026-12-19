<?php
require __DIR__ . '/../app/bootstrap.php';
$s = require_student();
if (post_ok() && inp('action') === 'pay') {
    $sid = inp_int('schedule_id');
    // Amount is recomputed on the server from fee schedule minus verified payments; it must apply to THIS student.
    $sch = row('SELECT fs.* FROM fee_schedules fs JOIN student_enrollments en ON en.session_id = fs.session_id AND en.student_id = ?
                WHERE fs.id = ? AND fs.is_active = 1 AND (fs.class_id IS NULL OR fs.class_id = en.class_id)', [$s['id'], $sid]);
    if (!$sch) { flash('error', 'That fee is not applicable to your account.'); redirect('portal/fees.php'); }
    $paid = (float)val("SELECT COALESCE(SUM(amount),0) FROM payments WHERE student_id = ? AND schedule_id = ? AND purpose = 'school_fee' AND status = 'success'", [$s['id'], $sid]);
    $due = (float)$sch['amount'] - $paid;
    if ($due <= 0) { flash('info', 'This fee is already fully paid.'); redirect('portal/fees.php'); }
    [$ok, $res] = payment_start($s, 'school_fee', $due, null, $sid);
    if (!$ok) { flash('error', $res); redirect('portal/fees.php'); }
    redirect($res);
}
$page_title = 'School Fees'; $active = 'fees';
$sched = rows('SELECT fs.*, ses.year FROM fee_schedules fs JOIN academic_sessions ses ON ses.id = fs.session_id
               JOIN student_enrollments en ON en.session_id = fs.session_id AND en.student_id = ?
               WHERE fs.is_active = 1 AND (fs.class_id IS NULL OR fs.class_id = en.class_id) ORDER BY ses.year DESC, fs.term', [$s['id']]);
$paid = [];
foreach (rows("SELECT schedule_id, SUM(amount) a FROM payments WHERE student_id = ? AND purpose = 'school_fee' AND status = 'success' GROUP BY schedule_id", [$s['id']]) as $r) { $paid[$r['schedule_id']] = (float)$r['a']; }
$hist = rows('SELECT * FROM payments WHERE student_id = ? ORDER BY created_at DESC LIMIT 30', [$s['id']]);
include 'includes/header.php';
?>
<div class="page-head"><div><h1>School Fees</h1><p>Fees applicable to you and your payment history.</p></div></div>
<?php if (!paystack_configured()): ?><div class="alert alert-info"><i class="fas fa-info-circle"></i><span>Online payment is not switched on yet. Please pay at the school's bursary or bank; your balance updates once the school records it.</span></div>
<?php elseif (empty($s['email'])): ?><div class="alert alert-warning"><i class="fas fa-envelope"></i><span>Add your email address in <a href="settings.php">Settings</a> before paying online (Paystack needs it for your receipt).</span></div><?php endif; ?>
<div class="card"><h3>Fee schedule</h3>
<?php if (!$sched): ?><div class="empty"><i class="fas fa-receipt"></i><p>No fees have been set for your class yet.</p></div>
<?php else: ?><div class="table-wrap"><table><thead><tr><th>Fee</th><th>Session</th><th>Term</th><th class="num">Amount</th><th class="num">Paid</th><th class="num">Balance</th><th></th></tr></thead><tbody>
<?php foreach ($sched as $f): $p = $paid[$f['id']] ?? 0; $bal = max(0, $f['amount'] - $p); ?>
<tr><td><?= e($f['name']) ?></td><td><?= e($f['year']) ?></td><td><?= $f['term'] ? e(term_name($f['term'])) : 'Whole session' ?></td><td class="num"><?= e(naira($f['amount'])) ?></td><td class="num"><?= e(naira($p)) ?></td><td class="num"><b><?= e(naira($bal)) ?></b></td>
<td><?php if ($bal > 0): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="pay"><input type="hidden" name="schedule_id" value="<?= (int)$f['id'] ?>"><button class="btn btn-sm btn-gold" <?= paystack_configured() ? '' : 'disabled' ?>>Pay <?= e(naira($bal)) ?></button></form><?php else: ?><?= status_badge('paid') ?><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<div class="card"><h3>Payment history</h3>
<?php if (!$hist): ?><div class="empty"><p>No payments yet.</p></div>
<?php else: ?><div class="table-wrap"><table><thead><tr><th>Date</th><th>Reference</th><th>For</th><th class="num">Amount</th><th>Status</th></tr></thead><tbody>
<?php foreach ($hist as $h): ?><tr><td><?= e(fdatetime($h['created_at'])) ?></td><td><code class="inline"><?= e($h['reference']) ?></code></td><td><?= $h['purpose'] === 'scratch_code' ? 'Scratch code' : 'School fee' ?></td><td class="num"><?= e(naira($h['amount'])) ?></td>
<td><?= status_badge($h['status']) ?><?php if ($h['status'] === 'pending' && $h['method'] === 'paystack'): ?> <a class="btn btn-sm btn-line" href="payment-callback.php?reference=<?= urlencode($h['reference']) ?>">Check</a><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php include 'includes/footer.php'; ?>
