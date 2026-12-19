<?php
/** Paystack webhook. Set this URL in the Paystack dashboard: https://YOURDOMAIN/api/paystack-webhook.php */
require __DIR__ . '/../app/bootstrap.php';
$body = file_get_contents('php://input');
$sig = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';
if (!paystack_configured() || $sig === '' || !hash_equals(hash_hmac('sha512', $body, paystack_secret()), $sig)) {
    http_response_code(401); echo 'invalid signature'; exit;
}
$ev = json_decode($body, true);
http_response_code(200);
if (is_array($ev) && ($ev['event'] ?? '') === 'charge.success' && !empty($ev['data']['reference'])) {
    // payment_finalize() re-verifies with Paystack's API and is idempotent, so repeated webhooks are harmless.
    $r = payment_finalize((string)$ev['data']['reference']);
    audit('webhook.charge.success', 'payment', $ev['data']['reference'], $r['status']);
}
echo 'ok';
