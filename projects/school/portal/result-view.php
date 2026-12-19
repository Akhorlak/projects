<?php
require __DIR__ . '/../app/bootstrap.php';
$s = require_student();
$year = (int)qs('session'); $term = (int)qs('term');
$gate = result_gate($s, $year, $term);   // enforced server-side on every view; URL guessing cannot bypass it
if ($gate['state'] !== 'allowed') { flash($gate['state'] === 'fees_outstanding' ? 'warning' : 'info', $gate['message']); redirect('portal/results.php'); }
$p = $gate['period']; $enr = $gate['enrollment'];
$rep = result_report($s['id'], $p, $enr);
$page_title = 'Result · ' . period_label($p); $active = 'results';
include 'includes/header.php';
$fullName = trim($s['first_name'] . ' ' . $s['middle_name'] . ' ' . $s['last_name']);
?>
<?php $dl = 'result-pdf.php?session=' . (int)$p['year'] . '&term=' . (int)$p['term'];
$cls = $enr['class_name'] . ($enr['arm_name'] ? ' ' . $enr['arm_name'] : '');
$card = $rep['card']; $comps = $rep['components']; ?>
<div class="no-print actions" style="max-width:900px;margin:0 auto 16px"><a class="btn btn-line" href="results.php"><i class="fas fa-arrow-left"></i> Back</a>
  <a class="btn btn-gold" href="<?= e($dl) ?>"><i class="fas fa-file-pdf"></i> Download PDF</a><button class="btn btn-line" onclick="window.print()"><i class="fas fa-print"></i> Print</button></div>
<div class="sheet">
  <div class="rs-head">
    <img class="rs-logo" src="<?= e(img_src(setting('school_logo'))) ?>" alt="">
    <div class="rs-title"><h1><?= e(school_name()) ?></h1><?php if ($a = setting('school_address')): ?><div><?= e($a) ?></div><?php endif; ?><?php if ($ph = trim(setting('school_phone', '') . ' ' . setting('school_email', ''))): ?><div><?= e($ph) ?></div><?php endif; ?></div>
    <img class="rs-photo" src="<?= e($s['photo'] ? img_src($s['photo']) : base_url('portal/assets/images/user.png')) ?>" alt="">
  </div>
  <div class="rs-banner">Student's Terminal Report Sheet</div>
  <div class="rs-grid">
    <div><span>Name</span><b><?= e($fullName) ?></b></div><div><span>Admission No.</span><b><?= e($s['admission_no']) ?></b></div>
    <div><span>Class</span><b><?= e($cls) ?></b></div><div><span>Session / Term</span><b><?= e($p['label']) ?> · <?= e(term_name($p['term'])) ?></b></div>
    <div><span>Position in class</span><b><?= $rep['position'] ? e(ordinal($rep['position'])) . ' out of ' . (int)$rep['class_size'] : '—' ?></b></div>
    <div><span>Attendance</span><b><?= ($card && $card['days_open']) ? (int)$card['days_present'] . ' of ' . (int)$card['days_open'] . ' days' : '—' ?></b></div>
  </div>
  <div class="table-wrap"><table class="rs-table"><thead><tr><th>S/N</th><th class="l">Subject</th>
    <?php foreach ($comps as $c): ?><th><?= e($c['name']) ?><small>/<?= (float)$c['max_score'] ?></small></th><?php endforeach; ?>
    <th>Total<small>/100</small></th><th>Previous<small>Term</small></th><th>Cumulative<small>Average</small></th><th>Grade</th><th>Remark</th></tr></thead><tbody>
    <?php foreach ($rep['subjects'] as $i => $sub): ?><tr><td><?= $i + 1 ?></td><td class="l"><?= e($sub['name']) ?></td>
      <?php foreach ($comps as $c): $v = $rep['scores'][$sub['result_id']][$c['id']] ?? null; ?><td><?= e(fnum($v)) ?></td><?php endforeach; ?>
      <td><b><?= e(fnum($sub['total'])) ?></b></td><td><?= e(fnum($sub['prev'])) ?></td><td><?= e(fnum($sub['cum'])) ?></td><td class="grade"><?= e($sub['grade'] ?? '') ?></td><td><?= e($sub['remark']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <div class="sheet-sum">
    <div><small>Total score</small><b><?= e(fnum(round($rep['total'], 1))) ?></b></div>
    <div><small>Average</small><b><?= e($rep['average'] === null ? '—' : fnum(round($rep['average'], 1))) ?></b></div>
    <div><small>Previous term avg</small><b><?= e($rep['prev_avg'] === null ? '—' : fnum(round($rep['prev_avg'], 1))) ?></b></div>
    <div><small>Cumulative avg</small><b><?= e($rep['cum_avg'] === null ? '—' : fnum(round($rep['cum_avg'], 1))) ?></b></div>
    <div><small>Position</small><b><?= $rep['position'] ? e(ordinal($rep['position'])) . ' / ' . (int)$rep['class_size'] : '—' ?></b></div>
  </div>
  <div class="remarks"><span>Class teacher's remark</span><?= e($card['teacher_remark'] ?? '') ?: '&nbsp;' ?></div>
  <div class="remarks"><span>Principal's remark</span><?= e($card['principal_remark'] ?? '') ?: '&nbsp;' ?></div>
  <div class="key"><b>Grading key:</b> <?php foreach ($rep['grades'] as $g): ?><?= e($g['grade']) ?> = <?= (float)$g['min_score'] ?>–<?= (float)$g['max_score'] ?><?= $g['remark'] ? ' (' . e($g['remark']) . ')' : '' ?>;&nbsp;<?php endforeach; ?></div>
  <div class="rs-sign"><div><i></i>Class Teacher<?= $rep['class_teacher'] ? ': ' . e($rep['class_teacher']) : '' ?></div><div><i></i>Principal's Signature / Stamp</div></div>
  <div class="sheet-foot"><span>Previous-term and cumulative columns appear from Second Term onward.</span><span>Generated <?= e(date('j M Y, g:i a')) ?></span></div>
</div>
<?php include 'includes/footer.php'; ?>
