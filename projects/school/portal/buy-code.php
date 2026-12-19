<?php
require __DIR__ . '/../app/bootstrap.php';
$s = require_student();
if (!post_ok()) { redirect('portal/results.php'); }
$year = (int)inp('session'); $term = (int)inp('term');
$gate = result_gate($s, $year, $term);
if ($gate['state'] !== 'needs_code') {
    // Only a result that is valid, published, fee-cleared and still locked may be bought. Already-unlocked results are never re-charged.
    flash($gate['state'] === 'allowed' ? 'info' : 'warning', $gate['state'] === 'allowed' ? 'This result is already unlocked.' : $gate['message']);
    redirect($gate['state'] === 'allowed' ? 'portal/result-view.php?session=' . $year . '&term=' . $term : 'portal/results.php');
}
$price = (float)setting('scratch_price', 0);           // always from server settings, never from the browser
[$ok, $res] = payment_start($s, 'scratch_code', $price, (int)$gate['period']['id'], null);
if (!$ok) { flash('error', $res); redirect('portal/results.php'); }
redirect($res);
