<?php
/**
 * WishCraft configuration.
 *
 * 1. Copy this file to  includes/config.php
 * 2. Fill in your own database details.
 * 3. NEVER commit or share includes/config.php.
 */
return [
    // MySQL / MariaDB connection (create the database in your hosting control panel first)
    'db_host'    => 'localhost',
    'db_name'    => 'your_database_name',
    'db_user'    => 'your_database_user',
    'db_pass'    => 'your_database_password',
    'db_charset' => 'utf8mb4',

    // Store settings
    'currency_symbol'    => '₦',
    'shipping_flat'      => 1500,    // flat delivery fee
    'free_shipping_over' => 15000,   // delivery is free at or above this subtotal
    'max_qty_per_item'   => 10,
];
