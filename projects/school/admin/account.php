<?php
require __DIR__ . '/../app/bootstrap.php';
$u = require_staff();
if (post_ok()) {
    $cur = $_POST['current_password'] ?? ''; $new = $_POST['new_password'] ?? ''; $conf = $_POST['confirm_password'] ?? '';
    if (!password_verify($cur, $u['password_hash'])) { flash('error', 'Current password is incorrect.'); }
    elseif ($new !== $conf) { flash('error', 'New passwords do not match.'); }
    elseif ($p = password_problem($new)) { flash('error', $p); }
    else {
        q('UPDATE staff_users SET password_hash = ?, must_change_password = 0 WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
        session_regenerate_id(true); audit('staff.password_changed', 'staff_user', $u['id']); flash('success', 'Password updated.');
        redirect($u['role'] === 'teacher' ? 'teacher/index.php' : 'admin/index.php');
    }
    redirect('admin/account.php');
}
panel_open('staff', 'My Account', 'account');
?>
<div class="page-head"><div><h1>My Account</h1><p><?= e($u['full_name']) ?> · <?= e(ROLE_LABELS[$u['role']]) ?> · <?= e($u['email']) ?></p></div></div>
<?php if ($u['must_change_password']): ?><div class="alert alert-warning"><span>Please choose a new password to continue.</span></div><?php endif; ?>
<div class="card" style="max-width:520px"><h3>Change password</h3><form method="post"><?= csrf_field() ?>
<?php f_input('Current password', 'current_password', '', 'password', 'required autocomplete="current-password"'); f_input('New password', 'new_password', '', 'password', 'required minlength="8" autocomplete="new-password"');
f_input('Confirm new password', 'confirm_password', '', 'password', 'required autocomplete="new-password"'); ?><button class="btn btn-gold">Update password</button></form></div>
<?php panel_close();
