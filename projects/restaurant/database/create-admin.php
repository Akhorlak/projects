<?php
// CLI only: php database/create-admin.php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../includes/database.php';
$email = trim(readline('Admin email: ')); $name = trim(readline('Admin name: '));
$pw = readline('Password (min 10 chars): ');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 10) exit("Invalid input\n");
db()->prepare("INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,'admin')")
    ->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
echo "Admin created.\n";
