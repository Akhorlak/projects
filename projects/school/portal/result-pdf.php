<?php
require __DIR__ . '/../app/bootstrap.php';
$s = require_student();
$year = (int)qs('session'); $term = (int)qs('term');
$gate = result_gate($s, $year, $term);          // identical rule to viewing: fees fully cleared AND code/purchase unlocked
if ($gate['state'] !== 'allowed') { flash('warning', $gate['message']); redirect('portal/results.php'); }
$rep = result_report($s['id'], $gate['period'], $gate['enrollment']);
$pdf = result_pdf($s, $gate['period'], $gate['enrollment'], $rep);
audit('result.pdf_downloaded', 'period', $gate['period']['id']);
$fname = 'Result_' . preg_replace('/[^A-Za-z0-9]+/', '_', $s['admission_no']) . '_T' . $gate['period']['term'] . '_' . $gate['period']['year'] . '.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $fname . '"');
header('Content-Length: ' . strlen($pdf));
header('Cache-Control: private, no-store');
echo $pdf;
