<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_post_csrf();

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $c = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $c['path'], $c['domain'], $c['secure'], $c['httponly']);
}
session_destroy();

// Start a fresh session just to show the confirmation message.
session_start();
session_regenerate_id(true);
flash('success', 'You have been logged out.');
redirect('index.php');
