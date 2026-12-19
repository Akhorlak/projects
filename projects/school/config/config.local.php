<?php
/**
 * Copy this file to  config/config.local.php  (or, better, to  ../school_config.php
 * ABOVE your public web root, or point the SCHOOL_CONFIG environment variable at it)
 * and fill in your real values. NEVER commit real credentials.
 */
return [
    'db' => [
        'host' => 'localhost',
        'name' => 'akhorla2_school',
        'user' => 'akhorla2_school',
        'pass' => 'Akinwale1901$',
    ],
    // Origin only (scheme + host), NO trailing path. Strongly recommended in production
    // so Paystack callback URLs cannot be influenced by a forged Host header.
    'app_url'   => 'https://akhorlak.com',
    // Sub-folder the project lives in, e.g. '/school'. null = auto-detect.
    'base_url'  => '/digitalservice/school',
    'timezone'  => 'Africa/Lagos',
    'db_tz_offset' => '+01:00',          // must match the timezone above
    // Long random secret used to hash/encrypt scratch codes. Generate with:
    //   php -r "echo bin2hex(random_bytes(32));"
    // Changing it later invalidates every stored scratch-code hash!
    'app_key'   => '63c4a57f4e7f3d1deca1e7a437b1617ecfb826b15ccd911775af59c028568709',
    'paystack' => [
        'secret_key' => 'sk_test_xxxxxxxxxxxxxxxxxxxxxxxx',   // sk_live_... in production
        'public_key' => 'pk_test_xxxxxxxxxxxxxxxxxxxxxxxx',
    ],
    'debug' => true,
];
