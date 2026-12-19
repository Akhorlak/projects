<?php
require __DIR__ . '/../app/bootstrap.php';
$u = require_staff('teacher.entry'); $t = current_teacher();
if (!$t) { http_response_code(403); exit('No teacher profile.'); }

/* ---- Resolve the assignment: by own dashboard id OR by secure link token. Either way it must belong to THIS teacher. ---- */
$aid = (int)qs('a'); $viaLink = false;
if (qs('t') !== '') {
    $l = row('SELECT * FROM teacher_links WHERE token_hash = ?', [hash('sha256', qs('t'))]);
    if (!$l || $l['revoked_at'] || strtotime($l['expires_at']) < time() || (int)$l['teacher_id'] !== (int)$t['id']) {
        audit('teacher_link.rejected', 'teacher_link', $l['id'] ?? null);
        flash('error', 'This link is invalid, expired or revoked, or it was issued to a different teacher. Ask the administrator for a new one.'); redirect('teacher/index.php');
    }
    q('UPDATE teacher_links SET last_used_at = NOW() WHERE id = ?', [$l['id']]); audit('teacher_link.used', 'assignment', $l['assignment_id']);
    $aid = (int)$l['assignment_id']; $viaLink = true;
}
$as = row('SELECT ta.*, c.name cn, sb.name sn FROM teacher_assignments ta JOIN classes c ON c.id = ta.class_id JOIN subjects sb ON sb.id = ta.subject_id WHERE ta.id = ? AND ta.teacher_id = ?', [$aid, $t['id']]);
if (!$as) { http_response_code(403); flash('error', 'You are not assigned to that class and subject.'); redirect('teacher/index.php'); }
$period = period_by_id($as['period_id']);
$sub = row('SELECT * FROM result_submissions WHERE period_id = ? AND class_id = ? AND subject_id = ?', [$as['period_id'], $as['class_id'], $as['subject_id']]);
$status = $sub['status'] ?? 'draft';
$editable = $period['is_active'] && $period['marks_open'] && in_array($status, ['draft', 'returned'], true);
$comps = active_components();
$roster = subject_roster($period['session_id'], $as['class_id'], $as['subject_id']);
$self = 'entry.php?a=' . $aid;

if (qs('template')) {
    header('Content-Type: text/csv'); header('Content-Disposition: attachment; filename="marks_' . preg_replace('/\W+/', '_', $as['cn'] . '_' . $as['sn']) . '.csv"');
    $o = fopen('php://output', 'w'); fputcsv($o, array_merge(['admission_no', 'student_name'], array_column($comps, 'name')));
    foreach ($roster as $s) { fputcsv($o, array_merge([$s['admission_no'], $s['last_name'] . ' ' . $s['first_name']], array_fill(0, count($comps), ''))); } exit;
}

function ensure_submission(array $as, $teacherId)
{
    q('INSERT INTO result_submissions (period_id, class_id, subject_id, teacher_id, status) VALUES (?,?,?,?,\'draft\') ON DUPLICATE KEY UPDATE id = id', [$as['period_id'], $as['class_id'], $as['subject_id'], $teacherId]);
    return row('SELECT * FROM result_submissions WHERE period_id = ? AND class_id = ? AND subject_id = ?', [$as['period_id'], $as['class_id'], $as['subject_id']]);
}
/** Apply [studentId => [compId => value|null]] as a draft save. */
function apply_marks($submission, array $marks, $staffId)
{
    $changed = 0;
    foreach ($marks as $sid => $scores) {
        $has = array_filter($scores, function ($v) { return $v !== null; });
        $exists = val('SELECT COUNT(*) FROM results WHERE submission_id = ? AND student_id = ?', [$submission['id'], $sid]);
        if (!$has && !$exists) { continue; }
        $changed += save_student_scores($submission['id'], $sid, $scores, $staffId, 'Teacher entry');
    }
    return $changed;
}

