<?php
require_once __DIR__ . '/../includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('checkout.php');
csrf_check();
$in = []; foreach (['name', 'phone', 'email', 'address', 'city', 'state', 'instructions'] as $k) $in[$k] = trim((string) ($_POST[$k] ?? ''));
$_SESSION['old'] = $in;
$err = [];
if ($in['name'] === '' || mb_strlen($in['name']) > 120) $err[] = 'Enter your full name.';
if (!preg_match('/^[0-9+()\-\s]{7,25}$/', $in['phone'])) $err[] = 'Enter a valid phone number.';
if (!filter_var($in['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Enter a valid email address.';
if ($in['address'] === '' || mb_strlen($in['address']) > 255) $err[] = 'Enter your delivery address.';
if ($in['city'] === '' || $in['state'] === '') $err[] = 'Enter your city and state.';
if (mb_strlen($in['instructions']) > 500) $err[] = 'Instructions are too long.';
$methods = payment_methods(); $pay = $_POST['payment'] ?? '';
if (!isset($methods[$pay])) $err[] = 'Choose an available payment method.';
$coupon = $_SESSION['coupon'] ?? null;
$d = cart_detail($coupon);   // ALL amounts come from the server, never from the browser
if (!$d['lines']) $err[] = 'Your cart is empty.';
if ($err) { flash('error', implode(' ', $err)); redirect('checkout.php'); }

// PAYMENT INTEGRATION POINT:
// For online providers, create the order as 'pending', redirect the customer to the provider's hosted checkout,
// and mark it 'paid' only from the provider's verified webhook/callback. Cash on delivery stays 'pending' until delivery.
$payStatus = 'pending';

$u = current_user(); $pdo = db();
try {
    $pdo->beginTransaction();
    $ref = 'KE' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
    $pdo->prepare('INSERT INTO orders (reference,user_id,customer_name,customer_phone,customer_email,address,city,state,instructions,subtotal,delivery_fee,tax,discount,total,coupon_code,payment_method,payment_status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$ref, $u['id'] ?? null, $in['name'], $in['phone'], $in['email'], $in['address'], $in['city'], $in['state'], $in['instructions'] ?: null, $d['subtotal'], $d['delivery'], $d['tax'], $d['discount'], $d['total'], $d['discount'] > 0 ? $coupon : null, $pay, $payStatus]);
    $oid = (int) $pdo->lastInsertId();
    $ins = $pdo->prepare('INSERT INTO order_items (order_id,product_id,product_name,options_text,unit_price,quantity,line_total) VALUES (?,?,?,?,?,?,?)');
    foreach ($d['lines'] as $l) $ins->execute([$oid, $l['product']['id'], $l['product']['name'], $l['options'] ? implode(', ', $l['options']) : null, $l['unit'], $l['qty'], $l['total']]);
    $pdo->prepare('INSERT INTO payments (order_id,provider,amount,status) VALUES (?,?,?,?)')->execute([$oid, $pay, $d['total'], $payStatus]);
    if ($u && !empty($_POST['save_address'])) $pdo->prepare('INSERT INTO addresses (user_id,address,city,state) VALUES (?,?,?,?)')->execute([$u['id'], $in['address'], $in['city'], $in['state']]);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage()); flash('error', 'We could not place your order. Please try again.'); redirect('checkout.php');
}
unset($_SESSION['cart'], $_SESSION['coupon'], $_SESSION['old']);
$_SESSION['my_orders'][] = $ref;   // lets guests view their own confirmation
redirect('order-confirmation.php?ref=' . urlencode($ref));
