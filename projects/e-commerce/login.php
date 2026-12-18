<?php
require_once __DIR__ . '/includes/bootstrap.php';
$next = safe_local(isset($_GET['next']) && is_string($_GET['next']) ? $_GET['next'] : post('next'), 'account.php');
if (is_logged_in()) { redirect($next); }

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $email = strtolower(post('email'));
    $pass  = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

    $lockUntil = isset($_SESSION['login_lock']) ? (int)$_SESSION['login_lock'] : 0;
    if ($lockUntil > time()) {
        $error = 'Too many attempts. Please wait a few minutes and try again.';
    } elseif ($email === '' || $pass === '') {
        $error = 'Enter your email and password.';
    } else {
        $st = db()->prepare('SELECT id, name, email, password_hash FROM users WHERE email = ? LIMIT 1');
        $st->execute([$email]);
        $row = $st->fetch();
        if ($row && password_verify($pass, $row['password_hash'])) {
            if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
                $up = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $up->execute([password_hash($pass, PASSWORD_DEFAULT), $row['id']]);
            }
            login_user($row);
            flash('success', 'Welcome back, ' . preg_split('/\s+/', trim($row['name']))[0] . '!');
            redirect($next);
        }
        $fails = (isset($_SESSION['login_fail']) ? (int)$_SESSION['login_fail'] : 0) + 1;
        $_SESSION['login_fail'] = $fails;
        if ($fails >= 5) { $_SESSION['login_lock'] = time() + 300; $_SESSION['login_fail'] = 0; }
        $error = 'That email and password do not match.';
    }
}

$page_title = 'Log in';
require __DIR__ . '/includes/header.php';
?>
<section class="section auth">
  <div class="container narrow-form">
    <div class="form-card">
      <h1>Log in</h1>
      <p class="muted">Welcome back. Log in to see your orders.</p>
      <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
      <form method="post" action="<?= e(url('login.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="field">
          <label for="email">Email</label>
          <input id="email" name="email" type="email" value="<?= e($email) ?>" required maxlength="190" autocomplete="email">
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input id="password" name="password" type="password" required maxlength="72" autocomplete="current-password">
        </div>
        <button class="btn btn-primary btn-large btn-block" type="submit">Log in</button>
      </form>
      <p class="form-foot">New to WishCraft? <a href="<?= e(url('register.php')) ?>">Create an account</a></p>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