$errors = []; $prefill = null;
if (post_ok()) {
    $a = inp('action');
    if (!$editable) { flash('error', 'Marks cannot be changed right now (' . ($period['marks_open'] ? 'status: ' . $status : 'mark entry is closed for this term') . ').'); redirect('teacher/' . $self); }
    $rosterIds = array_column($roster, 'id');
    if ($a === 'save' || $a === 'submit') {
        $marks = [];
        foreach ($roster as $s) {
            foreach ($comps as $c) {
                [$ok, $v, $er] = parse_score($_POST['score'][$s['id']][$c['id']] ?? '', $c);
                if (!$ok) { $errors[] = $s['admission_no'] . ': ' . $er; } $marks[$s['id']][$c['id']] = $v;
            }
        }
        if ($a === 'submit') {
            if (!$roster) { $errors[] = 'There are no students on this class roster.'; }
            foreach ($marks as $sid => $sc) { foreach ($sc as $cid => $v) { if ($v === null) { $n = array_search($sid, array_column($roster, 'id')); $errors[] = $roster[$n]['admission_no'] . ': missing mark'; break; } } }
        }
        if (!$errors) {
            $sub = ensure_submission($as, $t['id']); apply_marks($sub, $marks, $u['id']);
            if ($a === 'submit') { q("UPDATE result_submissions SET status = 'submitted', submitted_at = NOW(), teacher_id = ?, review_note = NULL WHERE id = ?", [$t['id'], $sub['id']]); audit('submission.submitted', 'submission', $sub['id']); flash('success', 'Results submitted for review. You can no longer edit them unless they are returned.'); }
            else { flash('success', 'Draft saved.'); }
            redirect('teacher/' . $self);
        }
        $prefill = $marks;
    } elseif ($a === 'upload') {
        $f = $_FILES['csv'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 1048576 || !preg_match('/\.csv$/i', $f['name'])) { $errors[] = 'Upload a .csv file under 1 MB (use the template).'; }
        else {
            $fh = fopen($f['tmp_name'], 'r'); $head = fgetcsv($fh) ?: []; $head[0] = preg_replace('/^\xEF\xBB\xBF/', '', $head[0] ?? '');
            $head = array_map(function ($h) { return strtolower(trim($h)); }, $head);
            $ci = array_search('admission_no', $head, true); $colOf = [];
            if ($ci === false) { $errors[] = 'Missing "admission_no" column.'; }
            foreach ($comps as $c) { $k = array_search(strtolower($c['name']), $head, true); if ($k === false) { $errors[] = 'Missing column: ' . $c['name']; } else { $colOf[$c['id']] = $k; } }
            if (!$errors) {
                $byAdm = []; foreach ($roster as $s) { $byAdm[strtoupper($s['admission_no'])] = $s['id']; }
                $seen = []; $marks = []; $line = 1;
                while (($r = fgetcsv($fh)) !== false) {
                    $line++; if (!array_filter($r, 'strlen')) { continue; }
                    $adm = strtoupper(trim($r[$ci] ?? ''));
                    if (!isset($byAdm[$adm])) { $errors[] = "Line $line: '$adm' is not on this class roster."; continue; }
                    if (isset($seen[$adm])) { $errors[] = "Line $line: duplicate row for $adm."; continue; }
                    $seen[$adm] = 1;
                    foreach ($comps as $c) { [$ok, $v, $er] = parse_score($r[$colOf[$c['id']]] ?? '', $c); if (!$ok) { $errors[] = "Line $line ($adm): $er"; } $marks[$byAdm[$adm]][$c['id']] = $v; }
                }
            }
            fclose($fh);
            if (!$errors) { $sub = ensure_submission($as, $t['id']); $n = apply_marks($sub, $marks, $u['id']); flash('success', "Upload accepted: $n score(s) saved as draft. Review below, then submit."); redirect('teacher/' . $self); }
        }
    }
}
$existing = [];
if ($sub) { foreach (rows('SELECT r.student_id, rs.component_id, rs.score FROM results r JOIN result_scores rs ON rs.result_id = r.id WHERE r.submission_id = ?', [$sub['id']]) as $r) { $existing[$r['student_id']][$r['component_id']] = $r['score']; } }
panel_open('staff', 'Enter marks', 'dashboard');
?>
<div class="page-head"><div><h1><?= e($as['sn']) ?> · <?= e($as['cn']) ?></h1><p><?= e(period_label($period)) ?> · Status: <?= status_badge($status) ?><?= $viaLink ? ' · opened via secure link' : '' ?></p></div><a class="btn btn-line" href="index.php"><i class="fas fa-arrow-left"></i> Back</a></div>
<?php if ($status === 'returned' && !empty($sub['review_note'])): ?><div class="alert alert-warning"><span><b>Returned for correction:</b> <?= e($sub['review_note']) ?></span></div><?php endif; ?>
<?php if (!$editable): ?><div class="alert alert-info"><i class="fas fa-lock"></i><span><?= !$period['marks_open'] ? 'Mark entry is closed for this term.' : 'This submission is ' . e($status) . ' and is read-only.' ?></span></div><?php endif; ?>
<?php if ($errors): ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i><span><b>Nothing was saved.</b> Please fix:<br><?= implode('<br>', array_map('e', array_slice($errors, 0, 25))) ?><?= count($errors) > 25 ? '<br>…and ' . (count($errors) - 25) . ' more' : '' ?></span></div><?php endif; ?>
<?php if (!$comps): ?><div class="alert alert-error"><span>No assessment components are configured. Ask the administrator.</span></div><?php elseif (!$roster): ?><div class="card"><div class="empty"><i class="fas fa-users"></i><h3>No students on the roster</h3><p>No active students are enrolled in this class for the session.</p></div></div>
<?php else: ?>
<?php if ($editable): ?><div class="card"><h3>Upload from spreadsheet (optional)</h3><form method="post" enctype="multipart/form-data" class="filters"><?= csrf_field() ?><input type="hidden" name="action" value="upload"><div class="field"><input type="file" name="csv" accept=".csv" required></div><button class="btn btn-line">Upload CSV</button><a class="btn btn-line" href="<?= e($self) ?>&template=1"><i class="fas fa-download"></i> Template</a></form>
<p class="locked">Every admission number is checked against this class roster. If any row is invalid the whole file is rejected.</p></div><?php endif; ?>
<form method="post" class="card"><?= csrf_field() ?><h3>Class roster (<?= count($roster) ?> students)</h3><div class="table-wrap"><table><thead><tr><th>#</th><th>Admission</th><th>Student</th>
<?php foreach ($comps as $c): ?><th class="num"><?= e($c['name']) ?> /<?= (float)$c['max_score'] ?></th><?php endforeach; ?><th class="num">Total</th></tr></thead><tbody>
<?php foreach ($roster as $i => $s): $tot = 0; $miss = false; ?><tr><td><?= $i + 1 ?></td><td><?= e($s['admission_no']) ?></td><td><?= e($s['last_name'] . ' ' . $s['first_name']) ?></td>
<?php foreach ($comps as $c): $v = $prefill !== null ? ($prefill[$s['id']][$c['id']] ?? null) : ($existing[$s['id']][$c['id']] ?? null); if ($v === null) { $miss = true; } else { $tot += (float)$v; } ?>
<td class="num"><input type="number" name="score[<?= (int)$s['id'] ?>][<?= (int)$c['id'] ?>]" value="<?= $v === null ? '' : e((float)$v) ?>" min="0" max="<?= (float)$c['max_score'] ?>" step="0.01" style="width:90px;padding:6px;text-align:right" <?= $editable ? '' : 'readonly' ?>></td><?php endforeach; ?>
<td class="num"><b><?= $miss ? '—' : e($tot) ?></b></td></tr><?php endforeach; ?></tbody></table></div>
<?php if ($editable): ?><div class="actions" style="margin-top:16px"><button class="btn btn-line" name="action" value="save">Save draft</button><button class="btn btn-gold" name="action" value="submit" data-confirm="Submit these results for review? You will not be able to edit them afterwards.">Submit for review</button></div>
<p class="locked" style="margin-top:8px">Scores must be numbers between 0 and the maximum shown. Submitting requires a mark in every box.</p><?php endif; ?></form>
<?php endif; panel_close();
