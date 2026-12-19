<?php
/**
 * Copy this file to  config/config.local.php  (or, better, to  ../school_config.php
 * ABOVE your public web root, or point the SCHOOL_CONFIG environment variable at it)
 * and fill in your real values. NEVER commit real credentials.
 */
return [
    'db' => [
        'host' => 'localhost',
        'name' => 'school_db',
        'user' => 'db_user',
        'pass' => 'db_password',
    ],
    // Origin only (scheme + host), NO trailing path. Strongly recommended in production
    // so Paystack callback URLs cannot be influenced by a forged Host header.
    'app_url'   => 'https://akhorlak.com/digitalservice',
    // Sub-folder the project lives in, e.g. '/school'. null = auto-detect.
    'base_url'  => '/school',
    'timezone'  => 'Africa/Lagos',
    'db_tz_offset' => '+01:00',          // must match the timezone above
    // Long random secret used to hash/encrypt scratch codes. Generate with:
    //   php -r "echo bin2hex(random_bytes(32));"
    // Changing it later invalidates every stored scratch-code hash!
    'app_key'   => 'CHANGE_ME_64_HEX_CHARS',
    'paystack' => [
        'secret_key' => 'sk_test_xxxxxxxxxxxxxxxxxxxxxxxx',   // sk_live_... in production
        'public_key' => 'pk_test_xxxxxxxxxxxxxxxxxxxxxxxx',
    ],
    // XAMPP/Windows: if online payments fail with an SSL certificate error, download https://curl.se/ca/cacert.pem
    // and point to it here, e.g. 'C:/xampp/php/extras/ssl/cacert.pem'. Leave null on normal hosting.
    'curl_cainfo' => null,
    'debug' => false,
];
