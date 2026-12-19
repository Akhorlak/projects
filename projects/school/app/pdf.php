<?php
/**
 * Minimal dependency-free PDF writer (A4, built-in Helvetica fonts, JPEG images via GD) + the
 * student result sheet. No Composer needed. y coordinates are measured from the TOP of the page.
 */
class SimplePdf
{
    public $W = 595.28, $H = 841.89;
    private $pages = [], $cur = -1, $images = [];
    private static $wr = [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584];
    private static $wb = [278,333,474,556,556,889,722,238,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,333,333,584,584,584,611,975,722,722,722,722,667,611,778,722,278,556,722,611,833,722,778,667,778,722,667,611,722,667,944,667,667,611,333,278,333,584,556,333,556,611,556,611,556,333,611,611,278,278,556,278,889,611,611,611,611,389,556,333,611,556,778,556,556,500,389,280,389,584];

    public function __construct() { $this->addPage(); }
    public function addPage() { $this->pages[] = ''; $this->cur = count($this->pages) - 1; }

    private function n($v) { return rtrim(rtrim(sprintf('%.2F', $v), '0'), '.') ?: '0'; }
    private function emit($s) { $this->pages[$this->cur] .= $s . "\n"; }
    private function enc($s) { return mb_convert_encoding((string)$s, 'Windows-1252', 'UTF-8'); }
    private function esc($s) { return strtr($s, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' ']); }
    private function col($c) { return $this->n($c[0] / 255) . ' ' . $this->n($c[1] / 255) . ' ' . $this->n($c[2] / 255); }

    public function textWidth($s, $size, $bold = false)
    {
        $t = $this->enc($s); $tbl = $bold ? self::$wb : self::$wr; $w = 0;
        for ($i = 0, $l = strlen($t); $i < $l; $i++) { $o = ord($t[$i]); $w += ($o >= 32 && $o <= 126) ? $tbl[$o - 32] : 556; }
        return $w * $size / 1000;
    }
    public function fit($s, $maxW, $size, $bold = false)
    {
        if ($this->textWidth($s, $size, $bold) <= $maxW) { return $s; }
        while ($s !== '' && $this->textWidth($s . '...', $size, $bold) > $maxW) { $s = mb_substr($s, 0, mb_strlen($s) - 1); }
        return rtrim($s) . '...';
    }
    public function wrap($s, $maxW, $size, $bold = false)
    {
        $lines = []; $line = '';
        foreach (preg_split('/\s+/', trim((string)$s)) as $word) {
            if ($word === '') { continue; }
            $try = $line === '' ? $word : $line . ' ' . $word;
            if ($this->textWidth($try, $size, $bold) <= $maxW || $line === '') { $line = $try; } else { $lines[] = $line; $line = $word; }
        }
        if ($line !== '') { $lines[] = $line; }
        return $lines;
    }
    /** Text with its baseline at $y. $align: L, C or R within the box [$x, $x+$w]. */
    public function text($x, $y, $s, $size = 10, $bold = false, $align = 'L', $w = 0, $color = [0, 0, 0])
    {
        if ($s === '' || $s === null) { return; }
        $tw = $this->textWidth($s, $size, $bold);
        if ($align === 'C') { $x += ($w - $tw) / 2; } elseif ($align === 'R') { $x += $w - $tw; }
        $this->emit('BT ' . $this->col($color) . ' rg /' . ($bold ? 'F2' : 'F1') . ' ' . $this->n($size) . ' Tf ' . $this->n($x) . ' ' . $this->n($this->H - $y) . ' Td (' . $this->esc($this->enc($s)) . ') Tj ET');
    }
    /** $style: S stroke, F fill, FD both */
    public function rect($x, $y, $w, $h, $style = 'S', $fill = [255, 255, 255], $stroke = [0, 0, 0], $lw = 0.5)
    {
        $op = ['S' => 'S', 'F' => 'f', 'FD' => 'B'][$style] ?? 'S';
        $this->emit($this->col($fill) . ' rg ' . $this->col($stroke) . ' RG ' . $this->n($lw) . ' w ' . $this->n($x) . ' ' . $this->n($this->H - $y - $h) . ' ' . $this->n($w) . ' ' . $this->n($h) . ' re ' . $op);
    }
    public function line($x1, $y1, $x2, $y2, $lw = 0.5, $color = [0, 0, 0])
    {
        $this->emit($this->col($color) . ' RG ' . $this->n($lw) . ' w ' . $this->n($x1) . ' ' . $this->n($this->H - $y1) . ' m ' . $this->n($x2) . ' ' . $this->n($this->H - $y2) . ' l S');
    }
    public function addJpeg($key, $data, $iw, $ih) { $this->images[$key] = [$data, $iw, $ih]; }
    public function image($key, $x, $y, $w, $h)
    {
        if (!isset($this->images[$key])) { return; }
        $this->emit('q ' . $this->n($w) . ' 0 0 ' . $this->n($h) . ' ' . $this->n($x) . ' ' . $this->n($this->H - $y - $h) . ' cm /' . $key . ' Do Q');
    }
    public function output()
    {
        $objs = []; $nImg = count($this->images); $base = 4 + $nImg; $np = count($this->pages);
        $kids = ''; for ($i = 0; $i < $np; $i++) { $kids .= ($base + 2 + 2 * $i) . ' 0 R '; }
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objs[2] = '<< /Type /Pages /Kids [ ' . $kids . '] /Count ' . $np . ' >>';
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $xo = ''; $k = 5;
        foreach ($this->images as $key => $im) {
            $objs[$k] = '<< /Type /XObject /Subtype /Image /Width ' . (int)$im[1] . ' /Height ' . (int)$im[2] . ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' . strlen($im[0]) . " >>\nstream\n" . $im[0] . "\nendstream";
            $xo .= '/' . $key . ' ' . $k . ' 0 R '; $k++;
        }
        $res = '<< /Font << /F1 3 0 R /F2 4 0 R >> ' . ($xo !== '' ? '/XObject << ' . $xo . '>> ' : '') . '>>';
        for ($i = 0; $i < $np; $i++) {
            $c = $base + 1 + 2 * $i; $p = $base + 2 + 2 * $i;
            $objs[$c] = '<< /Length ' . strlen($this->pages[$i]) . " >>\nstream\n" . $this->pages[$i] . "endstream";
            $objs[$p] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $this->n($this->W) . ' ' . $this->n($this->H) . '] /Resources ' . $res . ' /Contents ' . $c . ' 0 R >>';
        }
        $out = "%PDF-1.4\n"; $offs = [];
        ksort($objs);
        foreach ($objs as $i => $body) { $offs[$i] = strlen($out); $out .= $i . " 0 obj\n" . $body . "\nendobj\n"; }
        $xref = strlen($out); $cnt = count($objs) + 1;
        $out .= "xref\n0 $cnt\n0000000000 65535 f \n";
        foreach ($offs as $o) { $out .= sprintf("%010d 00000 n \n", $o); }
        return $out . "trailer\n<< /Size $cnt /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
    }
}

