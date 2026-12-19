<?php
if (defined('APP_BOOT')) { return; }
define('APP_BOOT', true);
define('ROOT', dirname(__DIR__));
mb_internal_encoding('UTF-8');

require_once __DIR__ . '/config.php';
date_default_timezone_set(cfg('timezone', 'Africa/Lagos'));

if (!cfg('debug')) { ini_set('display_errors', '0'); error_reporting(E_ALL); }
ini_set('log_errors', '1');
ini_set('error_log', ROOT . '/storage/logs/php-error.log');

set_exception_handler(function ($ex) {
    error_log('[' . date('c') . '] ' . get_class($ex) . ': ' . $ex->getMessage() . ' @ ' . $ex->getFile() . ':' . $ex->getLine());
    if (!headers_sent()) { http_response_code(500); }
    echo '<!doctype html><meta charset="utf-8"><title>Something went wrong</title>'
       . '<body style="font-family:Georgia,serif;padding:60px;max-width:560px;margin:auto">'
       . '<h2>Something went wrong</h2><p>The request could not be completed. Please try again shortly or contact the school office.</p></body>';
    exit;
});

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/results.php';
require_once __DIR__ . '/payments.php';
require_once __DIR__ . '/students.php';
require_once __DIR__ . '/compile.php';
require_once __DIR__ . '/pdf.php';
require_once __DIR__ . '/panel.php';

if (PHP_SAPI !== 'cli') {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('ghc_session');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Cache-Control: no-store');
    // idle timeout (2 hours)
    if (isset($_SESSION['last_seen']) && time() - $_SESSION['last_seen'] > 7200) {
        $_SESSION = []; session_regenerate_id(true);
    }
    $_SESSION['last_seen'] = time();
}
