<?php
/* ===== Paystack integration. Secret key lives only in server config. ===== */
function paystack_secret() { return (string)cfg('paystack.secret_key', ''); }
function paystack_configured() { $k = paystack_secret(); return $k !== '' && strpos($k, 'xxxx') === false; }
function paystack_mode() { return strpos(paystack_secret(), 'sk_live_') === 0 ? 'live' : 'test'; }

/** Calls the Paystack API. Returns decoded array or throws RuntimeException. */
function paystack_call($method, $path, array $body = null)
{
    if (!paystack_configured()) { throw new RuntimeException('Paystack is not configured.'); }
    $ch = curl_init('https://api.paystack.co' . $path);
    $opts = [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_SSL_VERIFYPEER => true,
             CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . paystack_secret(), 'Content-Type: application/json', 'Cache-Control: no-cache']];
    if ($method === 'POST') { $opts[CURLOPT_POST] = true; $opts[CURLOPT_POSTFIELDS] = json_encode($body); }
    if ($ca = cfg('curl_cainfo')) { $opts[CURLOPT_CAINFO] = $ca; }   // fixes 'SSL certificate problem' on Windows/XAMPP
    curl_setopt_array($ch, $opts);
    $resp = curl_exec($ch);
    if ($resp === false) { $e = curl_error($ch); curl_close($ch); throw new RuntimeException('Paystack request failed: ' . $e); }
    curl_close($ch);
    $j = json_decode($resp, true);
    if (!is_array($j)) { throw new RuntimeException('Invalid response from Paystack.'); }
    return $j;
}
function to_kobo($naira) { return (int)round(((float)$naira) * 100); }

