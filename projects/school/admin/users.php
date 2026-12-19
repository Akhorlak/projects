<?php
require __DIR__ . '/../app/bootstrap.php';
$me = require_staff('users.manage'); $shown = null;
if (post_ok()) {
    $a = inp('action');
    if ($a === 'create') {
        $name = inp('full_name'); $un = inp('username'); $em = inp('email'); $role = inp('role'); $err = [];
        if (!isset(ROLE_LABELS[$role]) || $role === 'teacher') { $err[] = 'Choose a staff role (create teachers under Teachers).'; }
        if ($name === '' || !preg_match('/^[A-Za-z0-9._-]{3,40}$/', $un) || !filter_var($em, FILTER_VALIDATE_EMAIL)) { $err[] = 'Name, a valid username and a valid email are required.'; }
        if (val('SELECT COUNT(*) FROM staff_users WHERE username = ? OR email = ?', [$un, $em])) { $err[] = 'Username or email already exists.'; }
        if ($err) { foreach ($err as $x) { flash('error', $x); } }
        else { $pw = random_password(12); q('INSERT INTO staff_users (username, email, full_name, password_hash, role, must_change_password) VALUES (?,?,?,?,?,1)', [$un, $em, $name, password_hash($pw, PASSWORD_DEFAULT), $role]); audit('staff.created', 'staff_user', insert_id(), "$un/$role"); $shown = "$un / $pw"; }
    } else {
        $id = inp_int('id'); $t = row('SELECT * FROM staff_users WHERE id = ?', [$id]);
        if (!$t) { flash('error', 'Not found.'); }
        elseif ($id === (int)$me['id'] && in_array($a, ['toggle', 'role'], true)) { flash('error', 'You cannot change your own role or status.'); }
        elseif ($t['role'] === 'teacher' && $a === 'role') { flash('error', 'Teacher accounts keep the teacher role.'); }
        elseif ($a === 'toggle') { q('UPDATE staff_users SET is_active = 1 - is_active WHERE id = ?', [$id]); audit('staff.toggled', 'staff_user', $id); flash('success', 'Updated.'); }
        elseif ($a === 'role' && isset(ROLE_LABELS[inp('role')]) && inp('role') !== 'teacher') {
            if ($t['role'] === 'super_admin' && inp('role') !== 'super_admin' && val("SELECT COUNT(*) FROM staff_users WHERE role = 'super_admin' AND is_active = 1") < 2) { flash('error', 'At least one active super administrator must remain.'); }
            else { q('UPDATE staff_users SET role = ? WHERE id = ?', [inp('role'), $id]); audit('staff.role_changed', 'staff_user', $id, inp('role')); flash('success', 'Role updated.'); }
        } elseif ($a === 'reset') { $pw = random_password(12); q('UPDATE staff_users SET password_hash = ?, must_change_password = 1 WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $id]); audit('staff.password_reset', 'staff_user', $id); $shown = $t['username'] . ' / ' . $pw; }
    }
    if (!$shown) { redirect('admin/users.php'); }
}
$users = rows("SELECT * FROM staff_users WHERE role <> 'teacher' ORDER BY full_name");
panel_open('staff', 'Staff Accounts', 'users');
if ($shown): ?><div class="card"><h3>Credentials (shown once)</h3><div class="codebox" style="font-size:16px;letter-spacing:0"><?= e($shown) ?></div><p class="locked">The user must change this password at first sign-in.</p></div><?php endif; ?>
<div class="page-head"><div><h1>Staff accounts &amp; roles</h1><p>Least-privilege roles: finance cannot alter grades; academic officers cannot touch payment settings.</p></div></div>
<div class="card" style="max-width:700px"><h3>Add staff member</h3><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="create"><div class="form-grid"><?php f_input('Full name', 'full_name', '', 'text', 'required'); f_input('Username', 'username', '', 'text', 'required'); f_input('Email', 'email', '', 'email', 'required'); f_select('Role', 'role', array_diff_key(ROLE_LABELS, ['teacher' => 1]), 'school_admin'); ?></div><button class="btn btn-gold">Create</button></form></div>
<div class="card"><h3>Accounts</h3><div class="table-wrap"><table><thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Last sign-in</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($users as $x): ?><tr><td><?= e($x['full_name']) ?><br><small class="locked"><?= e($x['email']) ?></small></td><td><?= e($x['username']) ?></td>
<td><form method="post" class="actions"><?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><select name="role" style="padding:6px"><?php foreach (array_diff_key(ROLE_LABELS, ['teacher' => 1]) as $k => $l): ?><option value="<?= e($k) ?>" <?= $k === $x['role'] ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><button class="btn btn-sm btn-line">Set</button></form></td><td><?= e(fdatetime($x['last_login_at'])) ?></td><td><?= status_badge($x['is_active'] ? 'active' : 'inactive') ?></td>
<td class="actions"><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><button class="btn btn-sm btn-line"><?= $x['is_active'] ? 'Deactivate' : 'Activate' ?></button></form><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="reset"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><button class="btn btn-sm btn-line" data-confirm="Reset password?">Reset</button></form></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php panel_close();
