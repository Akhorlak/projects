<?php
/**
 * WishCraft bootstrap: sessions, config, helpers, catalogue, cart.
 * Included at the top of every page.  Written for PHP 7.4+ / 8.x.
 */
if (defined('WC_BOOTSTRAPPED')) { return; }
define('WC_BOOTSTRAPPED', true);
define('WC_ROOT', dirname(__DIR__));

/* ---------- error handling ---------- */
ini_set('display_errors', '0');          // never show PHP errors to visitors
ini_set('log_errors', '1');
set_exception_handler(function ($e) {
    error_log('WishCraft: ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) { http_response_code(500); header('Content-Type: text/html; charset=UTF-8'); }
    $base = rtrim(str_replace('\\', '/', dirname(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/')), '/') . '/';
    $setup = ($e->getMessage() === 'DB_NOT_CONFIGURED');
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<title>WishCraft</title><link rel="stylesheet" href="' . htmlspecialchars($base, ENT_QUOTES) . 'assets/css/style.css"></head><body>'
       . '<main class="container narrow" style="padding:4rem 0"><h1>' . ($setup ? 'Almost there: database setup needed' : 'Something went wrong') . '</h1>';
    if ($setup) {
        echo '<p>This page needs the database. Copy <code>includes/config.example.php</code> to <code>includes/config.php</code>, '
           . 'enter your database details, and import <code>database/schema.sql</code>. See README.md for the steps.</p>';
    } else {
        echo '<p>We could not complete that request. Please try again in a moment.</p>';
    }
    echo '<p><a class="btn btn-primary" href="' . htmlspecialchars($base, ENT_QUOTES) . '">Back to the shop</a></p></main></body></html>';
    exit;
});

/* ---------- configuration ---------- */
function config($key = null, $default = null)
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = [
            'db_host' => 'localhost', 'db_name' => '', 'db_user' => '', 'db_pass' => '', 'db_charset' => 'utf8mb4',
            'currency_symbol' => '₦', 'shipping_flat' => 1500, 'free_shipping_over' => 15000, 'max_qty_per_item' => 10,
        ];
        $file = __DIR__ . '/config.php';
        if (is_file($file)) {
            $user = require $file;
            if (is_array($user)) { $cfg = array_merge($cfg, $user); }
        }
    }
    if ($key === null) { return $cfg; }
    return array_key_exists($key, $cfg) ? $cfg[$key] : $default;
}

/* ---------- paths (works in any sub-directory, e.g. /e-commerce/) ---------- */
function base_path()
{
    static $b = null;
    if ($b === null) {
        $d = str_replace('\\', '/', dirname(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/'));
        $b = rtrim($d, '/') . '/';
    }
    return $b;
}
function url($path = '') { return base_path() . ltrim($path, '/'); }
function asset($path) { return url('assets/' . ltrim($path, '/')); }
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect($path) { header('Location: ' . url($path)); exit; }
function money($n) { return config('currency_symbol') . number_format((float)$n, 0); }
function str_len($s) { return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s); }

/* ---------- sessions ---------- */
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
      || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('wishcraft_sid');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => base_path(), 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax',
    ]);
    session_start();
}
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

/* ---------- flash messages & CSRF ---------- */
function flash($type, $msg) { $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg]; }
function flash_pull() { $f = isset($_SESSION['flash']) ? $_SESSION['flash'] : []; unset($_SESSION['flash']); return $f; }

function csrf_token()
{
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_valid()
{
    $sent = isset($_POST['csrf']) ? (string)$_POST['csrf'] : '';
    return $sent !== '' && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $sent);
}
function require_post_csrf($wantsJson = false)
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('Method not allowed'); }
    if (!csrf_valid()) {
        if ($wantsJson) { json_out(['ok' => false, 'message' => 'Your session expired. Please refresh the page.'], 400); }
        http_response_code(400);
        flash('error', 'Your session expired. Please try again.');
        redirect('index.php');
    }
}
function json_out($data, $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data);
    exit;
}
function post($key, $default = '') { return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : $default; }

