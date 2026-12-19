<?php
/** Generates the next free admission number: PREFIX/YEAR/0001 (prefix editable in Settings). */
function next_admission_no()
{
    $prefix = preg_replace('~[^A-Za-z0-9]~', '', (string)setting('admission_prefix', 'GHC')) ?: 'GHC';
    $base = $prefix . '/' . date('Y') . '/';
    $max = (int)val("SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(admission_no, '/', -1) AS UNSIGNED)), 0) FROM students WHERE admission_no LIKE ?", [$base . '%']);
    do { $max++; $no = $base . str_pad((string)$max, 4, '0', STR_PAD_LEFT); } while (val('SELECT COUNT(*) FROM students WHERE admission_no = ?', [$no]) > 0);
    return $no;
}
/** Validates student form data. Returns [errors[], clean[]] */
function validate_student(array $in, $ignoreId = 0)
{
    $err = []; $c = [];
    foreach (['first_name' => 'First name', 'last_name' => 'Last name'] as $k => $l) { $c[$k] = trim($in[$k] ?? ''); if ($c[$k] === '' || mb_strlen($c[$k]) > 80) { $err[] = "$l is required (max 80 characters)."; } }
    $c['middle_name'] = trim($in['middle_name'] ?? '') ?: null;
    $c['gender'] = in_array($in['gender'] ?? '', ['male', 'female'], true) ? $in['gender'] : null;
    $dob = trim($in['date_of_birth'] ?? ''); $c['date_of_birth'] = null;
    if ($dob !== '') { $d = DateTime::createFromFormat('Y-m-d', $dob); if (!$d || $d->format('Y-m-d') !== $dob || $dob > date('Y-m-d')) { $err[] = 'Date of birth is invalid.'; } else { $c['date_of_birth'] = $dob; } }
    $ad = trim($in['admission_date'] ?? ''); $c['admission_date'] = null;
    if ($ad !== '') { $d = DateTime::createFromFormat('Y-m-d', $ad); if (!$d || $d->format('Y-m-d') !== $ad) { $err[] = 'Admission date is invalid.'; } else { $c['admission_date'] = $ad; } }
    foreach (['email', 'guardian_email'] as $k) { $c[$k] = trim($in[$k] ?? '') ?: null; if ($c[$k] && !filter_var($c[$k], FILTER_VALIDATE_EMAIL)) { $err[] = ucfirst(str_replace('_', ' ', $k)) . ' is not a valid email.'; } }
    foreach (['phone', 'guardian_phone'] as $k) { $c[$k] = trim($in[$k] ?? '') ?: null; if ($c[$k] && !preg_match('/^\+?[0-9 ()-]{7,20}$/', $c[$k])) { $err[] = ucfirst(str_replace('_', ' ', $k)) . ' is not valid.'; } }
    $c['guardian_name'] = trim($in['guardian_name'] ?? '') ?: null; $c['address'] = trim($in['address'] ?? '') ?: null;
    $c['class_id'] = (int)($in['class_id'] ?? 0) ?: null; $c['arm_id'] = (int)($in['arm_id'] ?? 0) ?: null;
    if ($c['class_id'] && !val('SELECT COUNT(*) FROM classes WHERE id = ? AND is_active = 1', [$c['class_id']])) { $err[] = 'Selected class is not available.'; }
    if ($c['arm_id'] && !val('SELECT COUNT(*) FROM class_arms WHERE id = ? AND class_id = ? AND is_active = 1', [$c['arm_id'], (int)$c['class_id']])) { $err[] = 'Selected arm does not belong to the selected class.'; }
    $c['department_id'] = (int)($in['department_id'] ?? 0) ?: null;
    if ($c['department_id'] && !val('SELECT COUNT(*) FROM departments WHERE id = ? AND is_active = 1', [$c['department_id']])) { $err[] = 'Selected department is not available.'; }
    $st = $in['status'] ?? 'active'; $c['status'] = in_array($st, ['active', 'inactive', 'archived'], true) ? $st : 'active';
    return [$err, $c];
}

/**
 * Subjects ONE student offers in a session: the class's core subjects + subjects for the student's
 * department, minus any subject specifically removed for that student.
 */
function student_subjects($studentId, $sessionId, $classId, $deptId)
{
    return rows('SELECT DISTINCT sb.id, sb.name, sb.code FROM class_subjects cs JOIN subjects sb ON sb.id = cs.subject_id
        WHERE cs.class_id = ? AND sb.is_active = 1 AND (cs.department_id IS NULL OR cs.department_id = ?)
        AND NOT EXISTS (SELECT 1 FROM student_subject_exclusions x WHERE x.student_id = ? AND x.session_id = ? AND x.subject_id = cs.subject_id)
        ORDER BY sb.name', [$classId, (int)$deptId, $studentId, $sessionId]);
}
/** Active students who actually take a subject in a class/session (this is the teacher's roster). */
function subject_roster($sessionId, $classId, $subjectId, $cols = 's.id, s.admission_no, s.first_name, s.last_name')
{
    return rows("SELECT $cols FROM student_enrollments e JOIN students s ON s.id = e.student_id
        WHERE e.session_id = ? AND e.class_id = ? AND s.status = 'active'
        AND EXISTS (SELECT 1 FROM class_subjects cs WHERE cs.class_id = e.class_id AND cs.subject_id = ? AND (cs.department_id IS NULL OR cs.department_id = e.department_id))
        AND NOT EXISTS (SELECT 1 FROM student_subject_exclusions x WHERE x.student_id = e.student_id AND x.session_id = e.session_id AND x.subject_id = ?)
        ORDER BY s.last_name, s.first_name", [$sessionId, $classId, $subjectId, $subjectId]);
}
/** SQL fragment (needs aliases e = student_enrollments, s = students) restricting to students who take subject column $subjCol. */
function takes_subject_sql($subjCol, $classCol = 'e.class_id')
{
    return " AND EXISTS (SELECT 1 FROM class_subjects cs9 WHERE cs9.class_id = $classCol AND cs9.subject_id = $subjCol AND (cs9.department_id IS NULL OR cs9.department_id = e.department_id))
             AND NOT EXISTS (SELECT 1 FROM student_subject_exclusions x9 WHERE x9.student_id = e.student_id AND x9.session_id = e.session_id AND x9.subject_id = $subjCol)";
}
function opt_departments($activeOnly = true) { $o = []; foreach (rows('SELECT id, name FROM departments ' . ($activeOnly ? 'WHERE is_active = 1 ' : '') . 'ORDER BY name') as $r) { $o[$r['id']] = $r['name']; } return $o; }