function new_reference($prefix) { return $prefix . '-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(6))); }

/**
 * Create a pending payment from SERVER-SIDE amounts and return Paystack's checkout URL.
 * $purpose 'scratch_code' needs $period; 'school_fee' needs $schedule (amount = server-computed outstanding).
 * Returns [ok, url|error].
 */
function payment_start(array $student, $purpose, $amount, $periodId = null, $scheduleId = null)
{
    if (!paystack_configured()) { return [false, 'Online payment is not available right now. Please contact the school office.']; }
    if (empty($student['email'])) { return [false, 'Add an email address in Settings before making an online payment.']; }
    if ($amount <= 0) { return [false, 'Nothing to pay.']; }
    $currency = setting('currency', 'NGN');
    $ref = new_reference($purpose === 'scratch_code' ? 'SC' : 'FEE');
    q('INSERT INTO payments (student_id, purpose, method, reference, amount, currency, status, schedule_id, period_id) VALUES (?,?,?,?,?,?,?,?,?)',
      [$student['id'], $purpose, 'paystack', $ref, number_format($amount, 2, '.', ''), $currency, 'pending', $scheduleId, $periodId]);
    $payId = insert_id();
    try {
        $j = paystack_call('POST', '/transaction/initialize', [
            'email' => $student['email'], 'amount' => to_kobo($amount), 'currency' => $currency, 'reference' => $ref,
            'callback_url' => app_url('portal/payment-callback.php'),
            'metadata' => ['student_id' => (int)$student['id'], 'purpose' => $purpose, 'payment_id' => $payId],
        ]);
    } catch (Throwable $e) {
        error_log('paystack init: ' . $e->getMessage());
        q("UPDATE payments SET status = 'failed', note = 'Could not reach Paystack' WHERE id = ?", [$payId]);
        return [false, 'We could not start the payment. Please try again in a moment.'];
    }
    if (empty($j['status']) || empty($j['data']['authorization_url'])) {
        q("UPDATE payments SET status = 'failed', note = ? WHERE id = ?", [substr($j['message'] ?? 'init failed', 0, 250), $payId]);
        return [false, 'The payment could not be started. Please try again or contact the school.'];
    }
    audit('payment.started', 'payment', $payId, $ref);
    return [true, $j['data']['authorization_url']];
}

/**
 * Verify with Paystack and apply the result. Idempotent: callback, webhook and refreshes can all call this.
 * Returns ['status' => success|failed|pending|unknown, 'message' => ..., 'payment' => row|null]
 */
function payment_finalize($reference)
{
    $pay = row('SELECT * FROM payments WHERE reference = ?', [$reference]);
    if (!$pay || $pay['method'] !== 'paystack') { return ['status' => 'unknown', 'message' => 'Payment not found.', 'payment' => null]; }
    if ($pay['status'] === 'success') { return ['status' => 'success', 'message' => 'Payment already confirmed.', 'payment' => $pay]; }
    try { $j = paystack_call('GET', '/transaction/verify/' . rawurlencode($reference)); }
    catch (Throwable $e) { error_log('paystack verify: ' . $e->getMessage()); return ['status' => 'pending', 'message' => 'We could not confirm your payment yet. If you were debited it will be applied automatically; please check again shortly.', 'payment' => $pay]; }
    $d = $j['data'] ?? [];
    $txStatus = $d['status'] ?? '';
    if (empty($j['status']) || $txStatus === '') { return ['status' => 'pending', 'message' => 'Payment is awaiting confirmation.', 'payment' => $pay]; }
    if (in_array($txStatus, ['failed', 'abandoned', 'reversed'], true)) {
        q("UPDATE payments SET status = 'failed', note = ? WHERE id = ? AND status = 'pending'", ['Paystack: ' . $txStatus, $pay['id']]);
        audit('payment.failed', 'payment', $pay['id'], $txStatus);
        return ['status' => 'failed', 'message' => 'Payment was not completed. No charge was applied and nothing was unlocked.', 'payment' => $pay];
    }
    if ($txStatus !== 'success') { return ['status' => 'pending', 'message' => 'Payment is still being processed.', 'payment' => $pay]; }
    // Strict validation of reference, amount and currency against OUR record.
    if (($d['reference'] ?? '') !== $pay['reference'] || (int)($d['amount'] ?? -1) !== to_kobo($pay['amount']) || strtoupper($d['currency'] ?? '') !== strtoupper($pay['currency'])) {
        q("UPDATE payments SET status = 'failed', note = 'Verification mismatch (amount/currency/reference)' WHERE id = ? AND status = 'pending'", [$pay['id']]);
        audit('payment.mismatch', 'payment', $pay['id'], json_encode(['amount' => $d['amount'] ?? null, 'currency' => $d['currency'] ?? null]));
        return ['status' => 'failed', 'message' => 'Payment could not be verified. Please contact the school office with reference ' . $pay['reference'] . '.', 'payment' => $pay];
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $locked = row('SELECT * FROM payments WHERE id = ? FOR UPDATE', [$pay['id']]);
        if ($locked['status'] === 'success') { $pdo->commit(); return ['status' => 'success', 'message' => 'Payment already confirmed.', 'payment' => $locked]; }
        q("UPDATE payments SET status = 'success', verified_at = NOW(), paystack_txn_id = ?, channel = ?, note = NULL WHERE id = ?",
          [(string)($d['id'] ?? ''), substr((string)($d['channel'] ?? ''), 0, 30), $pay['id']]);
        if ($locked['purpose'] === 'scratch_code' && $locked['period_id']) { issue_purchased_code($locked); }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('finalize failed: ' . $e->getMessage());
        return ['status' => 'pending', 'message' => 'Your payment was received but is still being applied. Please check again shortly.', 'payment' => $pay];
    }
    audit('payment.verified', 'payment', $pay['id'], $reference);
    return ['status' => 'success', 'message' => 'Payment confirmed.', 'payment' => row('SELECT * FROM payments WHERE id = ?', [$pay['id']])];
}

/** Inside a transaction: create the purchased code (unique per payment) and unlock the period if not already unlocked. */
function issue_purchased_code(array $pay)
{
    if (val('SELECT COUNT(*) FROM scratch_codes WHERE payment_id = ?', [$pay['id']]) > 0) { return; } // idempotent
    $raw = random_code(12, 4);
    $already = val('SELECT COUNT(*) FROM result_access WHERE student_id = ? AND period_id = ?', [$pay['student_id'], $pay['period_id']]) > 0;
    q('INSERT INTO scratch_codes (code_hash, code_hint, code_enc, status, source, bound_student_id, bound_period_id, payment_id, redeemed_by, redeemed_at, redeemed_period_id)
       VALUES (?,?,?,?,?,?,?,?,?,?,?)',
      [code_hash($raw), substr(normalize_code($raw), -4), enc_secret($raw), $already ? 'unused' : 'redeemed', 'purchase', $pay['student_id'], $pay['period_id'], $pay['id'],
       $already ? null : $pay['student_id'], $already ? null : date('Y-m-d H:i:s'), $already ? null : $pay['period_id']]);
    $codeId = insert_id();
    if (!$already) {
        q("INSERT IGNORE INTO result_access (student_id, period_id, scratch_code_id, method) VALUES (?,?,?, 'purchase')", [$pay['student_id'], $pay['period_id'], $codeId]);
    }
}

/** Fee payments confirmed offline by staff (auditable). */
function record_offline_payment($studentId, $scheduleId, $amount, $method, $note, $staffId)
{
    $ref = new_reference($method === 'waiver' ? 'WV' : 'OFF');
    q('INSERT INTO payments (student_id, purpose, method, reference, amount, currency, status, schedule_id, note, recorded_by, verified_at) VALUES (?,?,?,?,?,?,?,?,?,?,NOW())',
      [$studentId, 'school_fee', $method, $ref, number_format($amount, 2, '.', ''), setting('currency', 'NGN'), 'success', $scheduleId, $note, $staffId]);
    audit('payment.' . $method, 'payment', insert_id(), json_encode(['student' => $studentId, 'amount' => $amount, 'note' => $note]));
    return $ref;
}
