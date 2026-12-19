<?php
require_once __DIR__ . '/../includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('contact.php');
csrf_check();
if (!empty($_POST['website'])) redirect('contact.php');   // honeypot: bots fill this
$name = trim($_POST['name'] ?? ''); $email = trim($_POST['email'] ?? ''); $subject = trim($_POST['subject'] ?? ''); $msg = trim($_POST['message'] ?? '');
$_SESSION['old'] = compact('name', 'email', 'subject') + ['message' => $msg];
$err = [];
if ($name === '' || mb_strlen($name) > 120) $err[] = 'Enter your name.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err[] = 'Enter a valid email address.';
if ($subject === '' || mb_strlen($subject) > 120) $err[] = 'Choose a subject.';
if (mb_strlen($msg) < 10 || mb_strlen($msg) > 3000) $err[] = 'Message must be 10–3000 characters.';
$_SESSION['contact_log'] = array_filter($_SESSION['contact_log'] ?? [], fn($t) => $t > time() - 3600);
if (count($_SESSION['contact_log']) >= 5) $err[] = 'Too many messages. Please try again later.';
if ($err) { flash('error', implode(' ', $err)); redirect('contact.php'); }
db()->prepare('INSERT INTO contact_messages (name,email,subject,message) VALUES (?,?,?,?)')->execute([$name, $email, $subject, $msg]);
$_SESSION['contact_log'][] = time(); unset($_SESSION['old']);
flash('success', "Thanks! Your message has been received."); redirect('contact.php');
