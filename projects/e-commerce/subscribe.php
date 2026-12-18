<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_post_csrf();

$email = strtolower(post('email'));
$back  = safe_local(post('return'), 'index.php');

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
    flash('error', 'Please enter a valid email address.');
    redirect($back);
}
try {
    $st = db()->prepare('INSERT INTO subscribers (email) VALUES (?)');
    $st->execute([$email]);
    flash('success', 'Thanks for subscribing! You are on the list.');
} catch (PDOException $ex) {
    if ($ex->getCode() === '23000') { flash('info', 'You are already subscribed. Thank you!'); }
    else { throw $ex; }
}
redirect($back);
