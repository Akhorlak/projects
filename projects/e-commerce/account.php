<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$user = current_user();
$pdo = db();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $act = post('action');
    if ($act === 'name') {
        $name = preg_replace('/\s+/', ' ', post('name'));
        if (str_len($name) < 2 || str_len($name) > 80) { $errors['name'] = 'Please enter a name (2 to 80 characters).'; }
        else {
            $pdo->prepare('UPDATE users SET name = ? WHERE id = ?')->execute([$name, $user['id']]);
            $_SESSION['user']['name'] = $name;
            flash('success', 'Your name has been updated.');
            redirect('account.php');
        }
    } elseif ($act === 'password') {
        $cur  = isset($_POST['current']) && is_string($_POST['current']) ? $_POST['current'] : '';
        $new  = isset($_POST['new']) && is_string($_POST['new']) ? $_POST['new'] : '';
        $new2 = isset($_POST['new2']) && is_string($_POST['new2']) ? $_POST['new2'] : '';
        $st = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $st->execute([$user['id']]);
        $row = $st->fetch();
        if (!$row || !password_verify($cur, $row['password_hash'])) { $errors['current'] = 'Your current password is not correct.'; }
        if (strlen($new) < 8 || strlen($new) > 72 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) { $errors['new'] = 'Use 8 to 72 characters with at least one letter and one number.'; }
        if ($new !== $new2) { $errors['new2'] = 'The two passwords do not match.'; }
        if (!$errors) {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            session_regenerate_id(true);
            flash('success', 'Your password has been changed.');
            redirect('account.php');
        }
    }
}

$st = $pdo->prepare('SELECT id, order_no, total, status, created_at FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 50');
$st->execute([$user['id']]);
$orders = $st->fetchAll();
$user = current_user();

$page_title = 'My account';
require __DIR__ . '/includes/header.php';
?>
<section class="page-head">
  <div class="container"><h1>My account</h1><p>Signed in as <?= e($user['email']) ?></p></div>
</section>
<section class="section tight">
  <div class="container account-grid">
    <div>
      <h2>Order history</h2>
      <?php if (!$orders): ?>
        <div class="empty small"><p>You have not placed any orders yet.</p><a class="btn btn-primary" href="<?= e(url('shop.php')) ?>">Browse cards</a></div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Order</th><th>Date</th><th>Status</th><th class="num">Total</th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
              <tr>
                <td><a href="<?= e(url('order.php?id=' . (int)$o['id'])) ?>"><?= e($o['order_no']) ?></a></td>
                <td><?= e(date('j M Y', strtotime($o['created_at']))) ?></td>
                <td><span class="pill"><?= e($o['status']) ?></span></td>
                <td class="num"><?= e(money($o['total'])) ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
    <div class="account-side">
      <div class="form-card">
        <h2>Your details</h2>
        <form method="post" action="<?= e(url('account.php')) ?>">
          <?= csrf_field() ?><input type="hidden" name="action" value="name">
          <div class="field<?= isset($errors['name']) ? ' has-error' : '' ?>">
            <label for="acc-name">Name</label>
            <input id="acc-name" name="name" type="text" value="<?= e($user['name']) ?>" required maxlength="80">
            <?php if (isset($errors['name'])): ?><p class="err"><?= e($errors['name']) ?></p><?php endif; ?>
          </div>
          <div class="field"><label for="acc-email">Email</label><input id="acc-email" type="email" value="<?= e($user['email']) ?>" disabled></div>
          <button class="btn btn-outline btn-block" type="submit">Save name</button>
        </form>
      </div>
      <div class="form-card">
        <h2>Change password</h2>
        <form method="post" action="<?= e(url('account.php')) ?>">
          <?= csrf_field() ?><input type="hidden" name="action" value="password">
          <div class="field<?= isset($errors['current']) ? ' has-error' : '' ?>">
            <label for="cur">Current password</label>
            <input id="cur" name="current" type="password" required maxlength="72" autocomplete="current-password">
            <?php if (isset($errors['current'])): ?><p class="err"><?= e($errors['current']) ?></p><?php endif; ?>
          </div>
          <div class="field<?= isset($errors['new']) ? ' has-error' : '' ?>">
            <label for="new">New password</label>
            <input id="new" name="new" type="password" required minlength="8" maxlength="72" autocomplete="new-password">
            <?php if (isset($errors['new'])): ?><p class="err"><?= e($errors['new']) ?></p><?php endif; ?>
          </div>
          <div class="field<?= isset($errors['new2']) ? ' has-error' : '' ?>">
            <label for="new2">Confirm new password</label>
            <input id="new2" name="new2" type="password" required maxlength="72" autocomplete="new-password">
            <?php if (isset($errors['new2'])): ?><p class="err"><?= e($errors['new2']) ?></p><?php endif; ?>
          </div>
          <button class="btn btn-outline btn-block" type="submit">Update password</button>
        </form>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
