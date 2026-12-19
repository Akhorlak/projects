<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Forgot Password | keoraEats';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $email = strtolower(trim($_POST['email'] ?? ''));
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $s = db()->prepare('SELECT id FROM users WHERE email=?'); $s->execute([$email]);
        if ($u = $s->fetch()) {
            $tok = bin2hex(random_bytes(32));
            db()->prepare('UPDATE users SET reset_token_hash=?, reset_expires=NOW() + INTERVAL 1 HOUR WHERE id=?')->execute([hash('sha256', $tok), $u['id']]);
            send_mail($email, 'Reset your keoraEats password', "Use this link within 1 hour:\n" . url('reset-password.php?token=' . $tok) . "\n\nIf you didn't ask for this, ignore this email.");
        }
    }
    flash('success', 'If that email is registered, a reset link has been sent.'); redirect('forgot-password.php');
}
require __DIR__ . '/includes/header.php';
?>
<section class="section"><div class="container narrow"><div class="auth-box">
  <h1>Forgot <span>Password?</span></h1><p class="muted">Enter your email and we'll send you a link to reset your password.</p>
  <form method="post" novalidate><?= csrf_field() ?><?php field('email', 'Email Address', 'email', 'fa-regular fa-envelope', ['required' => 1, 'auto' => 'email']); ?><button class="btn btn-block btn-lg">Send Reset Link</button></form>
  <p class="center small"><a class="more" href="<?= url('login.php') ?>">Back to Log In</a></p>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
