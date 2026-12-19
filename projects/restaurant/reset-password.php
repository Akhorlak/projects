<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Reset Password | keoraEats';
$tok = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
$s = db()->prepare('SELECT id FROM users WHERE reset_token_hash=? AND reset_expires > NOW()'); $s->execute([hash('sha256', $tok)]); $u = $tok !== '' ? $s->fetch() : false;
if ($u && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $pw = (string) ($_POST['password'] ?? '');
    if (strlen($pw) < 8 || $pw !== ($_POST['confirm'] ?? '')) { flash('error', 'Passwords must match and be at least 8 characters.'); redirect('reset-password.php?token=' . urlencode($tok)); }
    db()->prepare('UPDATE users SET password_hash=?, reset_token_hash=NULL, reset_expires=NULL WHERE id=?')->execute([password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
    flash('success', 'Password updated. Please log in.'); redirect('login.php');
}
require __DIR__ . '/includes/header.php';
?>
<section class="section"><div class="container narrow"><div class="auth-box">
<?php if (!$u): ?>
  <h1>Link <span>expired</span></h1><p class="muted">This reset link is invalid or has expired.</p><a class="btn" href="<?= url('forgot-password.php') ?>">Request a new link</a>
<?php else: ?>
  <h1>Set a New <span>Password</span></h1>
  <form method="post" novalidate><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($tok) ?>">
    <?php field('password', 'New Password (min 8 characters)', 'password', 'fa-solid fa-lock', ['required' => 1, 'auto' => 'new-password', 'min' => 8]); field('confirm', 'Confirm Password', 'password', 'fa-solid fa-lock', ['required' => 1, 'auto' => 'new-password']); ?>
    <button class="btn btn-block btn-lg">Update Password</button></form>
<?php endif; ?>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