/** Only allow redirects to local pages such as "shop.php?cat=kids". */
function safe_local($path, $fallback = 'index.php')
{
    $path = (string)$path;
    if (preg_match('~^[a-z0-9_\-]+\.php(\?[a-zA-Z0-9=&_\-%.+]*)?$~', $path)) { return $path; }
    return $fallback;
}

/* ---------- database ---------- */
function db()
{
    static $pdo = null;
    if ($pdo === null) {
        $name = config('db_name');
        if (!is_file(__DIR__ . '/config.php') || $name === '' || $name === 'your_database_name') {
            throw new RuntimeException('DB_NOT_CONFIGURED');
        }
        $dsn = 'mysql:host=' . config('db_host') . ';dbname=' . $name . ';charset=' . config('db_charset');
        $pdo = new PDO($dsn, config('db_user'), config('db_pass'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

/* ---------- authentication ---------- */
function current_user() { return isset($_SESSION['user']) ? $_SESSION['user'] : null; }
function is_logged_in() { return !empty($_SESSION['user']['id']); }
function require_login()
{
    if (!is_logged_in()) {
        $self = basename($_SERVER['SCRIPT_NAME']);
        $qs = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
        flash('info', 'Please log in to continue.');
        redirect('login.php?next=' . rawurlencode(safe_local($self . $qs, 'account.php')));
    }
}
function login_user(array $row)
{
    session_regenerate_id(true);   // prevents session fixation
    $_SESSION['user'] = ['id' => (int)$row['id'], 'name' => $row['name'], 'email' => $row['email']];
    unset($_SESSION['login_fail'], $_SESSION['login_lock']);
}

/* ---------- catalogue ---------- */
function categories()
{
    return [
        'kids'       => ['name' => 'For Kids',      'blurb' => 'Colourful, fun cards for little birthdays.'],
        'partners'   => ['name' => 'For Partners',  'blurb' => 'Romantic cards that say “I love you.”'],
        'funny'      => ['name' => 'Funny Cards',   'blurb' => 'Make them laugh with something clever.'],
        'milestones' => ['name' => 'Milestones',    'blurb' => 'Sweet sixteen to golden fifty.'],
        'family'     => ['name' => 'For Family',    'blurb' => 'Mum, Dad and everyone at home.'],
    ];
}
function category_slug_of($name)
{
    $map = ['For Kids' => 'kids', 'For Partners' => 'partners', 'Funny Cards' => 'funny', 'Milestones' => 'milestones', 'Family' => 'family'];
    return isset($map[$name]) ? $map[$name] : '';
}
function products_all()
{
    static $p = null;
    if ($p === null) { $p = require __DIR__ . '/products_data.php'; }
    return $p;
}
function product_get($slug)
{
    $all = products_all();
    return (is_string($slug) && isset($all[$slug])) ? $all[$slug] : null;
}
function category_label($product)
{
    $slug = category_slug_of($product['category']);
    $c = categories();
    return isset($c[$slug]) ? $c[$slug]['name'] : $product['category'];
}

/* ---------- cart (session based, survives login/logout of the same browser session) ---------- */
function cart_max_qty($product)
{
    return max(0, min((int)config('max_qty_per_item'), (int)$product['stock']));
}
function cart_raw() { return isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? $_SESSION['cart'] : []; }
function cart_lines()
{
    $lines = [];
    foreach (cart_raw() as $slug => $qty) {
        $p = product_get($slug);
        if (!$p) { continue; }
        $max = cart_max_qty($p);
        $qty = min((int)$qty, $max);
        if ($qty < 1) { continue; }
        $lines[] = ['product' => $p, 'qty' => $qty, 'total' => $qty * $p['price']];
    }
    return $lines;
}
function cart_count()
{
    $n = 0;
    foreach (cart_lines() as $l) { $n += $l['qty']; }
    return $n;
}
function cart_totals()
{
    $sub = 0;
    foreach (cart_lines() as $l) { $sub += $l['total']; }
    $ship = ($sub === 0 || $sub >= (int)config('free_shipping_over')) ? 0 : (int)config('shipping_flat');
    return ['subtotal' => $sub, 'shipping' => $ship, 'total' => $sub + $ship];
}
/** @return array [bool ok, string message] */
function cart_add($slug, $qty)
{
    $p = product_get($slug);
    if (!$p) { return [false, 'That product could not be found.']; }
    $max = cart_max_qty($p);
    if ($max < 1) { return [false, $p['name'] . ' is currently out of stock.']; }
    $qty = max(1, (int)$qty);
    $cart = cart_raw();
    $have = isset($cart[$slug]) ? (int)$cart[$slug] : 0;
    $new = min($max, $have + $qty);
    $cart[$slug] = $new;
    $_SESSION['cart'] = $cart;
    if ($have + $qty > $max) { return [true, 'Added. Only ' . $max . ' of ' . $p['name'] . ' available per order.']; }
    return [true, $p['name'] . ' added to your cart.'];
}
function cart_set($slug, $qty)
{
    $p = product_get($slug);
    $cart = cart_raw();
    if (!$p || !isset($cart[$slug])) { return [false, 'That item is not in your cart.']; }
    $qty = (int)$qty;
    if ($qty < 1) { unset($cart[$slug]); $_SESSION['cart'] = $cart; return [true, 'Item removed.']; }
    $cart[$slug] = min($qty, max(1, cart_max_qty($p)));
    $_SESSION['cart'] = $cart;
    return [true, 'Cart updated.'];
}
function cart_remove($slug)
{
    $cart = cart_raw();
    unset($cart[$slug]);
    $_SESSION['cart'] = $cart;
    return [true, 'Item removed.'];
}
function cart_clear() { $_SESSION['cart'] = []; }

/* ---------- view helpers ---------- */
/** Current page + query string as a safe local redirect target. */
function current_ref($fallback = 'index.php')
{
    $qs = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
    return safe_local(basename($_SERVER['SCRIPT_NAME']) . $qs, $fallback);
}
function product_badges($p)
{
    $b = [];
    if ($p['stock'] < 1) { $b[] = ['soldout', 'Sold out']; }
    else {
        if (!empty($p['new'])) { $b[] = ['new', 'New']; }
        if (!empty($p['bestseller'])) { $b[] = ['best', 'Best seller']; }
        if ($p['stock'] <= 5) { $b[] = ['low', 'Only ' . (int)$p['stock'] . ' left']; }
    }
    return $b;
}
function product_card(array $p)
{
    $href = url('product.php?slug=' . rawurlencode($p['slug']));
    $h = '<article class="product-card reveal"><a class="product-media" href="' . e($href) . '">'
       . '<img src="' . e(url($p['image'])) . '" alt="' . e($p['name'] . ' birthday card') . '" width="600" height="750" loading="lazy">';
    foreach (product_badges($p) as $b) { $h .= '<span class="badge badge-' . e($b[0]) . '">' . e($b[1]) . '</span>'; }
    $h .= '</a><div class="product-body"><p class="eyebrow">' . e(category_label($p)) . '</p>'
        . '<h3 class="product-title"><a href="' . e($href) . '">' . e($p['name']) . '</a></h3>'
        . '<div class="product-foot"><span class="price">' . e(money($p['price'])) . '</span>';
    if ($p['stock'] > 0) {
        $h .= '<form method="post" action="' . e(url('cart_action.php')) . '" class="js-add-form">' . csrf_field()
            . '<input type="hidden" name="action" value="add"><input type="hidden" name="slug" value="' . e($p['slug']) . '">'
            . '<input type="hidden" name="qty" value="1"><input type="hidden" name="return" value="' . e(current_ref('cart.php')) . '">'
            . '<button class="btn btn-small btn-primary" type="submit" aria-label="Add ' . e($p['name']) . ' to cart">Add to cart</button></form>';
    } else {
        $h .= '<span class="muted small">Unavailable</span>';
    }
    return $h . '</div></div></article>';
}
