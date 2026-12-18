<?php
require_once __DIR__ . '/includes/bootstrap.php';
$user = current_user();
$errors = [];
$f = ['name' => $user ? $user['name'] : '', 'email' => $user ? $user['email'] : '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    foreach (['name', 'email', 'message'] as $k) { $f[$k] = post($k); }
    $f['email'] = strtolower($f['email']);
    if (str_len($f['name']) < 2 || str_len($f['name']) > 80) { $errors['name'] = 'Please enter your name.'; }
    if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL) || strlen($f['email']) > 190) { $errors['email'] = 'Please enter a valid email address.'; }
    if (str_len($f['message']) < 10 || str_len($f['message']) > 2000) { $errors['message'] = 'Your message should be 10 to 2000 characters.'; }
    if (!$errors) {
        $st = db()->prepare('INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)');
        $st->execute([$f['name'], $f['email'], $f['message']]);
        flash('success', 'Thanks for getting in touch. We have received your message.');
        redirect('contact.php');
    }
}

$page_title = 'Contact us';
$nav_active = 'contact';
require __DIR__ . '/includes/header.php';
?>
<section class="page-head">
  <div class="container"><h1>Contact us</h1><p>Questions about a card or an order? Send us a note.</p></div>
</section>
<section class="section tight">
  <div class="container narrow-form wide">
    <div class="form-card">
      <?php if ($errors): ?><div class="alert alert-error" role="alert">Please fix the highlighted fields.</div><?php endif; ?>
      <form method="post" action="<?= e(url('contact.php')) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="field<?= isset($errors['name']) ? ' has-error' : '' ?>"><label for="ct-name">Your name</label>
          <input id="ct-name" name="name" type="text" value="<?= e($f['name']) ?>" required maxlength="80" autocomplete="name">
          <?php if (isset($errors['name'])): ?><p class="err"><?= e($errors['name']) ?></p><?php endif; ?></div>
        <div class="field<?= isset($errors['email']) ? ' has-error' : '' ?>"><label for="ct-email">Email</label>
          <input id="ct-email" name="email" type="email" value="<?= e($f['email']) ?>" required maxlength="190" autocomplete="email">
          <?php if (isset($errors['email'])): ?><p class="err"><?= e($errors['email']) ?></p><?php endif; ?></div>
        <div class="field<?= isset($errors['message']) ? ' has-error' : '' ?>"><label for="ct-msg">Message</label>
          <textarea id="ct-msg" name="message" rows="6" required maxlength="2000"><?= e($f['message']) ?></textarea>
          <?php if (isset($errors['message'])): ?><p class="err"><?= e($errors['message']) ?></p><?php endif; ?></div>
        <button class="btn btn-primary btn-large" type="submit">Send message</button>
      </form>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
