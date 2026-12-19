<?php
require_once __DIR__ . '/../includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('register.php');
csrf_check();
$name = trim($_POST['name'] ?? ''); $email = strtolower(trim($_POST['email'] ?? '')); $phone = trim($_POST['phone'] ?? '');
$pw = (string) ($_POST['password'] ?? ''); $_SESSION['old'] = compact('name', 'email', 'phone');
$err = [];
if ($name === '' || mb_strlen($name) > 120) $err[] = 'Please enter your full name.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err[] = 'Please enter a valid email address.';
if ($phone !== '' && !preg_match('/^[0-9+()\-\s]{7,25}$/', $phone)) $err[] = 'Please enter a valid phone number.';
if (strlen($pw) < 8) $err[] = 'Password must be at least 8 characters.';
if ($pw !== ($_POST['confirm'] ?? '')) $err[] = 'Passwords do not match.';
if (empty($_POST['terms'])) $err[] = 'You must accept the Terms & Conditions.';
if (!$err) { $x = db()->prepare('SELECT 1 FROM users WHERE email=?'); $x->execute([$email]); if ($x->fetch()) $err[] = 'An account with this email already exists. Try logging in.'; }
if ($err) { flash('error', implode(' ', $err)); redirect('register.php'); }
db()->prepare("INSERT INTO users (name,email,phone,password_hash) VALUES (?,?,?,?)")->execute([$name, $email, $phone ?: null, password_hash($pw, PASSWORD_DEFAULT)]);
login_user((int) db()->lastInsertId(), false); unset($_SESSION['old']);
flash('success', 'Welcome to keoraEats! Your account is ready.'); redirect('account.php');
