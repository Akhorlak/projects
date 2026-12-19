<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/csrf.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
    session_start();
}
function e(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function url(string $p = ''): string { return cfg('base_url') . '/' . ltrim($p, '/'); }
function money(float $n): string { return cfg('currency_symbol') . number_format($n, 2); }
function redirect(string $p): never { header('Location: ' . url($p)); exit; }
function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function img(string $f): string { return str_starts_with($f, 'uploads/') ? url('assets/' . $f) : url('assets/images/' . rawurlencode(basename($f))); }

// ---- Cart (session-based; prices always re-read from DB) ----
function cart_raw(): array { return $_SESSION['cart'] ?? []; }
function cart_count(): int { return array_sum(array_column(cart_raw(), 'qty')); }

/** Returns detailed lines + totals computed server-side. */
function cart_detail(?string $coupon = null): array {
    $lines = []; $subtotal = 0.0;
    foreach (cart_raw() as $key => $it) {
        $st = db()->prepare('SELECT id,name,slug,image,short_description,price FROM products WHERE id=? AND is_active=1');
        $st->execute([$it['product_id']]);
        $p = $st->fetch();
        if (!$p) continue;
        $unit = (float) $p['price']; $labels = [];
        if ($it['options']) {
            $in = implode(',', array_fill(0, count($it['options']), '?'));
            $os = db()->prepare("SELECT label,price_delta FROM product_options WHERE product_id=? AND id IN ($in)");
            $os->execute(array_merge([$p['id']], $it['options']));
            foreach ($os->fetchAll() as $o) { $unit += (float) $o['price_delta']; $labels[] = $o['label']; }
        }
        $q = max(1, min(20, (int) $it['qty']));
        $lines[] = ['key' => $key, 'product' => $p, 'options' => $labels, 'unit' => $unit, 'qty' => $q, 'total' => round($unit * $q, 2)];
        $subtotal += $unit * $q;
    }
    $subtotal = round($subtotal, 2);
    $discount = 0.0;
    if ($coupon) {
        $c = db()->prepare('SELECT * FROM coupons WHERE code=? AND is_active=1 AND (expires_at IS NULL OR expires_at>NOW()) AND min_subtotal<=?');
        $c->execute([$coupon, $subtotal]);
        if ($row = $c->fetch()) $discount = round($row['type'] === 'percent' ? $subtotal * $row['value'] / 100 : min($subtotal, (float) $row['value']), 2);
    }
    $fee = (!$lines || (cfg('free_delivery_over') > 0 && $subtotal >= cfg('free_delivery_over'))) ? 0.0 : cfg('delivery_fee');
    $tax = round(($subtotal - $discount) * cfg('tax_rate'), 2);
    return ['lines' => $lines, 'subtotal' => $subtotal, 'discount' => $discount, 'delivery' => $fee, 'tax' => $tax,
            'total' => round($subtotal - $discount + $fee + $tax, 2)];
}

// ---- Auth helpers ----
function current_user(): ?array {
    if (empty($_SESSION['uid'])) return null;
    static $u = false;
    if ($u === false) { $s = db()->prepare('SELECT id,name,email,phone,role FROM users WHERE id=?'); $s->execute([$_SESSION['uid']]); $u = $s->fetch() ?: null; }
    return $u;
}
function require_login(): array { $u = current_user(); if (!$u) { flash('error', 'Please log in to continue.'); redirect('login.php'); } return $u; }
function require_admin(): array { $u = current_user(); if (!$u || $u['role'] !== 'admin') { http_response_code(403); exit('Forbidden'); } return $u; }

// ---- Mail: real delivery needs MAIL_ENABLED=1 and a working PHP mail()/MTA. Otherwise the message is written to storage/mail.log (dev only). ----
function send_mail(string $to, string $subject, string $body): bool {
    if (env('MAIL_ENABLED', '0') === '1') {
        return mail($to, $subject, $body, 'From: ' . (env('MAIL_FROM') ?: 'no-reply@localhost') . "\r\nContent-Type: text/plain; charset=utf-8");
    }
    file_put_contents(APP_ROOT . '/storage/mail.log', "[" . date('c') . "] TO: $to\nSUBJECT: $subject\n$body\n\n", FILE_APPEND | LOCK_EX);
    return false;
}
function old(string $k): string { return e($_SESSION['old'][$k] ?? ''); }
function login_user(int $id, bool $remember): void {
    session_regenerate_id(true);
    $_SESSION['uid'] = $id;
    if ($remember) setcookie(session_name(), session_id(), ['expires' => time() + 60 * 60 * 24 * 30, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
}
function client_ip(): string { return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45); }
function field(string $name, string $label, string $type = 'text', string $icon = '', array $o = []): void {
    $id = 'f_' . $name; $val = $type === 'password' ? '' : ($o['value'] ?? old($name));
    echo '<div class="fld"><label class="sr" for="' . $id . '">' . e($label) . '</label><div class="fld-in">';
    if ($icon) echo '<i class="' . e($icon) . '"></i>';
    echo '<input id="' . $id . '" name="' . e($name) . '" type="' . e($type) . '" placeholder="' . e($label) . '" value="' . $val . '"' . (!empty($o['required']) ? ' required' : '') . (!empty($o['auto']) ? ' autocomplete="' . e($o['auto']) . '"' : '') . (!empty($o['min']) ? ' minlength="' . (int) $o['min'] . '"' : '') . '>';
    if ($type === 'password') echo '<button type="button" class="eye" data-toggle-pw="' . $id . '" aria-label="Show or hide password"><i class="fa-regular fa-eye"></i></button>';
    echo '</div></div>';
}

// ---- Payments ----
// Only methods that are really available are offered. Online providers (card/PayPal/etc.) are NOT integrated yet:
// to add one, implement it in actions/process-checkout.php where marked "PAYMENT INTEGRATION POINT".
function payment_methods(): array {
    $m = [];
    if (cfg('cod_enabled')) $m['cod'] = ['Cash on Delivery', 'Pay when you receive your order', 'fa-solid fa-money-bill-wave'];
    return $m;
}

// ---- Admin-editable settings (override .env defaults) ----
function apply_settings(): void {
    global $CFG;
    try { foreach (db()->query('SELECT k,v FROM settings') as $r) if (in_array($r['k'], ['delivery_fee', 'free_delivery_over', 'tax_rate'], true)) $CFG[$r['k']] = (float) $r['v']; } catch (Throwable $e) { /* table missing: use .env */ }
}
apply_settings();
function slugify(string $s): string { $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $s), '-')); return $s ?: 'item'; }
/** Validate + store an uploaded image under assets/uploads. Returns 'uploads/name.ext' or null. */
function save_upload(array $f, ?string &$error): ?string {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 3 * 1024 * 1024) { $error = 'Image upload failed or is larger than 3 MB.'; return null; }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext || !getimagesize($f['tmp_name'])) { $error = 'Only JPG, PNG or WebP images are allowed.'; return null; }
    $dir = APP_ROOT . '/assets/uploads'; if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(10)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) { $error = 'Could not save the image.'; return null; }
    return 'uploads/' . $name;
}
