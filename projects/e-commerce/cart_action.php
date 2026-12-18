<?php
require_once __DIR__ . '/includes/bootstrap.php';

$wantsJson = (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'fetch');
require_post_csrf($wantsJson);

$action = post('action');
$slug   = post('slug');
$qty    = (int)post('qty', '1');

switch ($action) {
    case 'add':    list($ok, $msg) = cart_add($slug, $qty); break;
    case 'update': list($ok, $msg) = cart_set($slug, $qty); break;
    case 'remove': list($ok, $msg) = cart_remove($slug); break;
    case 'clear':  cart_clear(); $ok = true; $msg = 'Your cart is now empty.'; break;
    default:       $ok = false; $msg = 'Unknown cart action.';
}

if ($wantsJson) {
    $tot = cart_totals();
    json_out(['ok' => $ok, 'message' => $msg, 'count' => cart_count(), 'subtotal' => money($tot['subtotal'])], $ok ? 200 : 400);
}

flash($ok ? 'success' : 'error', $msg);
if ($action === 'add' && $ok) {
    // Non-JavaScript fallback: send the shopper to the cart after adding.
    redirect('cart.php');
}
redirect(safe_local(post('return'), 'cart.php'));
