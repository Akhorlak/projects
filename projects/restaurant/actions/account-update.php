<?php
require_once __DIR__ . '/../includes/functions.php';
$u = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('account.php');
csrf_check(); $act = $_POST['action'] ?? '';
if ($act === 'profile') {
    $name = trim($_POST['name'] ?? ''); $phone = trim($_POST['phone'] ?? '');
    if ($name === '' || ($phone !== '' && !preg_match('/^[0-9+()\-\s]{7,25}$/', $phone))) flash('error', 'Please check your name and phone number.');
    else { db()->prepare('UPDATE users SET name=?, phone=? WHERE id=?')->execute([$name, $phone ?: null, $u['id']]); flash('success', 'Profile updated.'); }
} elseif ($act === 'add_address') {
    $a = trim($_POST['address'] ?? ''); $c = trim($_POST['city'] ?? ''); $s = trim($_POST['state'] ?? '');
    if ($a === '' || $c === '' || $s === '') flash('error', 'Please fill in all address fields.');
    else { db()->prepare('INSERT INTO addresses (user_id,address,city,state) VALUES (?,?,?,?)')->execute([$u['id'], $a, $c, $s]); flash('success', 'Address saved.'); }
} elseif ($act === 'del_address') {
    db()->prepare('DELETE FROM addresses WHERE id=? AND user_id=?')->execute([(int) ($_POST['id'] ?? 0), $u['id']]); flash('success', 'Address removed.');
}
redirect('account.php?tab=' . ($act === 'profile' ? 'profile' : 'addresses'));
