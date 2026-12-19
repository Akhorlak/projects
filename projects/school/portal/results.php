<?php
require __DIR__ . '/../app/bootstrap.php';
$s = require_student();
$page_title = 'Check Result'; $active = 'results';

$year = (int)($_POST['session'] ?? $_GET['session'] ?? 0);
$term = (int)($_POST['term'] ?? $_GET['term'] ?? 0);
$gate = null; $action = '';
if (post_ok()) {
    $action = inp('action');
    $gate = result_gate($s, $year, $term);              // every step re-validated server-side
    if ($action === 'verify' && $gate['state'] === 'needs_code') {
        [$ok, $msg] = redeem_scratch_code($s, $gate['period'], $_POST['code'] ?? '');
        if ($ok) { flash('success', $msg); redirect('portal/result-view.php?session=' . $year . '&term=' . $term); }
        flash('error', $msg);
    }
    if ($gate['state'] === 'allowed') { redirect('portal/result-view.php?session=' . $year . '&term=' . $term); }
}
include 'includes/header.php';
$terms = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];
?>
<div class="page-head"><div><h1>Check Result</h1><p>Select a term and session, then press Proceed.</p></div></div>
<div class="card" style="max-width:640px"><h3>Select result period</h3>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="proceed">
    <div class="form-grid">
      <?php f_select('Term', 'term', $terms, $term ?: '', 'required', '— Select term —');
      f_select('Session', 'session', array_combine(supported_years(), supported_years()), $year ?: '', 'required', '— Select session —'); ?>
    </div>
    <button class="btn btn-gold" type="submit"><i class="fas fa-arrow-right"></i> Proceed</button>
  </form>
</div>

<?php if ($gate && $gate['state'] !== 'needs_code' && $gate['state'] !== 'allowed'):
  $icon = ['fees_outstanding' => 'receipt', 'not_published' => 'hourglass-half'][$gate['state']] ?? 'info-circle'; ?>
  <div class="card" style="max-width:640px"><div class="empty" style="padding:24px"><i class="fas fa-<?= $icon ?>"></i>
    <h3><?= $gate['state'] === 'fees_outstanding' ? 'Outstanding school fees' : 'Result unavailable' ?></h3><p><?= e($gate['message']) ?></p>
    <?php if ($gate['state'] === 'fees_outstanding'): ?><p style="margin-top:14px"><a class="btn btn-gold" href="fees.php"><i class="fas fa-credit-card"></i> View &amp; pay fees</a></p><?php endif; ?>
    <?php if (in_array($gate['state'], ['no_record', 'no_results', 'not_configured'], true) && ($h = setting('support_contact'))): ?><p class="locked" style="margin-top:12px"><?= e($h) ?></p><?php endif; ?></div></div>
<?php elseif ($gate && $gate['state'] === 'needs_code'):
  $price = (float)setting('scratch_price', 0); ?>
  <div class="card" style="max-width:640px"><h3><i class="fas fa-key" style="color:var(--gold)"></i> Unlock <?= e(period_label($gate['period'])) ?></h3>
    <p style="margin-bottom:16px"><?= e($gate['message']) ?></p>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="verify"><input type="hidden" name="term" value="<?= $term ?>"><input type="hidden" name="session" value="<?= $year ?>">
      <div class="field"><label for="f_code">Scratch code</label><input id="f_code" name="code" data-code placeholder="XXXX-XXXX-XXXX" autocomplete="off" required maxlength="14" style="font-family:ui-monospace,Menlo,monospace;letter-spacing:2px;font-size:18px">
        <small>Enter the 12-character code from your scratch card. Codes can be used once; afterwards you can re-open this result freely.</small></div>
      <div class="actions"><button class="btn" type="submit"><i class="fas fa-check"></i> Verify Code</button></div>
    </form>
    <hr style="margin:22px 0;border:0;border-top:1px solid var(--line)">
    <p style="margin-bottom:12px">Don't have a code? Buy one online<?= $price > 0 ? ' for <b>' . e(naira($price)) . '</b>' : '' ?>. Your result unlocks automatically after payment is confirmed.</p>
    <form method="post" action="buy-code.php"><?= csrf_field() ?><input type="hidden" name="term" value="<?= $term ?>"><input type="hidden" name="session" value="<?= $year ?>">
      <button class="btn btn-gold" type="submit" <?= paystack_configured() && $price > 0 ? '' : 'disabled' ?>><i class="fas fa-shopping-cart"></i> Buy Scratch Code</button>
      <?php if (!paystack_configured() || $price <= 0): ?><small class="locked">Online purchase is not available right now.</small><?php endif; ?></form>
  </div>
<?php endif; ?>

<?php
$mine = rows("SELECT p.term, ses.year, ra.created_at, ra.method FROM result_access ra JOIN academic_periods p ON p.id = ra.period_id JOIN academic_sessions ses ON ses.id = p.session_id
              WHERE ra.student_id = ? ORDER BY ses.year DESC, p.term DESC", [$s['id']]);
if ($mine): ?>
<div class="card"><h3>Results you have already unlocked</h3><div class="table-wrap"><table><thead><tr><th>Session</th><th>Term</th><th>Unlocked</th><th></th></tr></thead><tbody>
<?php foreach ($mine as $m): ?><tr><td><?= e($m['year']) ?></td><td><?= e(term_name($m['term'])) ?></td><td><?= e(fdate($m['created_at'])) ?></td>
  <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="proceed"><input type="hidden" name="term" value="<?= (int)$m['term'] ?>"><input type="hidden" name="session" value="<?= (int)$m['year'] ?>"><button class="btn btn-sm btn-line" type="submit">Open</button></form></td></tr><?php endforeach; ?>
</tbody></table></div></div><?php endif; ?>
<?php include 'includes/footer.php'; ?>
