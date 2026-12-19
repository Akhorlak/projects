<?php
/** Class-teacher compilation: students in the teacher's group, completeness checks, totals. */
function compile_group_students(array $ct)
{
    return rows("SELECT s.id, s.admission_no, s.first_name, s.last_name, e.department_id, e.arm_id, e.class_id, e.session_id
                 FROM student_enrollments e JOIN students s ON s.id = e.student_id
                 WHERE e.session_id = ? AND e.class_id = ? AND s.status = 'active' AND (? = 0 OR e.arm_id = ?)
                 ORDER BY s.last_name, s.first_name", [$ct['session_id'], $ct['class_id'], (int)$ct['arm_id'], (int)$ct['arm_id']]);
}

/**
 * Everything a class teacher needs before approving. 'ready' is true only when every subject any student
 * in the group offers has been SUBMITTED by its subject teacher and every student has a mark in each subject.
 */
function compile_status(array $ct, array $period)
{
    $students = compile_group_students($ct);
    $out = ['students' => $students, 'subjects' => [], 'problems' => [], 'totals' => [], 'ready' => false,
            'approved' => row('SELECT * FROM class_result_approvals WHERE period_id = ? AND class_id = ? AND arm_id = ?', [$period['id'], $ct['class_id'], (int)$ct['arm_id']])];
    if (!$students) { $out['problems'][] = 'There are no active students enrolled in this class/arm for the session.'; return $out; }

    $offered = []; $subjects = [];
    foreach ($students as $st) {
        foreach (student_subjects($st['id'], $ct['session_id'], $ct['class_id'], $st['department_id']) as $sb) { $offered[$st['id']][$sb['id']] = true; $subjects[$sb['id']] = $sb; }
    }
    if (!$subjects) { $out['problems'][] = 'No subjects are configured for this class/department.'; return $out; }
    uasort($subjects, function ($a, $b) { return strcmp($a['name'], $b['name']); });

    $subs = []; foreach (rows('SELECT id, subject_id, status FROM result_submissions WHERE period_id = ? AND class_id = ?', [$period['id'], $ct['class_id']]) as $r) { $subs[$r['subject_id']] = $r; }
    $teach = []; foreach (rows('SELECT ta.subject_id, su.full_name FROM teacher_assignments ta JOIN teachers t ON t.id = ta.teacher_id JOIN staff_users su ON su.id = t.user_id WHERE ta.period_id = ? AND ta.class_id = ?', [$period['id'], $ct['class_id']]) as $r) { $teach[$r['subject_id']] = $r['full_name']; }

    $okSubject = [];
    foreach ($subjects as $sid => $sb) {
        $stt = $subs[$sid]['status'] ?? null; $ok = in_array($stt, ['submitted', 'approved'], true);
        $out['subjects'][] = ['subject' => $sb, 'status' => $stt ?: 'not started', 'teacher' => $teach[$sid] ?? null, 'submission_id' => $subs[$sid]['id'] ?? null, 'ok' => $ok];
        if ($ok) { $okSubject[$sid] = true; }
        else { $out['problems'][] = $sb['name'] . ': ' . (isset($teach[$sid]) ? 'not yet submitted by ' . $teach[$sid] : 'no teacher assigned or nothing submitted') . ' (' . ($stt ?: 'not started') . ')'; }
    }
    $tot = [];
    foreach (rows("SELECT r.student_id, rs.subject_id, r.total FROM results r JOIN result_submissions rs ON rs.id = r.submission_id WHERE rs.period_id = ? AND rs.class_id = ? AND rs.status IN ('submitted','approved')", [$period['id'], $ct['class_id']]) as $r) {
        $tot[$r['student_id']][$r['subject_id']] = $r['total'];
    }
    $missing = 0;
    foreach ($students as $st) {
        $sum = 0.0; $n = 0;
        foreach (array_keys($offered[$st['id']] ?? []) as $sid) {
            if (!isset($okSubject[$sid])) { continue; }                      // already reported at subject level
            $v = $tot[$st['id']][$sid] ?? null;
            if ($v === null) { $missing++; if ($missing <= 15) { $out['problems'][] = $st['admission_no'] . ' ' . $st['last_name'] . ': no mark for ' . $subjects[$sid]['name']; } }
            else { $sum += (float)$v; $n++; }
        }
        $out['totals'][$st['id']] = ['sum' => $sum, 'n' => $n, 'avg' => $n ? $sum / $n : null];
    }
    if ($missing > 15) { $out['problems'][] = '…and ' . ($missing - 15) . ' more missing mark(s).'; }
    // positions within the group by average
    $order = $out['totals']; uasort($order, function ($a, $b) { return ($b['avg'] ?? -1) <=> ($a['avg'] ?? -1); });
    $rank = 0; $i = 0; $pv = null;
    foreach ($order as $sid => $t) { $i++; if ($pv === null || abs(($t['avg'] ?? -1) - $pv) > 0.0001) { $rank = $i; } $pv = $t['avg'] ?? -1; $out['totals'][$sid]['pos'] = $t['avg'] === null ? null : $rank; }
    $out['ready'] = empty($out['problems']);
    return $out;
}
