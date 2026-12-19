<?php
require __DIR__ . '/../app/bootstrap.php';
$u = require_staff('teachers.manage');
$shown = null;
if (post_ok()) {
    $a = inp('action');
    if ($a === 'create') {
        $name = inp('full_name'); $un = inp('username'); $em = inp('email'); $no = inp('staff_no'); $ph = inp('phone'); $err = [];
        if ($name === '') { $err[] = 'Name is required.'; }
        if (!preg_match('/^[A-Za-z0-9._-]{3,40}$/', $un)) { $err[] = 'Username must be 3-40 letters/numbers/._-'; }
        if (!filter_var($em, FILTER_VALIDATE_EMAIL)) { $err[] = 'Enter a valid email.'; }
        if (val('SELECT COUNT(*) FROM staff_users WHERE username = ? OR email = ?', [$un, $em])) { $err[] = 'Username or email already in use.'; }
        if ($err) { foreach ($err as $x) { flash('error', $x); } }
        else {
            $pw = random_password(); $pdo = db(); $pdo->beginTransaction();
            q("INSERT INTO staff_users (username, email, full_name, password_hash, role, must_change_password) VALUES (?,?,?,?, 'teacher', 1)", [$un, $em, $name, password_hash($pw, PASSWORD_DEFAULT)]);
            $uid = insert_id(); q('INSERT INTO teachers (user_id, staff_no, phone) VALUES (?,?,?)', [$uid, $no ?: null, $ph ?: null]); $pdo->commit();
            audit('teacher.created', 'staff_user', $uid, $un); $shown = ['t' => 'Teacher account created', 'v' => "$un / $pw"];
        }
    } elseif ($a === 'toggle') {
        $tid = inp_int('teacher_id'); $t = row('SELECT user_id FROM teachers WHERE id = ?', [$tid]);
        if ($t) { q('UPDATE staff_users SET is_active = 1 - is_active WHERE id = ?', [$t['user_id']]); audit('teacher.toggled', 'teacher', $tid); flash('success', 'Updated.'); redirect('admin/teachers.php'); }
    } elseif ($a === 'reset') {
        $t = row('SELECT t.user_id, su.username FROM teachers t JOIN staff_users su ON su.id = t.user_id WHERE t.id = ?', [inp_int('teacher_id')]);
        if ($t) { $pw = random_password(); q('UPDATE staff_users SET password_hash = ?, must_change_password = 1 WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $t['user_id']]); audit('teacher.password_reset', 'staff_user', $t['user_id']); $shown = ['t' => 'Password reset', 'v' => $t['username'] . ' / ' . $pw]; }
    } elseif ($a === 'assign') {
        $tid = inp_int('teacher_id'); $cid = inp_int('class_id'); $sid = inp_int('subject_id'); $pid = inp_int('period_id');
        if (!val('SELECT COUNT(*) FROM teachers WHERE id = ?', [$tid]) || !val('SELECT COUNT(*) FROM academic_periods WHERE id = ? AND is_active = 1', [$pid])) { flash('error', 'Choose a valid teacher and an active term.'); }
        elseif (!val('SELECT COUNT(*) FROM class_subjects WHERE class_id = ? AND subject_id = ?', [$cid, $sid])) { flash('error', 'That subject is not assigned to that class (see Subjects).'); }
        elseif (val('SELECT COUNT(*) FROM teacher_assignments WHERE class_id = ? AND subject_id = ? AND period_id = ?', [$cid, $sid, $pid])) { flash('error', 'That class/subject/term already has a teacher assigned.'); }
        else { q('INSERT INTO teacher_assignments (teacher_id, class_id, subject_id, period_id) VALUES (?,?,?,?)', [$tid, $cid, $sid, $pid]); audit('assignment.created', 'assignment', insert_id()); flash('success', 'Teacher assigned.'); }
    } elseif ($a === 'unassign') {
        $aid = inp_int('assignment_id'); $as = row('SELECT * FROM teacher_assignments WHERE id = ?', [$aid]);
        if ($as && val('SELECT COUNT(*) FROM result_submissions WHERE class_id = ? AND subject_id = ? AND period_id = ?', [$as['class_id'], $as['subject_id'], $as['period_id']])) { flash('error', 'Marks already exist for this assignment; it cannot be removed.'); }
        elseif ($as) { q('DELETE FROM teacher_links WHERE assignment_id = ?', [$aid]); q('DELETE FROM teacher_assignments WHERE id = ?', [$aid]); audit('assignment.removed', 'assignment', $aid); flash('success', 'Assignment removed.'); }
    } elseif ($a === 'link') {
        $aid = inp_int('assignment_id'); $as = row('SELECT * FROM teacher_assignments WHERE id = ?', [$aid]);
        if ($as) {
            $raw = bin2hex(random_bytes(24)); $hrs = max(1, (int)setting('teacher_link_hours', 72));
            q('INSERT INTO teacher_links (token_hash, assignment_id, teacher_id, expires_at, created_by) VALUES (?,?,?, NOW() + INTERVAL ' . $hrs . ' HOUR, ?)', [hash('sha256', $raw), $aid, $as['teacher_id'], $u['id']]);
            audit('teacher_link.created', 'assignment', $aid); $shown = ['t' => "Secure link (valid $hrs hours; the teacher must still sign in)", 'v' => app_url('teacher/entry.php?t=' . $raw)];
        }
    } elseif ($a === 'ct_assign') {
        $tid = inp_int('teacher_id'); $ses = inp_int('session_id'); $cid = inp_int('class_id'); $arm = inp_int('arm_id');
        if (!val('SELECT COUNT(*) FROM teachers WHERE id = ?', [$tid]) || !val('SELECT COUNT(*) FROM academic_sessions WHERE id = ?', [$ses]) || !val('SELECT COUNT(*) FROM classes WHERE id = ?', [$cid])) { flash('error', 'Choose a teacher, session and class.'); }
        elseif ($arm && !val('SELECT COUNT(*) FROM class_arms WHERE id = ? AND class_id = ?', [$arm, $cid])) { flash('error', 'That arm does not belong to the class.'); }
        elseif (val('SELECT COUNT(*) FROM class_teachers WHERE session_id = ? AND class_id = ? AND (arm_id = 0 OR ? = 0 OR arm_id = ?)', [$ses, $cid, $arm, $arm])) { flash('error', 'A class teacher already covers that class/arm (whole-class and per-arm teachers cannot overlap).'); }
        else { q('INSERT INTO class_teachers (teacher_id, session_id, class_id, arm_id) VALUES (?,?,?,?)', [$tid, $ses, $cid, $arm]); audit('class_teacher.assigned', 'class', $cid, "teacher=$tid session=$ses arm=$arm"); flash('success', 'Class teacher assigned.'); }
    } elseif ($a === 'ct_remove') {
        $ct = row('SELECT * FROM class_teachers WHERE id = ?', [inp_int('id')]);
        if ($ct && val('SELECT COUNT(*) FROM class_result_approvals ca JOIN academic_periods p ON p.id = ca.period_id WHERE p.session_id = ? AND ca.class_id = ? AND (ca.arm_id = ? OR ? = 0)', [$ct['session_id'], $ct['class_id'], $ct['arm_id'], $ct['arm_id']])) { flash('error', 'Results were already approved under this class teacher; reopen them first or keep the assignment.'); }
        elseif ($ct) { q('DELETE FROM class_teachers WHERE id = ?', [$ct['id']]); audit('class_teacher.removed', 'class', $ct['class_id']); flash('success', 'Removed.'); }
        redirect('admin/teachers.php');
    } elseif ($a === 'revoke') { q('UPDATE teacher_links SET revoked_at = NOW() WHERE id = ? AND revoked_at IS NULL', [inp_int('link_id')]); audit('teacher_link.revoked', 'teacher_link', inp_int('link_id')); flash('success', 'Link revoked.'); redirect('admin/teachers.php'); }
}
$teachers = rows('SELECT t.*, su.full_name, su.username, su.email, su.is_active, su.last_login_at FROM teachers t JOIN staff_users su ON su.id = t.user_id ORDER BY su.full_name');
$assign = rows("SELECT ta.id, su.full_name, c.name cn, sb.name sn, p.term, ses.year, rs.status,
    (SELECT COUNT(*) FROM teacher_links tl WHERE tl.assignment_id = ta.id AND tl.revoked_at IS NULL AND tl.expires_at > NOW()) live_links
    FROM teacher_assignments ta JOIN teachers t ON t.id = ta.teacher_id JOIN staff_users su ON su.id = t.user_id JOIN classes c ON c.id = ta.class_id JOIN subjects sb ON sb.id = ta.subject_id
    JOIN academic_periods p ON p.id = ta.period_id JOIN academic_sessions ses ON ses.id = p.session_id
    LEFT JOIN result_submissions rs ON rs.period_id = ta.period_id AND rs.class_id = ta.class_id AND rs.subject_id = ta.subject_id
    ORDER BY ses.year DESC, p.term, c.name, sb.name LIMIT 300");
$cts = rows('SELECT ct.*, su.full_name, c.name cn, a.name an, ses.year FROM class_teachers ct JOIN teachers t ON t.id = ct.teacher_id JOIN staff_users su ON su.id = t.user_id JOIN classes c ON c.id = ct.class_id LEFT JOIN class_arms a ON a.id = ct.arm_id JOIN academic_sessions ses ON ses.id = ct.session_id ORDER BY ses.year DESC, c.name, a.name');
$armOpts = []; foreach (rows('SELECT a.id, a.name, c.name cn FROM class_arms a JOIN classes c ON c.id = a.class_id WHERE a.is_active = 1 ORDER BY c.name, a.name') as $ar) { $armOpts[$ar['id']] = $ar['cn'] . ' ' . $ar['name']; }
$links = rows('SELECT tl.*, su.full_name FROM teacher_links tl JOIN teachers t ON t.id = tl.teacher_id JOIN staff_users su ON su.id = t.user_id ORDER BY tl.id DESC LIMIT 25');
panel_open('staff', 'Teachers & Links', 'teachers');
if ($shown): ?><div class="card"><h3><?= e($shown['t']) ?></h3><p>Shown once. Copy it now.</p><div class="codebox" style="font-size:15px;word-break:break-all;letter-spacing:0"><?= e($shown['v']) ?></div></div><?php endif; ?>
<div class="page-head"><div><h1>Teachers, Assignments &amp; Links</h1></div></div>
<div class="grid g2"><div class="card"><h3>Add teacher</h3><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="create"><div class="form-grid">
<?php f_input('Full name', 'full_name', '', 'text', 'required'); f_input('Username', 'username', '', 'text', 'required'); f_input('Email', 'email', '', 'email', 'required'); f_input('Staff number', 'staff_no'); f_input('Phone', 'phone', '', 'tel'); ?></div><button class="btn btn-gold">Create account</button></form></div>
<div class="card"><h3>Assign teacher to class &amp; subject</h3><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="assign"><div class="form-grid">
<?php f_select('Teacher', 'teacher_id', opt_teachers(), '', 'required', '—'); f_select('Term', 'period_id', opt_periods(), '', 'required', '—'); f_select('Class', 'class_id', opt_classes(), '', 'required', '—'); f_select('Subject', 'subject_id', opt_subjects(), '', 'required', '—'); ?></div><button class="btn btn-gold">Assign</button></form></div></div>
<div class="card"><h3>Class teachers <small class="locked">(compile attendance &amp; remarks, then give final approval)</small></h3>
<form method="post" class="filters"><?= csrf_field() ?><input type="hidden" name="action" value="ct_assign"><?php f_select('Teacher', 'teacher_id', opt_teachers(), '', 'required', '—'); f_select('Session', 'session_id', opt_sessions(), '', 'required', '—'); f_select('Class', 'class_id', opt_classes(), '', 'required', '—'); f_select('Arm (optional)', 'arm_id', $armOpts, '', '', 'Whole class (all arms)'); ?><button class="btn btn-gold">Assign class teacher</button></form>
<?php if ($cts): ?><table><thead><tr><th>Session</th><th>Class</th><th>Class teacher</th><th></th></tr></thead><tbody><?php foreach ($cts as $c): ?><tr><td><?= e($c['year']) ?></td><td><?= e($c['cn'] . ($c['an'] ? ' ' . $c['an'] : '')) ?></td><td><?= e($c['full_name']) ?></td><td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="ct_remove"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="btn btn-sm btn-line" data-confirm="Remove this class teacher?">Remove</button></form></td></tr><?php endforeach; ?></tbody></table><?php else: ?><p class="locked">No class teachers yet. A class's results cannot be approved, or shown to students, until one is assigned.</p><?php endif; ?></div>
<div class="card"><h3>Teachers</h3><?php if (!$teachers): ?><div class="empty"><p>No teachers yet.</p></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Name</th><th>Username</th><th>Email</th><th>Last sign-in</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($teachers as $t): ?><tr><td><?= e($t['full_name']) ?></td><td><?= e($t['username']) ?></td><td><?= e($t['email']) ?></td><td><?= e(fdatetime($t['last_login_at'])) ?></td><td><?= status_badge($t['is_active'] ? 'active' : 'inactive') ?></td>
<td class="actions"><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="teacher_id" value="<?= (int)$t['id'] ?>"><button class="btn btn-sm btn-line"><?= $t['is_active'] ? 'Deactivate' : 'Activate' ?></button></form>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="reset"><input type="hidden" name="teacher_id" value="<?= (int)$t['id'] ?>"><button class="btn btn-sm btn-line" data-confirm="Reset this teacher's password?">Reset password</button></form></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<div class="card"><h3>Assignments &amp; submission status</h3><?php if (!$assign): ?><div class="empty"><p>No assignments yet.</p></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Teacher</th><th>Class</th><th>Subject</th><th>Term</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($assign as $a): ?><tr><td><?= e($a['full_name']) ?></td><td><?= e($a['cn']) ?></td><td><?= e($a['sn']) ?></td><td><?= e(term_name($a['term']) . ' ' . $a['year']) ?></td><td><?= status_badge($a['status'] ?: 'draft') ?><?= $a['status'] ? '' : ' <small class="locked">not started</small>' ?></td>
<td class="actions"><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="link"><input type="hidden" name="assignment_id" value="<?= (int)$a['id'] ?>"><button class="btn btn-sm btn-line">New link<?= $a['live_links'] ? ' (' . (int)$a['live_links'] . ' live)' : '' ?></button></form>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="unassign"><input type="hidden" name="assignment_id" value="<?= (int)$a['id'] ?>"><button class="btn btn-sm btn-line" data-confirm="Remove this assignment?">Remove</button></form></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php if ($links): ?><div class="card"><h3>Recent links</h3><div class="table-wrap"><table><thead><tr><th>Teacher</th><th>Created</th><th>Expires</th><th>Last used</th><th>State</th><th></th></tr></thead><tbody><?php foreach ($links as $l): $live = !$l['revoked_at'] && strtotime($l['expires_at']) > time(); ?><tr><td><?= e($l['full_name']) ?></td><td><?= e(fdatetime($l['created_at'])) ?></td><td><?= e(fdatetime($l['expires_at'])) ?></td><td><?= e(fdatetime($l['last_used_at'])) ?></td><td><?= status_badge($l['revoked_at'] ? 'revoked' : ($live ? 'active' : 'expired')) ?></td>
<td><?php if ($live): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="revoke"><input type="hidden" name="link_id" value="<?= (int)$l['id'] ?>"><button class="btn btn-sm btn-line">Revoke</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></div><?php endif; ?>
<?php panel_close();
