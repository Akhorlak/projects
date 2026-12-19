<?php
require_once __DIR__ . '/includes/functions.php';
if (current_user()) redirect('account.php');
$pageTitle = 'Log In | keoraEats';
require __DIR__ . '/includes/header.php';
?>
<section class="auth">
  <div class="auth-form">
    <div class="auth-box">
      <img src="<?= img('logo.png') ?>" alt="keoraEats" class="auth-logo" width="150" height="52"><p class="muted small"><?= e(cfg('tagline')) ?></p>
      <p class="eyebrow small up">Welcome back</p><h1>Log In to Your <span>Account</span></h1>
      <p class="muted">Access your orders, save your favorite meals and get the best deals.</p>
      <form method="post" action="<?= url('actions/process-login.php') ?>" novalidate>
        <?= csrf_field() ?>
        <?php field('email', 'Email Address', 'email', 'fa-regular fa-envelope', ['required' => 1, 'auto' => 'email']); field('password', 'Password', 'password', 'fa-solid fa-lock', ['required' => 1, 'auto' => 'current-password']); ?>
        <div class="row-between"><label class="chk"><input type="checkbox" name="remember" value="1"> Remember me</label><a class="more" href="<?= url('forgot-password.php') ?>">Forgot Password?</a></div>
        <button class="btn btn-block btn-lg">Log In <i class="fa-solid fa-arrow-right"></i></button>
      </form>
      <p class="center small">Don't have an account? <a class="more" href="<?= url('register.php') ?>">Sign Up</a></p>
    </div>
  </div>
  <div class="auth-img" style="--img:url('<?= img('hero-food.jpg') ?>')"><p class="script">Great Food<br>Brings People<br>Together</p></div>
</section>
<?php unset($_SESSION['old']); require __DIR__ . '/includes/footer.php'; ?>
