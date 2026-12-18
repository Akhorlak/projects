<?php
require "config.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php?contact=error");
    exit;
}

$name    = trim($_POST['name'] ?? '');
$email   = trim($_POST['email'] ?? '');
$phone   = trim($_POST['phone'] ?? '');
$message = trim($_POST['message'] ?? '');

if ($name === ''  $email === ''  $message === '') {
    header("Location: index.php?contact=error#contact");
    exit;
}

$dir = DIR . '/storage';
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}

$file = $dir . '/contact_messages.csv';

$createdAt = date('Y-m-d H:i:s');
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

$row = [
    $createdAt,
    $name,
    $email,
    $phone,
    $message,
    $ip,
    $userAgent
];

$writeHeader = !file_exists($file);

$fp = fopen($file, 'a');
if ($fp) {
    if ($writeHeader) {
        fputcsv($fp, [
            'created_at',
            'name',
            'email',
            'phone',
            'message',
            'ip_address',
            'user_agent'
        ]);
    }

    fputcsv($fp, $row);
    fclose($fp);
}

header("Location: index.php?contact=success#contact");
exit;