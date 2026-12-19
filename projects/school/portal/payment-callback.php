<?php
require __DIR__ . '/../app/bootstrap.php';
$s = require_student();
$ref = qs('reference') ?: qs('trxref');
$page_title = 'Payment status'; $active = 'results';
$res = ['status' => 'unknown', 'message' => 'No payment reference supplied.', 'payment' => null];
if ($ref !== '') {
    $own = row('SELECT id FROM payments WHERE reference = ? AND student_id = ?', [$ref, $s['id']]);   // only your own payments
    if ($own) { $res = payment_finalize($ref); }
}
include 'includes/header.php';
$pay = $res['payment'];
?>
<div class="card" style="max-width:640px;margin:0 auto"><div class="empty" style="padding:30px">
<?php if ($res['status'] === 'success' && $pay): ?>
  <i class="fas fa-check-circle" style="color:var(--ok)"></i><h3>Payment successful</h3><p><?= e(naira($pay['amount'])) ?> · Ref <?= e($pay['reference']) ?></p>
  <?php if ($pay['purpose'] === 'scratch_code'):
      $per = period_by_id($pay['period_id']); ?>
    <p style="margin:10px 0"><?= e($per ? period_label($per) : '') ?> is now unlocked.</p>
    <?php $code = row('SELECT code_enc FROM scratch_codes WHERE payment_id = ?', [$pay['id']]); $raw = $code ? dec_secret($code['code_enc']) : null; ?>
    <?php if ($raw): ?><p class="locked">Your scratch code (keep for your records):</p><div class="codebox"><?= e($raw) ?></div><?php endif; ?>
    <p style="margin-top:16px"><a class="btn btn-gold" href="result-view.php?session=<?= $per ? (int)$per['year'] : 0 ?>&term=<?= $per ? (int)$per['term'] : 0 ?>">View my result</a></p>
  <?php else: ?><p style="margin-top:16px"><a class="btn btn-gold" href="fees.php">Back to school fees</a></p><?php endif; ?>
<?php elseif ($res['status'] === 'pending'): ?>
  <i class="fas fa-clock" style="color:var(--warn)"></i><h3>Payment pending</h3><p><?= e($res['message']) ?></p><p style="margin-top:14px"><a class="btn" href="">Check again</a></p>
<?php else: ?>
  <i class="fas fa-times-circle" style="color:var(--bad)"></i><h3>Payment not completed</h3><p><?= e($res['message']) ?></p><p style="margin-top:14px"><a class="btn btn-line" href="results.php">Back to results</a></p>
<?php endif; ?></div></div>
<?php include 'includes/footer.php'; ?>
