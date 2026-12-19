<?php
require_once __DIR__ . '/../includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('login.php');
csrf_check();
$email = strtolower(trim($_POST['email'] ?? '')); $pw = (string) ($_POST['password'] ?? '');
$_SESSION['old'] = ['email' => $email];
// Rate limit: 5 failures per email or 20 per IP in 15 minutes
$n = db()->prepare('SELECT SUM(email=?) e, COUNT(*) i FROM login_attempts WHERE ip=? AND attempted_at > NOW() - INTERVAL 15 MINUTE');
$n->execute([$email, client_ip()]); $c = $n->fetch();
$n2 = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE email=? AND attempted_at > NOW() - INTERVAL 15 MINUTE'); $n2->execute([$email]);
if ((int) $n2->fetchColumn() >= 5 || (int) $c['i'] >= 20) { flash('error', 'Too many attempts. Please wait 15 minutes and try again.'); redirect('login.php'); }
$s = db()->prepare('SELECT id,password_hash,role FROM users WHERE email=?'); $s->execute([$email]); $u = $s->fetch();
// Always run a hash check so timing doesn't reveal whether the email exists
$hash = $u['password_hash'] ?? '$2y$10$.vGA1O9wmRjrwAVXD98HNOgsNpDczlqm3Jq7KnEd1rVAGv3Fykk1a';
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !password_verify($pw, $hash) || !$u) {
    db()->prepare('INSERT INTO login_attempts (email,ip) VALUES (?,?)')->execute([$email, client_ip()]);
    flash('error', 'Incorrect email or password.'); redirect('login.php');
}
db()->prepare('DELETE FROM login_attempts WHERE email=?')->execute([$email]);
if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) db()->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
login_user((int) $u['id'], !empty($_POST['remember']));
unset($_SESSION['old']);
redirect($u['role'] === 'admin' ? 'admin/index.php' : 'account.php');
