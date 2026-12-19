<?php
require __DIR__ . '/../app/bootstrap.php';
$u = require_staff('results.review');
$id = (int)qs('id');
$sub = row('SELECT rs.*, c.name cn, sb.name sn FROM result_submissions rs JOIN classes c ON c.id = rs.class_id JOIN subjects sb ON sb.id = rs.subject_id WHERE rs.id = ?', [$id]);
if (!$sub) { flash('error', 'Submission not found.'); redirect('admin/results.php'); }
$period = period_by_id($sub['period_id']); $comps = active_components();
$rows = rows('SELECT r.id rid, r.total, r.grade, s.id sid, s.admission_no, s.first_name, s.last_name FROM results r JOIN students s ON s.id = r.student_id WHERE r.submission_id = ? ORDER BY s.last_name, s.first_name', [$id]);
$roster = count(subject_roster($period['session_id'], $sub['class_id'], $sub['subject_id'], 's.id'));
$sc = []; foreach (rows('SELECT rs.result_id, rs.component_id, rs.score FROM result_scores rs JOIN results r ON r.id = rs.result_id WHERE r.submission_id = ?', [$id]) as $r) { $sc[$r['result_id']][$r['component_id']] = $r['score']; }
if (post_ok()) {
    $a = inp('action'); $note = inp('note');
    if ($a === 'return') {
        $anyApproval = val('SELECT COUNT(*) FROM class_result_approvals WHERE period_id = ? AND class_id = ?', [$sub['period_id'], $sub['class_id']]);
        if ($sub['status'] !== 'submitted') { flash('error', 'Only submitted results can be returned.'); }
        elseif ($anyApproval) { flash('error', 'A class teacher has already approved this class. Reopen the class approval first (Results Review page).'); }
        elseif ($note === '') { flash('error', 'Please give a reason so the teacher knows what to fix.'); }
        else { q("UPDATE result_submissions SET status = 'returned', reviewed_by = ?, reviewed_at = NOW(), review_note = ? WHERE id = ?", [$u['id'], $note, $id]); audit('submission.returned', 'submission', $id, $note); flash('success', 'Returned to the subject teacher for correction.'); }
    } elseif ($a === 'reopen' && $sub['status'] === 'rejected') { q("UPDATE result_submissions SET status = 'returned', review_note = ? WHERE id = ?", [$note ?: 'Reopened for correction', $id]); audit('submission.reopened', 'submission', $id); flash('success', 'Reopened.'); }
    elseif ($a === 'correct') {
        $reason = inp('reason'); $errs = []; $changed = 0;
        if (strlen($reason) < 5) { $errs[] = 'A reason (at least 5 characters) is required for every correction.'; }
        $new = [];
        foreach ($rows as $r) { foreach ($comps as $c) { [$ok, $v, $er] = parse_score($_POST['score'][$r['sid']][$c['id']] ?? '', $c); if (!$ok) { $errs[] = $r['admission_no'] . ': ' . $er; } $new[$r['sid']][$c['id']] = $v; } }
        if ($errs) { foreach (array_slice($errs, 0, 8) as $x) { flash('error', $x); } }
        else {
            $pdo = db(); $pdo->beginTransaction();
            foreach ($new as $sid => $scores) { $changed += save_student_scores($id, $sid, $scores, $u['id'], 'Admin correction: ' . $reason); }
            $pdo->commit();
            if ($changed) { audit($sub['status'] === 'approved' ? 'published_result.corrected' : 'result.corrected', 'submission', $id, "changes=$changed reason=$reason"); }
            flash('success', $changed ? "$changed score(s) corrected and recorded in the change history. If the class is already approved, students see the corrected figure immediately." : 'No changes detected.');
        }
    }
    redirect('admin/submission.php?id=' . $id);
}
$hist = rows('SELECT h.*, s.admission_no, s.first_name, s.last_name, ac.name cname, su.full_name who FROM result_score_history h JOIN results r ON r.id = h.result_id JOIN students s ON s.id = r.student_id JOIN assessment_components ac ON ac.id = h.component_id LEFT JOIN staff_users su ON su.id = h.changed_by WHERE r.submission_id = ? ORDER BY h.id DESC LIMIT 100', [$id]);
panel_open('staff', 'Review submission', 'results');
?>
<div class="page-head"><div><h1><?= e($sub['sn']) ?> · <?= e($sub['cn']) ?></h1><p><?= e(period_label($period)) ?> · <?= status_badge($sub['status']) ?><?= $period['results_published'] ? ' · <span class="badge badge-ok">Term published</span>' : '' ?></p></div><a class="btn btn-line" href="results.php?period=<?= (int)$sub['period_id'] ?>">Back</a></div>
<?php if ($sub['review_note']): ?><div class="alert alert-info"><span>Review note: <?= e($sub['review_note']) ?></span></div><?php endif; ?>
<form method="post" class="card"><?= csrf_field() ?><h3>Scores (<?= count($rows) ?> of <?= $roster ?> students have records)</h3>
<?php if (!$rows): ?><div class="empty"><p>No marks have been saved yet.</p></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Admission</th><th>Student</th><?php foreach ($comps as $c): ?><th class="num"><?= e($c['name']) ?> /<?= (float)$c['max_score'] ?></th><?php endforeach; ?><th class="num">Total</th><th>Grade</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['admission_no']) ?></td><td><?= e($r['last_name'] . ' ' . $r['first_name']) ?></td>
<?php foreach ($comps as $c): $v = $sc[$r['rid']][$c['id']] ?? null; ?><td class="num"><input type="number" step="0.01" min="0" max="<?= (float)$c['max_score'] ?>" name="score[<?= (int)$r['sid'] ?>][<?= (int)$c['id'] ?>]" value="<?= $v === null ? '' : e((float)$v) ?>" style="width:84px;padding:5px;text-align:right" <?= can('results.publish') || can('grading.manage') ? '' : 'readonly' ?>></td><?php endforeach; ?>
<td class="num"><b><?= $r['total'] === null ? '<span class="badge badge-bad">missing</span>' : e((float)$r['total']) ?></b></td><td><?= e($r['grade'] ?? '—') ?></td></tr><?php endforeach; ?></tbody></table></div>
<div class="field" style="margin-top:14px;max-width:520px"><label>Reason for correction (required to change any score)</label><input name="reason" maxlength="200" placeholder="e.g. Transcription error on exam script"></div>
<button class="btn btn-line" name="action" value="correct" data-confirm="Apply these corrections? Every change is recorded with your reason.">Save corrections</button><?php endif; ?></form>
<div class="card"><h3>Oversight</h3><p class="locked" style="margin-bottom:10px">Final approval is done by the <b>class teacher</b> (Teacher area → Compile). As administrator you can send a submitted subject back to its teacher, or correct a score above (with a reason).</p>
<?php if ($sub['status'] === 'submitted'): ?><form method="post"><?= csrf_field() ?><div class="field"><label>Reason for returning to the subject teacher</label><input name="note" maxlength="250"></div><button class="btn btn-line" name="action" value="return" data-confirm="Return this submission to the subject teacher?">Return to teacher</button></form>
<?php elseif ($sub['status'] === 'rejected'): ?><form method="post"><?= csrf_field() ?><button class="btn btn-line" name="action" value="reopen">Reopen for teacher</button></form><?php else: ?><span class="locked">Status: <?= e($sub['status']) ?>.</span><?php endif; ?></div>
<div class="card"><h3>Score change history</h3><?php if (!$hist): ?><p class="locked">No changes recorded.</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>When</th><th>Student</th><th>Component</th><th>Old</th><th>New</th><th>By</th><th>Reason</th></tr></thead><tbody><?php foreach ($hist as $h): ?><tr><td><?= e(fdatetime($h['created_at'])) ?></td><td><?= e($h['admission_no']) ?></td><td><?= e($h['cname']) ?></td><td><?= $h['old_score'] === null ? '—' : e((float)$h['old_score']) ?></td><td><?= $h['new_score'] === null ? '—' : e((float)$h['new_score']) ?></td><td><?= e($h['who'] ?: '—') ?></td><td><?= e($h['reason']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php panel_close();