/** Load an image file and return [jpegBytes, w, h] (GD required), or null. */
function pdf_jpeg($path, $maxDim = 400)
{
    if (!$path || !is_file($path) || !function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) { return null; }
    $im = @imagecreatefromstring((string)file_get_contents($path)); if (!$im) { return null; }
    $w = imagesx($im); $h = imagesy($im); $r = min(1, $maxDim / max($w, $h)); $nw = max(1, (int)($w * $r)); $nh = max(1, (int)($h * $r));
    $c = imagecreatetruecolor($nw, $nh); imagefill($c, 0, 0, imagecolorallocate($c, 255, 255, 255));
    imagecopyresampled($c, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
    ob_start(); imagejpeg($c, null, 85); $data = ob_get_clean(); imagedestroy($im); imagedestroy($c);
    return [$data, $nw, $nh];
}
function local_upload_path($rel) { return ($rel && !preg_match('~^https?://~i', $rel)) ? ROOT . '/' . ltrim($rel, '/') : null; }
function fnum($v) { return $v === null ? '' : rtrim(rtrim(number_format((float)$v, 1, '.', ''), '0'), '.'); }

/** Build the result sheet PDF. $rep comes from result_report(). Returns PDF bytes. */
function result_pdf(array $student, array $period, array $enr, array $rep)
{
    $pdf = new SimplePdf(); $W = $pdf->W; $H = $pdf->H; $M = 34; $cw = $W - 2 * $M;
    $navy = [11, 31, 58]; $gold = [201, 162, 39]; $grey = [236, 239, 245]; $mid = [90, 100, 118];
    $logo = pdf_jpeg(local_upload_path(setting('school_logo')) ?: ROOT . '/assets/images/logo.png', 300);
    if (!$logo) { $logo = pdf_jpeg(ROOT . '/assets/images/logo.png', 300); }
    $photo = pdf_jpeg(local_upload_path($student['photo'] ?? ''), 400);
    if ($logo) { $pdf->addJpeg('Im1', $logo[0], $logo[1], $logo[2]); }
    if ($photo) { $pdf->addJpeg('Im2', $photo[0], $photo[1], $photo[2]); }

    $frame = function () use ($pdf, $W, $H, $navy, $gold) { $pdf->rect(22, 22, $W - 44, $H - 44, 'S', [255, 255, 255], $navy, 1.2); $pdf->rect(26, 26, $W - 52, $H - 52, 'S', [255, 255, 255], $gold, 0.5); };
    $frame();
    // ---- header
    if ($logo) { $r = min(58 / $logo[1], 58 / $logo[2]); $pdf->image('Im1', $M + 2, 38, $logo[1] * $r, $logo[2] * $r); }
    if ($photo) { $r = min(58 / $photo[1], 70 / $photo[2]); $pw = $photo[1] * $r; $ph = $photo[2] * $r; $pdf->rect($W - $M - 60, 36, 60, 72, 'S', [255, 255, 255], $navy, 0.8); $pdf->image('Im2', $W - $M - 59 + (58 - $pw) / 2, 37 + (70 - $ph) / 2, $pw, $ph); }
    $pdf->text($M + 66, 58, $pdf->fit(strtoupper(school_name()), $cw - 140, 17, true), 17, true, 'C', $cw - 140, $navy);
    $l2 = 70; foreach (array_filter([setting('school_address'), trim(setting('school_phone', '') . ' ' . setting('school_email', ''))]) as $ln) { $pdf->text($M + 66, $l2, $pdf->fit($ln, $cw - 140, 8.5), 8.5, false, 'C', $cw - 140, $mid); $l2 += 11; }
    $pdf->rect($M, 114, $cw, 20, 'F', $navy, $navy);
    $pdf->text($M, 128, "STUDENT'S TERMINAL REPORT SHEET", 10.5, true, 'C', $cw, [255, 255, 255]);
    // ---- info grid
    $name = trim($student['first_name'] . ' ' . $student['middle_name'] . ' ' . $student['last_name']);
    $cls = $enr['class_name'] . ($enr['arm_name'] ? ' ' . $enr['arm_name'] : '');
    $att = ($rep['card'] && $rep['card']['days_open']) ? (int)$rep['card']['days_present'] . ' of ' . (int)$rep['card']['days_open'] . ' days' : '';
    $pos = $rep['position'] ? ordinal($rep['position']) . ' out of ' . (int)$rep['class_size'] : '';
    $cells = [['NAME', $name], ['ADMISSION NO.', $student['admission_no']], ['CLASS', $cls], ['SESSION / TERM', $period['label'] . '  ·  ' . term_name($period['term'])], ['POSITION IN CLASS', $pos], ['ATTENDANCE', $att]];
    $gy = 140; $half = $cw / 2;
    foreach ($cells as $i => $c) {
        $cx = $M + ($i % 2) * $half; $cy = $gy + intdiv($i, 2) * 20;
        $pdf->rect($cx, $cy, $half, 20, 'S', [255, 255, 255], [160, 170, 186], 0.5);
        $pdf->text($cx + 5, $cy + 8, $c[0], 6.5, true, 'L', 0, $mid);
        $pdf->text($cx + 5, $cy + 17, $pdf->fit($c[1], $half - 10, 9.5, true), 9.5, true);
    }
    // ---- results table
    $comps = $rep['components']; $nc = count($comps);
    $wSn = 22; $wTot = 36; $wPrev = 44; $wCum = 48; $wGr = 34; $wRem = 62; $wc = $nc <= 3 ? 48 : ($nc == 4 ? 40 : 34);
    $wSub = $cw - ($wSn + $wTot + $wPrev + $wCum + $wGr + $wRem + $nc * $wc);
    $cols = [['S/N', $wSn, '']]; $cols[] = ['SUBJECT', $wSub, ''];
    foreach ($comps as $c) { $cols[] = [strtoupper($c['name']), $wc, '/' . (float)$c['max_score']]; }
    $cols[] = ['TOTAL', $wTot, '/100']; $cols[] = ['PREVIOUS', $wPrev, 'TERM']; $cols[] = ['CUMULATIVE', $wCum, 'AVERAGE']; $cols[] = ['GRADE', $wGr, '']; $cols[] = ['REMARK', $wRem, ''];
    $drawHead = function ($y) use ($pdf, $cols, $M, $navy) {
        $x = $M; $pdf->rect($M, $y, array_sum(array_column($cols, 1)), 30, 'F', $navy, $navy);
        foreach ($cols as $c) {
            $lines = array_slice($pdf->wrap($c[0], $c[1] - 2, 6.5, true), 0, 2); $count = count($lines) + ($c[2] !== '' ? 1 : 0);
            $ly = $y + (30 - $count * 8) / 2 + 6.2;
            foreach ($lines as $t) { $pdf->text($x, $ly, $pdf->fit($t, $c[1] - 2, 6.5, true), 6.5, true, 'C', $c[1], [255, 255, 255]); $ly += 8; }
            if ($c[2] !== '') { $pdf->text($x, $ly, $pdf->fit($c[2], $c[1] - 2, 6.5, false), 6.5, false, 'C', $c[1], [220, 226, 238]); }
            $x += $c[1];
        }
    };
    $ty = 205; $drawHead($ty); $y = $ty + 30; $rh = 17; $reserve = 260;
    foreach ($rep['subjects'] as $i => $sj) {
        if ($y + $rh > $H - $reserve) { $pdf->addPage(); $frame(); $ty = 40; $drawHead($ty); $y = $ty + 30; }
        if ($i % 2 === 1) { $pdf->rect($M, $y, $cw, $rh, 'F', $grey, $grey); }
        $x = $M; $vals = [(string)($i + 1), $sj['name']];
        foreach ($comps as $c) { $vals[] = fnum($rep['scores'][$sj['result_id']][$c['id']] ?? null); }
        $vals[] = fnum($sj['total']); $vals[] = fnum($sj['prev']); $vals[] = fnum($sj['cum']); $vals[] = (string)($sj['grade'] ?? ''); $vals[] = (string)$sj['remark'];
        foreach ($cols as $ci => $c) {
            $bold = ($c[0] === 'TOTAL' || $c[0] === 'GRADE'); $left = ($ci === 1);
            $pdf->text($x + ($left ? 4 : 0), $y + 12, $pdf->fit($vals[$ci], $c[1] - ($left ? 6 : 2), 8.5, $bold), 8.5, $bold, $left ? 'L' : 'C', $c[1]);
            $x += $c[1];
        }
        $pdf->line($M, $y + $rh, $M + $cw, $y + $rh, 0.3, [180, 188, 202]); $y += $rh;
    }
    $pdf->rect($M, $ty, $cw, $y - $ty, 'S', [255, 255, 255], $navy, 0.8);
    // ---- summary
    if ($y + 120 > $H - 60) { $pdf->addPage(); $frame(); $y = 44; }
    $y += 12; $bw = $cw / 5;
    $sum = [['TOTAL SCORE', fnum(round($rep['total'], 1))], ['AVERAGE', fnum($rep['average'] === null ? null : round($rep['average'], 1))], ['PREVIOUS TERM AVG', fnum($rep['prev_avg'] === null ? null : round($rep['prev_avg'], 1))],
            ['CUMULATIVE AVG', fnum($rep['cum_avg'] === null ? null : round($rep['cum_avg'], 1))], ['POSITION', $rep['position'] ? ordinal($rep['position']) . ' / ' . (int)$rep['class_size'] : '']];
    foreach ($sum as $i => $b) {
        $pdf->rect($M + $i * $bw, $y, $bw, 32, 'FD', $grey, [160, 170, 186], 0.5);
        $pdf->text($M + $i * $bw, $y + 11, $b[0], 6.5, true, 'C', $bw, $mid);
        $pdf->text($M + $i * $bw, $y + 26, $b[1] === '' ? '-' : $b[1], 12, true, 'C', $bw, $navy);
    }
    $y += 42;
    // ---- remarks
    $rem = [["CLASS TEACHER'S REMARK", $rep['card']['teacher_remark'] ?? ''], ["PRINCIPAL'S REMARK", $rep['card']['principal_remark'] ?? '']];
    foreach ($rem as $r) {
        $pdf->rect($M, $y, $cw, 34, 'S', [255, 255, 255], [160, 170, 186], 0.5);
        $pdf->text($M + 5, $y + 9, $r[0], 6.5, true, 'L', 0, $mid);
        $ln = $pdf->wrap($r[1], $cw - 12, 8.5); $ly = $y + 19;
        foreach (array_slice($ln, 0, 2) as $t) { $pdf->text($M + 6, $ly, $t, 8.5); $ly += 10; }
        $y += 38;
    }
    // ---- grading key
    $key = 'GRADING KEY: '; foreach ($rep['grades'] as $g) { $key .= $g['grade'] . ' = ' . (float)$g['min_score'] . '-' . (float)$g['max_score'] . ($g['remark'] ? ' (' . $g['remark'] . ')' : '') . ';  '; }
    $ky = $y + 4; foreach (array_slice($pdf->wrap($key, $cw, 7), 0, 2) as $t) { $pdf->text($M, $ky, $t, 7, false, 'L', 0, $mid); $ky += 9; }
    // ---- signatures
    $sy = max($ky + 34, $H - 92);
    $pdf->line($M, $sy, $M + 190, $sy, 0.6); $pdf->text($M, $sy + 10, "Class Teacher" . ($rep['class_teacher'] ? ': ' . $rep['class_teacher'] : ''), 8, true);
    $pdf->line($W - $M - 190, $sy, $W - $M, $sy, 0.6); $pdf->text($W - $M - 190, $sy + 10, "Principal's Signature / Stamp", 8, true);
    $pdf->text($M, $H - 36, 'Generated ' . date('j M Y, g:i a') . '  |  Valid only with the school stamp.', 6.5, false, 'L', 0, $mid);
    return $pdf->output();
}
