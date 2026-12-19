<?php
require __DIR__ . '/../app/bootstrap.php';
if (current_student()) { redirect('portal/dashboard.php'); }
$error = null;
if (post_ok()) {
    [$ok, $msg] = student_login(inp('admission_no'), $_POST['password'] ?? '');
    if ($ok) { redirect('portal/dashboard.php'); }
    $error = $msg;
}
?><!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Portal · <?= e(school_name()) ?></title>
<link rel="stylesheet" href="<?= e(base_url('assets/css/panel.css')) ?>">
<link rel="shortcut icon" href="<?= e(base_url('assets/images/logo.png')) ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"></head>
<body>
<div class="login-page"><div class="login-container">
  <div class="login-left">
    <img src="<?= e(base_url('assets/images/logo.png')) ?>" alt="Logo">
    <h1>Student Portal</h1><div class="rule"></div>
    <p>Sign in to view your results, subjects, fees and school news.</p>
    <p style="margin-top:28px;font-size:13px"><a href="<?= e(base_url('index.php')) ?>" style="color:var(--gold2)"><i class="fas fa-arrow-left"></i> Back to school website</a></p>
  </div>
  <div class="login-right">
    <h2>Sign in</h2><p class="sub">Use the admission number and password issued by the school.</p>
    <?= flash_render() ?>
    <?php if ($error): ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i><span><?= e($error) ?></span></div><?php endif; ?>
    <form method="post" autocomplete="off"><?= csrf_field() ?>
      <?php f_input('Admission number', 'admission_no', inp('admission_no'), 'text', 'required autofocus autocapitalize="characters"'); ?>
      <div class="field"><label for="f_password">Password</label><div class="pw-wrap"><input id="f_password" type="password" name="password" required autocomplete="current-password">
        <button type="button" data-toggle-pw="f_password" aria-label="Show password"><i class="fas fa-eye"></i></button></div></div>
      <button class="btn login-btn" type="submit">Sign in</button>
    </form>
    <p style="margin-top:18px;font-size:13px;color:var(--muted)">Forgot your password? Please contact the school office to have it reset.</p>
  </div>
</div></div>
<script src="<?= e(base_url('assets/js/panel.js')) ?>"></script></body></html>
