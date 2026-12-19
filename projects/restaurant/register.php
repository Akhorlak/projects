<?php
require_once __DIR__ . '/includes/functions.php';
if (current_user()) redirect('account.php');
$pageTitle = 'Create Account | keoraEats';
require __DIR__ . '/includes/header.php';
?>
<section class="auth">
  <div class="auth-form">
    <div class="auth-box">
      <img src="<?= img('logo.png') ?>" alt="keoraEats" class="auth-logo" width="150" height="52">
      <p class="eyebrow small up">Join us</p><h1>Create Your <span>Account</span></h1>
      <p class="muted">Order faster, track deliveries and save your favorite meals.</p>
      <form method="post" action="<?= url('actions/process-register.php') ?>" novalidate>
        <?= csrf_field() ?>
        <?php field('name', 'Full Name', 'text', 'fa-regular fa-user', ['required' => 1, 'auto' => 'name']); field('email', 'Email Address', 'email', 'fa-regular fa-envelope', ['required' => 1, 'auto' => 'email']); field('phone', 'Phone Number', 'tel', 'fa-solid fa-phone', ['auto' => 'tel']); field('password', 'Password (min 8 characters)', 'password', 'fa-solid fa-lock', ['required' => 1, 'auto' => 'new-password', 'min' => 8]); field('confirm', 'Confirm Password', 'password', 'fa-solid fa-lock', ['required' => 1, 'auto' => 'new-password']); ?>
        <label class="chk"><input type="checkbox" name="terms" value="1" required> I agree to the Terms &amp; Conditions and Privacy Policy</label>
        <button class="btn btn-block btn-lg">Create Account <i class="fa-solid fa-arrow-right"></i></button>
      </form>
      <p class="center small">Already have an account? <a class="more" href="<?= url('login.php') ?>">Log In</a></p>
    </div>
  </div>
  <div class="auth-img" style="--img:url('<?= img('hero-food.jpg') ?>')"><p class="script">Real Food<br>Real People<br>keoraEats</p></div>
</section>
<?php unset($_SESSION['old']); require __DIR__ . '/includes/footer.php'; ?>
