<?php
declare(strict_types=1);
// Central configuration. Secrets come from .env (never commit it).
function load_env(string $file): void {
    if (!is_file($file)) return;
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) {
        if ($l[0] === '#' || !str_contains($l, '=')) continue;
        [$k, $v] = explode('=', $l, 2);
        $_ENV[trim($k)] = trim($v);
    }
}
load_env(__DIR__ . '/../.env');
function env(string $k, string $d = ''): string { return $_ENV[$k] ?? $d; }

const APP_ROOT = __DIR__ . '/..';
if (env('APP_DEBUG', '0') !== '1') { ini_set('display_errors', '0'); }
// Base URL: use APP_URL if set, otherwise derive the folder path from the document root.
function detect_base(): string {
    $u = rtrim(env('APP_URL', ''), '/'); if ($u !== '') return $u;
    $doc = realpath($_SERVER['DOCUMENT_ROOT'] ?? ''); $root = realpath(APP_ROOT);
    return ($doc && $root && str_starts_with($root, $doc)) ? str_replace('\\', '/', substr($root, strlen($doc))) : '';
}
$CFG = [
    'base_url' => detect_base(),
    'brand' => env('BUSINESS_NAME', 'keoraEats'),
    'tagline' => 'Good Food. Happy You.',
    'currency_code' => env('CURRENCY_CODE', 'USD'),
    'currency_symbol' => env('CURRENCY_SYMBOL', '$'),
    'tax_rate' => (float) env('TAX_RATE', '0.07'),
    'delivery_fee' => (float) env('DELIVERY_FEE', '2.99'),
    'free_delivery_over' => (float) env('FREE_DELIVERY_OVER', '0'),
    'phone' => env('BUSINESS_PHONE', '[SET_PHONE]'),
    'email' => env('BUSINESS_EMAIL', '[SET_EMAIL]'),
    'address' => env('BUSINESS_ADDRESS', '[SET_ADDRESS]'),
    'payment_provider' => env('PAYMENT_PROVIDER', 'none'),
    'cod_enabled' => env('COD_ENABLED', '1') === '1',
];
function cfg(string $k) { global $CFG; return $CFG[$k] ?? null; }
