<?php
require __DIR__ . '/../app/bootstrap.php';
$s = require_student(true);
$forced = (bool)$s['must_change_password'];
if (post_ok()) {
    $a = inp('action');
    if ($a === 'contact' && !$forced) {
        $email = inp('email'); $phone = inp('phone'); $addr = inp('address'); $err = [];
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { $err[] = 'Enter a valid email address.'; }
        if ($phone !== '' && !preg_match('/^\+?[0-9 ()-]{7,20}$/', $phone)) { $err[] = 'Enter a valid phone number.'; }
        if (strlen($addr) > 255) { $err[] = 'Address is too long.'; }
        if ($err) { foreach ($err as $x) { flash('error', $x); } }
        else {
            // Whitelisted columns only: students cannot touch admission number, class, status or grades.
            q('UPDATE students SET email = ?, phone = ?, address = ? WHERE id = ?', [$email ?: null, $phone ?: null, $addr ?: null, $s['id']]);
            audit('student.contact_updated', 'student', $s['id']); flash('success', 'Contact details updated.');
        }
    } elseif ($a === 'password') {
        $cur = $_POST['current_password'] ?? ''; $new = $_POST['new_password'] ?? ''; $conf = $_POST['confirm_password'] ?? '';
        $row = row('SELECT password_hash FROM students WHERE id = ?', [$s['id']]);
        if (!password_verify($cur, $row['password_hash'])) { flash('error', 'Your current password is incorrect.'); }
        elseif ($new !== $conf) { flash('error', 'New passwords do not match.'); }
        elseif ($p = password_problem($new)) { flash('error', $p); }
        elseif (hash_equals($cur, $new)) { flash('error', 'Choose a password different from your current one.'); }
        else {
            q('UPDATE students SET password_hash = ?, must_change_password = 0 WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $s['id']]);
            session_regenerate_id(true); audit('student.password_changed', 'student', $s['id']);
            flash('success', 'Password changed successfully.'); redirect('portal/settings.php');
        }
    }
    redirect('portal/settings.php' . ($forced ? '?force=1' : ''));
}
$page_title = 'Settings'; $active = 'settings';
include 'includes/header.php';
?>
<div class="page-head"><div><h1>Settings</h1><p>Manage your contact details and password.</p></div></div>
<?php if ($forced): ?><div class="alert alert-warning"><i class="fas fa-shield-alt"></i><span>Welcome! Please create your own password to continue.</span></div><?php endif; ?>
<div class="grid g2">
<?php if (!$forced): ?><div class="card"><h3>Contact details</h3><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="contact">
  <?php f_input('Email address', 'email', $s['email'], 'email', 'maxlength="150"', 'Used for payment receipts from Paystack.');
  f_input('Phone number', 'phone', $s['phone'], 'tel', 'maxlength="20"');
  f_input('Home address', 'address', $s['address'], 'text', 'maxlength="255"'); ?>
  <button class="btn" type="submit">Save changes</button></form></div><?php endif; ?>
<div class="card"><h3>Change password</h3><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="password">
  <?php f_input('Current password', 'current_password', '', 'password', 'required autocomplete="current-password"');
  f_input('New password', 'new_password', '', 'password', 'required minlength="8" autocomplete="new-password"', 'At least 8 characters, with letters and numbers.');
  f_input('Confirm new password', 'confirm_password', '', 'password', 'required autocomplete="new-password"'); ?>
  <button class="btn btn-gold" type="submit">Update password</button></form></div>
<?php if (!$forced): ?><div class="card"><h3>Account</h3><dl class="kv"><dt>Admission number</dt><dd><?= e($s['admission_no']) ?></dd><dt>Account status</dt><dd><?= status_badge($s['status']) ?></dd><dt>Last sign-in</dt><dd><?= e(fdatetime($s['last_login_at'])) ?></dd></dl>
  <p style="margin-top:16px"><a class="btn btn-line" href="logout.php"><i class="fas fa-sign-out-alt"></i> Sign out</a></p></div><?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
