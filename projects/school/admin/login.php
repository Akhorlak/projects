<?php
require __DIR__ . '/../app/bootstrap.php';
if ($u = current_staff()) { redirect($u['role'] === 'teacher' ? 'teacher/index.php' : 'admin/index.php'); }
$error = null;
if (post_ok()) {
    [$ok, $r] = staff_login(inp('login'), $_POST['password'] ?? '');
    if ($ok) { redirect($r['role'] === 'teacher' ? 'teacher/index.php' : 'admin/index.php'); }
    $error = $r;
}
?><!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Staff Sign In · <?= e(school_name()) ?></title>
<link rel="stylesheet" href="<?= e(base_url('assets/css/panel.css')) ?>"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"></head><body>
<div class="login-page"><div class="login-container">
<div class="login-left"><img src="<?= e(base_url('assets/images/logo.png')) ?>" alt=""><h1>Staff Access</h1><div class="rule"></div><p>Administrators, examination officers, bursars and teachers sign in here.</p></div>
<div class="login-right"><h2>Sign in</h2><p class="sub">Authorised staff only. Activity is logged.</p><?= flash_render() ?>
<?php if ($error): ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i><span><?= e($error) ?></span></div><?php endif; ?>
<form method="post" autocomplete="off"><?= csrf_field() ?><?php f_input('Username or email', 'login', inp('login'), 'text', 'required autofocus'); ?>
<div class="field"><label for="f_password">Password</label><div class="pw-wrap"><input id="f_password" type="password" name="password" required autocomplete="current-password"><button type="button" data-toggle-pw="f_password"><i class="fas fa-eye"></i></button></div></div>
<button class="btn login-btn" type="submit">Sign in</button></form></div></div></div>
<script src="<?= e(base_url('assets/js/panel.js')) ?>"></script></body></html>
