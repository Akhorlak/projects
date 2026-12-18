<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (is_logged_in()) { redirect('account.php'); }

$errors = [];
$old = ['name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $name  = preg_replace('/\s+/', ' ', post('name'));
    $email = strtolower(post('email'));
    $pass  = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $pass2 = isset($_POST['password2']) && is_string($_POST['password2']) ? $_POST['password2'] : '';
    $old = ['name' => $name, 'email' => $email];

    if (str_len($name) < 2 || str_len($name) > 80) { $errors['name'] = 'Please enter your name (2 to 80 characters).'; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) { $errors['email'] = 'Please enter a valid email address.'; }
    if (strlen($pass) < 8) { $errors['password'] = 'Use at least 8 characters.'; }
    elseif (strlen($pass) > 72) { $errors['password'] = 'Use 72 characters or fewer.'; }
    elseif (!preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) { $errors['password'] = 'Include at least one letter and one number.'; }
    if ($pass !== $pass2) { $errors['password2'] = 'The two passwords do not match.'; }

    if (!$errors) {
        $pdo = db();
        $st = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $st->execute([$email]);
        if ($st->fetch()) {
            $errors['email'] = 'An account with this email already exists. Try logging in.';
        } else {
            try {
                $ins = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
                $ins->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
                login_user(['id' => $pdo->lastInsertId(), 'name' => $name, 'email' => $email]);
                flash('success', 'Welcome to WishCraft, ' . preg_split('/\s+/', $name)[0] . '! Your account is ready.');
                redirect('account.php');
            } catch (PDOException $ex) {
                if ($ex->getCode() === '23000') { $errors['email'] = 'An account with this email already exists. Try logging in.'; }
                else { throw $ex; }
            }
        }
    }
}

$page_title = 'Create account';
require __DIR__ . '/includes/header.php';
?>
<section class="section auth">
  <div class="container narrow-form">
    <div class="form-card">
      <h1>Create your account</h1>
      <p class="muted">Save your details and view your order history.</p>
      <?php if ($errors): ?><div class="alert alert-error" role="alert">Please fix the highlighted fields.</div><?php endif; ?>
      <form method="post" action="<?= e(url('register.php')) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="field<?= isset($errors['name']) ? ' has-error' : '' ?>">
          <label for="name">Full name</label>
          <input id="name" name="name" type="text" value="<?= e($old['name']) ?>" required maxlength="80" autocomplete="name">
          <?php if (isset($errors['name'])): ?><p class="err"><?= e($errors['name']) ?></p><?php endif; ?>
        </div>
        <div class="field<?= isset($errors['email']) ? ' has-error' : '' ?>">
          <label for="email">Email</label>
          <input id="email" name="email" type="email" value="<?= e($old['email']) ?>" required maxlength="190" autocomplete="email">
          <?php if (isset($errors['email'])): ?><p class="err"><?= e($errors['email']) ?></p><?php endif; ?>
        </div>
        <div class="field<?= isset($errors['password']) ? ' has-error' : '' ?>">
          <label for="password">Password</label>
          <input id="password" name="password" type="password" required minlength="8" maxlength="72" autocomplete="new-password">
          <p class="hint">At least 8 characters, with a letter and a number.</p>
          <?php if (isset($errors['password'])): ?><p class="err"><?= e($errors['password']) ?></p><?php endif; ?>
        </div>
        <div class="field<?= isset($errors['password2']) ? ' has-error' : '' ?>">
          <label for="password2">Confirm password</label>
          <input id="password2" name="password2" type="password" required maxlength="72" autocomplete="new-password">
          <?php if (isset($errors['password2'])): ?><p class="err"><?= e($errors['password2']) ?></p><?php endif; ?>
        </div>
        <button class="btn btn-primary btn-large btn-block" type="submit">Create account</button>
      </form>
      <p class="form-foot">Already registered? <a href="<?= e(url('login.php')) ?>">Log in</a></p>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
