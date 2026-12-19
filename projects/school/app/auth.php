<?php
const ROLE_LABELS = ['super_admin' => 'Super Administrator', 'school_admin' => 'School Administrator', 'bursar' => 'Bursar / Finance Officer',
                     'academic' => 'Academic / Examination Officer', 'teacher' => 'Teacher'];
function role_perms($role)
{
    $all = ['students.view','students.manage','academics.manage','assignments.manage','results.review','results.publish','grading.manage',
            'fees.manage','scratch.manage','content.manage','teachers.manage','users.manage','settings.manage','audit.view'];
    switch ($role) {
        case 'super_admin': return $all;
        case 'school_admin': return array_values(array_diff($all, ['users.manage']));
        case 'bursar': return ['students.view', 'fees.manage', 'scratch.manage'];
        case 'academic': return ['students.view', 'academics.manage', 'assignments.manage', 'results.review', 'results.publish', 'grading.manage'];
        case 'teacher': return ['teacher.entry'];
    }
    return [];
}

/* ================= STUDENTS ================= */
function current_student()
{
    static $cache = false;
    if ($cache !== false) { return $cache; }
    $cache = null;
    if (!empty($_SESSION['student_id'])) {
        $s = row('SELECT s.*, c.name AS class_name, a.name AS arm_name FROM students s
                  LEFT JOIN classes c ON c.id = s.class_id LEFT JOIN class_arms a ON a.id = s.arm_id WHERE s.id = ?', [(int)$_SESSION['student_id']]);
        if ($s && $s['status'] === 'active') { $cache = $s; }
        else { unset($_SESSION['student_id']); }
    }
    return $cache;
}
function require_student($allowForced = false)
{
    $s = current_student();
    if (!$s) { flash('warning', 'Please sign in to continue.'); redirect('portal/index.php'); }
    if ($s['must_change_password'] && !$allowForced) { flash('warning', 'For your security, please set a new password before continuing.'); redirect('portal/settings.php?force=1'); }
    return $s;
}
function student_login($admission, $password)
{
    $generic = 'Incorrect admission number or password.';
    $ident = strtolower($admission);
    $max = (int)setting('login_max_attempts', 5);
    if ($ident === '' || throttle_count('login_student', $ident, 15) >= $max || throttle_ip_count('login_student', 15) >= $max * 4) {
        return [false, 'Too many sign-in attempts. Please wait 15 minutes and try again.'];
    }
    $s = row('SELECT * FROM students WHERE admission_no = ?', [$admission]);
    $ok = password_verify($password, $s ? $s['password_hash'] : '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG'); // constant-ish timing
    if (!$s || !$ok) { throttle_hit('login_student', $ident); return [false, $generic]; }
    if ($s['status'] !== 'active') { return [false, 'This account is not active. Please contact the school office.']; }
    throttle_clear('login_student', $ident);
    if (password_needs_rehash($s['password_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE students SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $s['id']]);
    }
    session_regenerate_id(true);
    $_SESSION['student_id'] = (int)$s['id'];
    unset($_SESSION['staff_id']);
    q('UPDATE students SET last_login_at = NOW() WHERE id = ?', [$s['id']]);
    audit('student.login', 'student', $s['id']);
    return [true, null];
}
function logout_all()
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/* ================= STAFF ================= */
function current_staff()
{
    static $cache = false;
    if ($cache !== false) { return $cache; }
    $cache = null;
    if (!empty($_SESSION['staff_id'])) {
        $u = row('SELECT * FROM staff_users WHERE id = ?', [(int)$_SESSION['staff_id']]);
        if ($u && $u['is_active']) { $cache = $u; } else { unset($_SESSION['staff_id']); }
    }
    return $cache;
}
function can($perm)
{
    $u = current_staff();
    return $u && in_array($perm, role_perms($u['role']), true);
}
function require_staff($perm = null)
{
    $u = current_staff();
    if (!$u) { flash('warning', 'Please sign in to continue.'); redirect('admin/login.php'); }
    if ($u['must_change_password'] && basename($_SERVER['SCRIPT_NAME']) !== 'account.php') {
        flash('warning', 'Please set a new password before continuing.'); redirect('admin/account.php');
    }
    if ($perm !== null && !can($perm)) {
        http_response_code(403);
        panel_open('staff', 'Access denied', '');
        echo '<div class="empty"><i class="fas fa-lock"></i><h3>Insufficient permissions</h3><p>Your role (' . e(ROLE_LABELS[$u['role']]) . ') cannot access this page.</p></div>';
        panel_close();
        exit;
    }
    return $u;
}
function staff_login($login, $password)
{
    $ident = strtolower($login); $max = (int)setting('login_max_attempts', 5);
    if ($ident === '' || throttle_count('login_staff', $ident, 15) >= $max || throttle_ip_count('login_staff', 15) >= $max * 4) {
        return [false, 'Too many sign-in attempts. Please wait 15 minutes and try again.'];
    }
    $u = row('SELECT * FROM staff_users WHERE username = ? OR email = ?', [$login, $login]);
    $ok = password_verify($password, $u ? $u['password_hash'] : '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
    if (!$u || !$ok || !$u['is_active']) { throttle_hit('login_staff', $ident); return [false, 'Incorrect username or password.']; }
    throttle_clear('login_staff', $ident);
    session_regenerate_id(true);
    $_SESSION['staff_id'] = (int)$u['id'];
    unset($_SESSION['student_id']);
    q('UPDATE staff_users SET last_login_at = NOW() WHERE id = ?', [$u['id']]);
    audit('staff.login', 'staff_user', $u['id']);
    return [true, $u];
}
function current_teacher()
{
    $u = current_staff();
    return $u ? row('SELECT * FROM teachers WHERE user_id = ?', [$u['id']]) : null;
}
