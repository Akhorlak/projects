<?php
require "config.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php?subscribe=error");
    exit;
}

$name    = trim($_POST['name'] ?? '');
$email   = trim($_POST['email'] ?? '');
$phone   = trim($_POST['phone'] ?? '');
$consent = isset($_POST['consent']) ? 'yes' : 'no';

if ($name === ''  $email === ''  $phone === '' || $consent !== 'yes') {
    header("Location: index.php?subscribe=error#subscribe");
    exit;
}

$dir = DIR . '/storage';
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}

$file = $dir . '/consent_logs.csv';

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$sourcePage = $_SERVER['HTTP_REFERER'] ?? ('https://' . $config['domain'] . '/index.php');
$createdAt = date('Y-m-d H:i:s');

$row = [
    $createdAt,
    $name,
    $email,
    $phone,
    $consent,
    $ip,
    $userAgent,
    $sourcePage,
    $config['privacy_url'],
    $config['terms_url'],
    $config['campaign_purpose'],
    $config['opt_in_method']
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
            'consent',
            'ip_address',
            'user_agent',
            'source_page',
            'privacy_policy_url',
            'terms_url',
            'campaign_purpose',
            'opt_in_method'
        ]);
    }

    fputcsv($fp, $row);
    fclose($fp);
}

header("Location: index.php?subscribe=success#subscribe");
exit;