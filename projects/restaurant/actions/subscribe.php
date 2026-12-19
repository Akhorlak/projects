<?php
require_once __DIR__ . '/../includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
csrf_check();
$email = trim($_POST['email'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) flash('error', 'Please enter a valid email address.');
else { db()->prepare('INSERT IGNORE INTO newsletter_subscribers (email) VALUES (?)')->execute([$email]); flash('success', 'Thanks for subscribing!'); }
$ref = $_SERVER['HTTP_REFERER'] ?? ''; $same = parse_url($ref, PHP_URL_HOST) === ($_SERVER['HTTP_HOST'] ?? '') || str_starts_with($ref, '/');
header('Location: ' . ($same && $ref ? $ref : url('index.php'))); exit;
