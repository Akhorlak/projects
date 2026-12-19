<?php
require_once __DIR__ . '/../includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('cart.php');
csrf_check();
$act = $_POST['action'] ?? ''; $key = $_POST['key'] ?? '';
if ($act === 'qty' && isset($_SESSION['cart'][$key])) {
    $q = (int) ($_POST['qty'] ?? 1);
    if ($q < 1) unset($_SESSION['cart'][$key]); else $_SESSION['cart'][$key]['qty'] = min(20, $q);
} elseif ($act === 'remove') { unset($_SESSION['cart'][$key]); }
elseif ($act === 'coupon') {
    $code = strtoupper(trim($_POST['code'] ?? ''));
    unset($_SESSION['coupon']);
    if ($code === '') flash('error', 'Enter a promo code.');
    else { $d = cart_detail($code); if ($d['discount'] > 0) { $_SESSION['coupon'] = $code; flash('success', 'Promo code applied.'); } else flash('error', 'That promo code is invalid or not applicable.'); }
}
redirect('cart.php');
