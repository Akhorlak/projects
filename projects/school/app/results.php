<?php
const TERM_NAMES = [1 => 'First Term', 2 => 'Second Term', 3 => 'Third Term'];
function term_name($t) { return TERM_NAMES[(int)$t] ?? 'Unknown term'; }
function supported_years() { return range(2022, 2027); }

function period_get($year, $term)
{
    return row('SELECT p.*, s.year, s.label FROM academic_periods p JOIN academic_sessions s ON s.id = p.session_id WHERE s.year = ? AND p.term = ?', [(int)$year, (int)$term]);
}
function period_by_id($id)
{
    return row('SELECT p.*, s.year, s.label FROM academic_periods p JOIN academic_sessions s ON s.id = p.session_id WHERE p.id = ?', [(int)$id]);
}
function current_period()
{
    return row('SELECT p.*, s.year, s.label FROM academic_periods p JOIN academic_sessions s ON s.id = p.session_id WHERE p.is_current = 1 AND p.is_active = 1 LIMIT 1');
}
function period_label($p) { return term_name($p['term']) . ', ' . $p['year'] . ' session'; }

function student_enrollment($studentId, $sessionId)
{
    return row('SELECT e.*, c.name AS class_name, a.name AS arm_name FROM student_enrollments e JOIN classes c ON c.id = e.class_id
                LEFT JOIN class_arms a ON a.id = e.arm_id WHERE e.student_id = ? AND e.session_id = ?', [$studentId, $sessionId]);
}
/** Create/update the enrollment for a session. */
function set_enrollment($studentId, $sessionId, $classId, $armId, $deptId = null)
{
    q('INSERT INTO student_enrollments (student_id, session_id, class_id, arm_id, department_id) VALUES (?,?,?,?,?)
       ON DUPLICATE KEY UPDATE class_id = VALUES(class_id), arm_id = VALUES(arm_id), department_id = VALUES(department_id)', [$studentId, $sessionId, $classId, $armId ?: null, $deptId ?: null]);
}

/* ---------- Fees ---------- */
/** Outstanding fees according to the configured policy: selected_period | cumulative | none */
function fee_status($studentId, array $period)
{
    $policy = setting('fee_policy', 'selected_period');
    $out = ['policy' => $policy, 'total' => 0.0, 'paid' => 0.0, 'outstanding' => 0.0, 'lines' => []];
    if ($policy === 'none') { return $out; }
    $sql = 'SELECT fs.id, fs.name, fs.amount, fs.term, ses.year FROM fee_schedules fs
            JOIN academic_sessions ses ON ses.id = fs.session_id
            JOIN student_enrollments en ON en.session_id = fs.session_id AND en.student_id = ?
            WHERE fs.is_active = 1 AND (fs.class_id IS NULL OR fs.class_id = en.class_id) AND ';
    if ($policy === 'cumulative') {
        $sql .= '(ses.year < ? OR (ses.id = ? AND (fs.term IS NULL OR fs.term <= ?)))';
        $params = [$studentId, (int)$period['year'], (int)$period['session_id'], (int)$period['term']];
    } else {
        $sql .= 'ses.id = ? AND (fs.term IS NULL OR fs.term = ?)';
        $params = [$studentId, (int)$period['session_id'], (int)$period['term']];
    }
    $lines = rows($sql . ' ORDER BY ses.year, fs.term', $params);
    $paid = [];
    foreach (rows("SELECT schedule_id, SUM(amount) a FROM payments WHERE student_id = ? AND purpose = 'school_fee' AND status = 'success' AND schedule_id IS NOT NULL GROUP BY schedule_id", [$studentId]) as $r) {
        $paid[$r['schedule_id']] = (float)$r['a'];
    }
    foreach ($lines as $l) {
        $p = $paid[$l['id']] ?? 0.0; $o = max(0.0, (float)$l['amount'] - $p);
        $out['total'] += (float)$l['amount']; $out['paid'] += min($p, (float)$l['amount']); $out['outstanding'] += $o;
        $out['lines'][] = $l + ['paid' => $p, 'outstanding' => $o];
    }
    return $out;
}

/** Every active fee that applies to this student (via the class they were in each session), with paid and balance. */
function fee_ledger($studentId)
{
    $sched = rows('SELECT fs.*, ses.year FROM fee_schedules fs JOIN academic_sessions ses ON ses.id = fs.session_id
                   JOIN student_enrollments en ON en.session_id = fs.session_id AND en.student_id = ?
                   WHERE fs.is_active = 1 AND (fs.class_id IS NULL OR fs.class_id = en.class_id) ORDER BY ses.year DESC, fs.term', [$studentId]);
    $paid = [];
    foreach (rows("SELECT schedule_id, SUM(amount) a FROM payments WHERE student_id = ? AND purpose = 'school_fee' AND status = 'success' AND schedule_id IS NOT NULL GROUP BY schedule_id", [$studentId]) as $r) { $paid[$r['schedule_id']] = (float)$r['a']; }
    foreach ($sched as &$f) { $f['paid'] = $paid[$f['id']] ?? 0.0; $f['balance'] = max(0.0, (float)$f['amount'] - $f['paid']); }
    unset($f);
    return $sched;
}
function fee_applies($studentId, $scheduleId)
{
    return (int)val('SELECT COUNT(*) FROM fee_schedules fs JOIN student_enrollments en ON en.session_id = fs.session_id AND en.student_id = ?
                     WHERE fs.id = ? AND fs.is_active = 1 AND (fs.class_id IS NULL OR fs.class_id = en.class_id)', [$studentId, $scheduleId]) > 0;
}

/* ---------- Class teacher approval / visibility ---------- */
function release_mode() { return setting('release_mode', 'on_approval'); }   // on_approval | admin_release

/** The class approval covering a student (an arm-specific approval wins over a whole-class one). */
function class_approval($periodId, $classId, $armId)
{
    return row('SELECT * FROM class_result_approvals WHERE period_id = ? AND class_id = ? AND (arm_id = 0 OR arm_id = ?) ORDER BY arm_id DESC LIMIT 1', [(int)$periodId, (int)$classId, (int)$armId]);
}
/** Subject rows a student may see: handed in by the subject teacher AND the class has been approved by the class teacher. */
function visible_subject_rows($studentId, $periodId, array $enr)
{
    if (!class_approval($periodId, $enr['class_id'], $enr['arm_id'])) { return []; }
    return rows("SELECT r.id AS result_id, r.total, r.grade, rs.subject_id, sub.name, sub.code, rs.class_id
                 FROM results r JOIN result_submissions rs ON rs.id = r.submission_id JOIN subjects sub ON sub.id = rs.subject_id
                 WHERE r.student_id = ? AND rs.period_id = ? AND rs.class_id = ? AND rs.status IN ('submitted','approved') ORDER BY sub.name", [$studentId, $periodId, $enr['class_id']]);
}
/** The term before this one in the same session (null for Term 1). */
function previous_period(array $p)
{
    if ((int)$p['term'] <= 1) { return null; }
    return row('SELECT p.*, s.year, s.label FROM academic_periods p JOIN academic_sessions s ON s.id = p.session_id WHERE p.session_id = ? AND p.term = ? AND p.is_active = 1', [$p['session_id'], (int)$p['term'] - 1]);
}
function class_teacher_name($sessionId, $classId, $armId)
{
    return val('SELECT su.full_name FROM class_teachers ct JOIN teachers t ON t.id = ct.teacher_id JOIN staff_users su ON su.id = t.user_id
                WHERE ct.session_id = ? AND ct.class_id = ? AND (ct.arm_id = 0 OR ct.arm_id = ?) ORDER BY ct.arm_id DESC LIMIT 1', [$sessionId, $classId, (int)$armId]);
}

/* ---------- Result access gate (the ONLY place access decisions are made) ---------- */
function gate_result($state, $message, array $extra = []) { return ['state' => $state, 'message' => $message] + $extra; }

/**
 * States: invalid_term, invalid_session, not_configured, no_record, not_published, no_results,
 *         fees_outstanding, needs_code, allowed
 */
function result_gate(array $student, $year, $term)
{
    $year = (int)$year; $term = (int)$term;
    if (!in_array($term, [1, 2, 3], true)) { return gate_result('invalid_term', 'Please choose First, Second or Third Term.'); }
    if (!in_array($year, supported_years(), true)) { return gate_result('invalid_session', 'Please choose a session between 2022 and 2027.'); }
    $p = period_get($year, $term);
    if (!$p || !$p['is_active']) {
        return gate_result('not_configured', 'Results for ' . term_name($term) . ', ' . $year . ' are not available. This period has not been set up by the school.');
    }
    $enr = student_enrollment($student['id'], $p['session_id']);
    if (!$enr) { return gate_result('no_record', 'You have no academic record for the ' . $year . ' session. If you believe this is a mistake, please contact the school office.', ['period' => $p]); }
    if (release_mode() === 'admin_release' && !$p['results_published']) { return gate_result('not_published', 'Results for ' . period_label($p) . ' have not been released yet. Please check back later.', ['period' => $p, 'enrollment' => $enr]); }
    if (!class_approval($p['id'], $enr['class_id'], $enr['arm_id'])) { return gate_result('not_published', 'Your results for ' . period_label($p) . ' are not ready yet. They are released after your class teacher has compiled and approved them.', ['period' => $p, 'enrollment' => $enr]); }
    $n = count(visible_subject_rows($student['id'], $p['id'], $enr));
    if ($n === 0) { return gate_result('no_results', 'No published results were found for you in ' . period_label($p) . '.', ['period' => $p, 'enrollment' => $enr]); }
    $fees = fee_status($student['id'], $p);
    if ($fees['outstanding'] > 0.004) {
        return gate_result('fees_outstanding', 'You have an outstanding school fee balance of ' . naira($fees['outstanding']) . '. Please clear it to view this result.', ['period' => $p, 'enrollment' => $enr, 'fees' => $fees]);
    }
    $acc = row('SELECT * FROM result_access WHERE student_id = ? AND period_id = ?', [$student['id'], $p['id']]);
    if ($acc) { return gate_result('allowed', 'Access granted.', ['period' => $p, 'enrollment' => $enr, 'access' => $acc]); }
    return gate_result('needs_code', 'Enter a valid scratch code (or buy one) to unlock this result. You only need to do this once for this term.', ['period' => $p, 'enrollment' => $enr]);
}

/** Redeem a scratch code for (student, period). Single-use, transactional. Returns [ok, message]. */
function redeem_scratch_code(array $student, array $period, $raw)
{
    $sid = (int)$student['id'];
    $max = (int)setting('code_max_attempts', 5);
    if (throttle_count('code', (string)$sid, 30) >= $max) { return [false, 'Too many incorrect code attempts. Please wait 30 minutes before trying again.']; }
    $norm = normalize_code($raw);
    if (strlen($norm) < 8) { throttle_hit('code', (string)$sid); return [false, 'That scratch code is not valid. Check it and try again.']; }
    $hash = code_hash($norm);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Re-check inside the transaction: already unlocked => never consume another code.
        $acc = row('SELECT id FROM result_access WHERE student_id = ? AND period_id = ? FOR UPDATE', [$sid, $period['id']]);
        if ($acc) { $pdo->commit(); return [true, 'This result is already unlocked.']; }
        $c = row('SELECT * FROM scratch_codes WHERE code_hash = ? FOR UPDATE', [$hash]);
        $err = null;
        if (!$c) { $err = 'That scratch code is not valid. Check it and try again.'; }
        elseif ($c['status'] === 'revoked') { $err = 'This scratch code has been revoked. Please contact the school.'; }
        elseif ($c['status'] === 'redeemed') { $err = 'This scratch code has already been used.'; }
        elseif ($c['expires_at'] && strtotime($c['expires_at']) < time()) { $err = 'This scratch code has expired.'; }
        elseif ($c['bound_student_id'] && (int)$c['bound_student_id'] !== $sid) { $err = 'That scratch code is not valid. Check it and try again.'; }
        elseif ($c['bound_period_id'] && (int)$c['bound_period_id'] !== (int)$period['id']) { $err = 'This scratch code was issued for a different term and cannot unlock this result.'; }
        if ($err) { $pdo->rollBack(); throttle_hit('code', (string)$sid); audit('code.redeem_failed', 'student', $sid, $period['id']); return [false, $err]; }
        q("UPDATE scratch_codes SET status = 'redeemed', redeemed_by = ?, redeemed_at = NOW(), redeemed_period_id = ? WHERE id = ? AND status = 'unused'", [$sid, $period['id'], $c['id']]);
        q("INSERT INTO result_access (student_id, period_id, scratch_code_id, method) VALUES (?,?,?, 'scratch')", [$sid, $period['id'], $c['id']]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('redeem failed: ' . $e->getMessage());
        return [false, 'We could not process your code right now. Please try again.'];
    }
    throttle_clear('code', (string)$sid);
    audit('code.redeemed', 'result_access', $period['id'], ['student' => $sid]);
    return [true, 'Code accepted. Your result is now unlocked.'];
}

/* ---------- Grades & scores ---------- */
function active_components() { return rows('SELECT * FROM assessment_components WHERE is_active = 1 ORDER BY sort_order, id'); }
function grade_for($total)
{
    if ($total === null) { return null; }
    $t = round((float)$total);
    foreach (rows('SELECT * FROM grading_scales ORDER BY min_score DESC') as $g) {
        if ($t >= (float)$g['min_score'] && $t <= (float)$g['max_score']) { return $g['grade']; }
    }
    return null;
}
function recalc_result($resultId)
{
    $comps = active_components();
    $scores = [];
    foreach (rows('SELECT component_id, score FROM result_scores WHERE result_id = ?', [$resultId]) as $r) { $scores[$r['component_id']] = $r['score']; }
    $total = 0.0; $complete = count($comps) > 0;
    foreach ($comps as $c) {
        if (!isset($scores[$c['id']]) || $scores[$c['id']] === null) { $complete = false; break; }
        $total += (float)$scores[$c['id']];
    }
    $t = $complete ? $total : null;
    q('UPDATE results SET total = ?, grade = ? WHERE id = ?', [$t === null ? null : number_format($t, 2, '.', ''), grade_for($t), $resultId]);
}
/**
 * Insert/update one student's scores for a submission. $scores = [component_id => float|null].
 * Writes score history for every change. Returns number of changed cells.
 */
function save_student_scores($submissionId, $studentId, array $scores, $actorStaffId, $reason)
{
    $res = row('SELECT id FROM results WHERE submission_id = ? AND student_id = ?', [$submissionId, $studentId]);
    if (!$res) { q('INSERT INTO results (submission_id, student_id) VALUES (?, ?)', [$submissionId, $studentId]); $rid = insert_id(); }
    else { $rid = (int)$res['id']; }
    $old = [];
    foreach (rows('SELECT component_id, score FROM result_scores WHERE result_id = ?', [$rid]) as $r) { $old[$r['component_id']] = $r['score']; }
    $changed = 0;
    foreach ($scores as $cid => $new) {
        $o = $old[$cid] ?? null;
        $same = ($o === null && $new === null) || ($o !== null && $new !== null && abs((float)$o - (float)$new) < 0.001);
        if ($same) { continue; }
        q('INSERT INTO result_score_history (result_id, component_id, old_score, new_score, changed_by, reason) VALUES (?,?,?,?,?,?)',
          [$rid, $cid, $o, $new === null ? null : number_format($new, 2, '.', ''), $actorStaffId, substr($reason, 0, 255)]);
        q('INSERT INTO result_scores (result_id, component_id, score) VALUES (?,?,?) ON DUPLICATE KEY UPDATE score = VALUES(score)',
          [$rid, $cid, $new === null ? null : number_format($new, 2, '.', '')]);
        $changed++;
    }
    recalc_result($rid);
    return $changed;
}
/** Parse a raw score string against a component. Returns [ok, value|null, error]. Empty => null. */
function parse_score($raw, array $comp)
{
    $raw = trim((string)$raw);
    if ($raw === '') { return [true, null, null]; }
    if (!is_numeric($raw)) { return [false, null, $comp['name'] . ' must be a number.']; }
    $v = round((float)$raw, 2);
    if ($v < 0) { return [false, null, $comp['name'] . ' cannot be negative.']; }
    if ($v > (float)$comp['max_score']) { return [false, null, $comp['name'] . ' cannot exceed ' . (float)$comp['max_score'] . '.']; }
    return [true, $v, null];
}

/* ---------- Report data ---------- */
function result_report($studentId, array $period, array $enr)
{
    $subjects = visible_subject_rows($studentId, $period['id'], $enr);
    $scores = [];
    if ($subjects) {
        $ids = array_map('intval', array_column($subjects, 'result_id'));
        foreach (rows('SELECT result_id, component_id, score FROM result_scores WHERE result_id IN (' . implode(',', $ids) . ')') as $r) { $scores[$r['result_id']][$r['component_id']] = $r['score']; }
    }
    $comps = rows('SELECT * FROM assessment_components WHERE is_active = 1 OR id IN (SELECT DISTINCT component_id FROM result_scores) ORDER BY sort_order, id');
    $grades = rows('SELECT * FROM grading_scales ORDER BY min_score DESC');
    $remarkOf = []; foreach ($grades as $g) { $remarkOf[$g['grade']] = $g['remark']; }

    // previous term (blank for Term 1)
    $prev = previous_period($period); $prevMap = []; $prevAvg = null;
    if ($prev) {
        $pe = student_enrollment($studentId, $prev['session_id']);
        if ($pe) { foreach (visible_subject_rows($studentId, $prev['id'], $pe) as $pr) { if ($pr['total'] !== null) { $prevMap[$pr['subject_id']] = (float)$pr['total']; } } }
        if ($prevMap) { $prevAvg = array_sum($prevMap) / count($prevMap); }
    }
    $sum = 0; $n = 0;
    foreach ($subjects as &$sj) {
        $sj['prev'] = $prevMap[$sj['subject_id']] ?? null;
        $sj['cum'] = ($sj['prev'] !== null && $sj['total'] !== null) ? ($sj['prev'] + (float)$sj['total']) / 2 : null;   // (previous + current) / 2
        $sj['remark'] = $remarkOf[$sj['grade']] ?? '';
        if ($sj['total'] !== null) { $sum += (float)$sj['total']; $n++; }
    }
    unset($sj);
    $avg = $n ? $sum / $n : null;
    $cumAvg = ($prevAvg !== null && $avg !== null) ? ($prevAvg + $avg) / 2 : null;

    // position among the students the class approval covers (whole class, or the same arm)
    $ap = class_approval($period['id'], $enr['class_id'], $enr['arm_id']); $scopeArm = $ap ? (int)$ap['arm_id'] : 0;
    $ranked = rows("SELECT r.student_id, AVG(r.total) av FROM results r JOIN result_submissions rs ON rs.id = r.submission_id
                    JOIN student_enrollments en ON en.student_id = r.student_id AND en.session_id = ? AND en.class_id = rs.class_id
                    WHERE rs.period_id = ? AND rs.class_id = ? AND rs.status IN ('submitted','approved') AND r.total IS NOT NULL AND (? = 0 OR IFNULL(en.arm_id, 0) = ?)
                    GROUP BY r.student_id ORDER BY av DESC", [$period['session_id'], $period['id'], $enr['class_id'], $scopeArm, $scopeArm]);
    $classSize = count($ranked); $position = null;
    if ($classSize >= 2) {
        $rank = 0; $i = 0; $pv = null;
        foreach ($ranked as $r) { $i++; if ($pv === null || abs($r['av'] - $pv) > 0.0001) { $rank = $i; } $pv = $r['av']; if ((int)$r['student_id'] === (int)$studentId) { $position = $rank; break; } }
    }
    $card = row('SELECT * FROM report_cards WHERE student_id = ? AND period_id = ?', [$studentId, $period['id']]);
    return ['subjects' => $subjects, 'scores' => $scores, 'components' => $comps, 'grades' => $grades, 'total' => $sum, 'average' => $avg,
            'prev_period' => $prev, 'prev_avg' => $prevAvg, 'cum_avg' => $cumAvg, 'has_prev' => (bool)$prevMap,
            'position' => $position, 'class_size' => $classSize, 'card' => $card,
            'class_teacher' => class_teacher_name($period['session_id'], $enr['class_id'], $enr['arm_id'])];
}
function ordinal($n) { $s = ['th', 'st', 'nd', 'rd']; $v = $n % 100; return $n . ($s[($v - 20) % 10] ?? $s[$v] ?? $s[0]); }
