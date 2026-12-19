<?php
require __DIR__ . '/../app/bootstrap.php';
$u = require_staff('fees.manage');
if (post_ok()) {
    $a = inp('action');
    if ($a === 'verify') {
        $r = payment_finalize(inp('reference')); flash($r['status'] === 'success' ? 'success' : ($r['status'] === 'failed' ? 'warning' : 'info'), 'Paystack says: ' . $r['status'] . '. ' . $r['message']);
    } elseif ($a === 'offline') {
        $adm = strtoupper(inp('admission_no'));
        $st = row('SELECT id FROM students WHERE admission_no = ?', [$adm]); $sid = inp_int('schedule_id'); $amt = round((float)inp('amount'), 2); $method = inp('method') === 'waiver' ? 'waiver' : 'offline'; $note = inp('note');
        $bal = null; if ($st) { foreach (fee_ledger($st['id']) as $f) { if ((int)$f['id'] === $sid) { $bal = $f['balance']; } } }
        if (!$st) { flash('error', 'Unknown student.'); }
        elseif ($bal === null || !fee_applies($st['id'], $sid)) { flash('error', 'That fee does not apply to this student (wrong class or session), so the payment would never reduce their balance. Nothing was recorded.'); }
        elseif ($amt <= 0) { flash('error', 'Amount must be positive.'); }
        elseif ($amt > $bal + 0.004) { flash('error', 'Amount (' . naira($amt) . ') is more than the outstanding balance of ' . naira($bal) . ' for this fee. Nothing was recorded.'); }
        elseif (strlen($note) < 5) { flash('error', 'A note (bank teller no., approval reference, etc.) is required for offline payments and waivers.'); }
        else { $ref = record_offline_payment($st['id'], $sid, $amt, $method, $note, $u['id']); $left = max(0, $bal - $amt); flash('success', ($method === 'waiver' ? 'Waiver' : 'Offline payment') . " of " . naira($amt) . " recorded ($ref). Balance left on this fee: " . naira($left) . '.'); }
        redirect('admin/payments.php?student=' . urlencode($adm));
    } elseif ($a === 'reverse') {
        $p = row("SELECT * FROM payments WHERE id = ? AND method IN ('offline','waiver') AND status = 'success'", [inp_int('id')]); $reason = inp('reason');
        if (!$p) { flash('error', 'Only offline payments and waivers can be reversed here. Online payments are refunded from the Paystack dashboard.'); }
        elseif (strlen($reason) < 5) { flash('error', 'Give a reason for the reversal.'); }
        else { q("UPDATE payments SET status = 'reversed', note = CONCAT(COALESCE(note,''), ' | REVERSED: ', ?) WHERE id = ?", [substr($reason, 0, 120), $p['id']]); audit('payment.reversed', 'payment', $p['id'], $reason); flash('success', 'Reversed.'); }
    }
    redirect('admin/payments.php');
}
$st = qs('status'); $pu = qs('purpose'); $s = qs('q'); $w = ['1=1']; $p = [];
if (in_array($st, ['pending', 'success', 'failed', 'reversed'], true)) { $w[] = 'p.status = ?'; $p[] = $st; }
if (in_array($pu, ['scratch_code', 'school_fee'], true)) { $w[] = 'p.purpose = ?'; $p[] = $pu; }
if ($s !== '') { $w[] = '(p.reference LIKE ? OR s.admission_no LIKE ? OR s.last_name LIKE ?)'; $l = '%' . $s . '%'; array_push($p, $l, $l, $l); }
$wh = implode(' AND ', $w);
$pg = paginate((int)val("SELECT COUNT(*) FROM payments p JOIN students s ON s.id = p.student_id WHERE $wh", $p), 30);
$list = rows("SELECT p.*, s.admission_no, s.first_name, s.last_name, (p.purpose = 'school_fee' AND p.status = 'success' AND NOT EXISTS (SELECT 1 FROM student_enrollments en JOIN fee_schedules fs ON fs.id = p.schedule_id WHERE en.student_id = p.student_id AND en.session_id = fs.session_id AND (fs.class_id IS NULL OR fs.class_id = en.class_id))) AS orphan FROM payments p JOIN students s ON s.id = p.student_id WHERE $wh ORDER BY p.id DESC LIMIT ? OFFSET ?", array_merge($p, [$pg['per'], $pg['offset']]));
$unreconciled = (int)val("SELECT COUNT(*) FROM payments p LEFT JOIN scratch_codes sc ON sc.payment_id = p.id WHERE p.purpose = 'scratch_code' AND p.status = 'success' AND sc.id IS NULL");
panel_open('staff', 'Payments', 'payments');
?>
<div class="page-head"><div><h1>Payments</h1><p>Paystack mode: <b><?= paystack_configured() ? e(paystack_mode()) : 'NOT CONFIGURED' ?></b>. Online payments become "success" only after server-side verification with Paystack.</p></div></div>
<?php if ($unreconciled): ?><div class="alert alert-error"><span><?= $unreconciled ?> successful scratch-code payment(s) have no code issued. Check the error log.</span></div><?php endif; ?>
<form class="filters" method="get"><?php f_input('Search', 'q', $s, 'search', 'placeholder="Reference, admission no., surname"'); f_select('Status', 'status', ['pending' => 'Pending', 'success' => 'Success', 'failed' => 'Failed', 'reversed' => 'Reversed'], $st, '', 'All'); f_select('Purpose', 'purpose', ['scratch_code' => 'Scratch code', 'school_fee' => 'School fee'], $pu, '', 'All'); ?><button class="btn">Filter</button></form>
<div class="card"><?php if (!$list): ?><div class="empty"><p>No transactions found.</p></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Date</th><th>Student</th><th>Reference</th><th>For</th><th>Method</th><th class="num">Amount</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($list as $x): ?><tr><td><?= e(fdatetime($x['created_at'])) ?></td><td><?= e($x['last_name'] . ' ' . $x['first_name']) ?><br><small class="locked"><?= e($x['admission_no']) ?></small></td><td><code class="inline"><?= e($x['reference']) ?></code><?= $x['note'] ? '<br><small class="locked">' . e($x['note']) . '</small>' : '' ?></td><td><?= e($x['purpose'] === 'scratch_code' ? 'Scratch code' : 'School fee') ?></td><td><?= e($x['method']) ?></td><td class="num"><?= e(naira($x['amount'])) ?></td><td><?= status_badge($x['status']) ?><?= $x['orphan'] ? '<br><span class="badge badge-bad" title="This payment is attached to a fee that does not apply to this student">Not applied</span>' : '' ?></td>
<td><?php if ($x['method'] === 'paystack' && in_array($x['status'], ['pending', 'failed'], true)): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="verify"><input type="hidden" name="reference" value="<?= e($x['reference']) ?>"><button class="btn btn-sm btn-line">Re-verify</button></form>
<?php elseif ($x['method'] !== 'paystack' && $x['status'] === 'success'): ?><form method="post" class="actions"><?= csrf_field() ?><input type="hidden" name="action" value="reverse"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><input name="reason" placeholder="Reason" required minlength="5" style="width:110px;padding:5px"><button class="btn btn-sm btn-line">Reverse</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?= pager($pg) ?><?php endif; ?></div>
<div class="card" style="max-width:860px"><h3>Record offline payment or waiver</h3><p class="locked" style="margin-bottom:10px">Step 1: look up the student. Step 2: pick one of <b>their</b> fees and record. Only fees that apply to that student are offered, and you cannot record more than the balance. Always audited. Online (Paystack) payments cannot be marked paid manually.</p>
<form method="get" class="filters"><?php f_input('Admission number', 'student', qs('student'), 'text', 'required placeholder="e.g. GHC/2026/0001"'); ?><button class="btn">Look up</button></form>
<?php $lk = strtoupper(qs('student')); if ($lk !== ''): $ls = row('SELECT id, admission_no, first_name, last_name FROM students WHERE admission_no = ?', [$lk]);
  if (!$ls): ?><div class="alert alert-error"><span>No student with admission number <?= e($lk) ?>.</span></div>
  <?php else: $led = fee_ledger($ls['id']); $totB = 0; $totP = 0; $totO = 0; foreach ($led as $f) { $totB += $f['amount']; $totP += min($f['paid'], $f['amount']); $totO += $f['balance']; } ?>
  <h3 style="margin-top:6px"><?= e($ls['last_name'] . ' ' . $ls['first_name']) ?> <small class="locked"><?= e($ls['admission_no']) ?></small></h3>
  <?php if (!$led): ?><div class="alert alert-warning"><span>No fees apply to this student. Either no fee is configured for their class/session, or they are not enrolled in that session (check the student record).</span></div>
  <?php else: ?><div class="table-wrap"><table><thead><tr><th>Fee</th><th>Session</th><th>Term</th><th class="num">Billed</th><th class="num">Paid</th><th class="num">Balance left</th></tr></thead><tbody>
  <?php foreach ($led as $f): ?><tr><td><?= e($f['name']) ?></td><td><?= e($f['year']) ?></td><td><?= $f['term'] ? e(term_name($f['term'])) : 'Whole session' ?></td><td class="num"><?= e(naira($f['amount'])) ?></td><td class="num"><?= e(naira($f['paid'])) ?></td><td class="num"><b><?= e(naira($f['balance'])) ?></b></td></tr><?php endforeach; ?>
  <tr><td colspan="3"><b>Total</b></td><td class="num"><b><?= e(naira($totB)) ?></b></td><td class="num"><b><?= e(naira($totP)) ?></b></td><td class="num"><b><?= e(naira($totO)) ?></b></td></tr></tbody></table></div>
  <?php $open = array_filter($led, function ($f) { return $f['balance'] > 0.004; }); if (!$open): ?><p class="alert alert-success" style="margin-top:12px"><i class="fas fa-check-circle"></i><span>Fully paid. Nothing outstanding.</span></p>
  <?php else: $so = []; foreach ($open as $f) { $so[$f['id']] = $f['name'] . ' · ' . $f['year'] . ($f['term'] ? ' T' . $f['term'] : '') . ' (balance ' . naira($f['balance']) . ')'; } ?>
  <form method="post" style="margin-top:14px"><?= csrf_field() ?><input type="hidden" name="action" value="offline"><input type="hidden" name="admission_no" value="<?= e($ls['admission_no']) ?>"><div class="form-grid">
  <?php f_select('Fee', 'schedule_id', $so, '', 'required', '—'); f_input('Amount', 'amount', '', 'number', 'required min="1" step="0.01"'); f_select('Type', 'method', ['offline' => 'Offline payment (cash/bank)', 'waiver' => 'Waiver / adjustment'], 'offline'); ?>
  <div class="full"><?php f_input('Note / reference', 'note', '', 'text', 'required minlength="5" maxlength="200"'); ?></div></div><button class="btn btn-gold">Record</button></form><?php endif; endif; endif; endif; ?></div>
<?php panel_close();
