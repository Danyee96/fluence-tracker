<?php
/**
 * Fluence — configuration
 * Copy this file to config.php and fill in your Hostinger MySQL details
 * (hPanel → Databases → MySQL Databases).
 */
return [
    'db' => [
        // 'mysql' on Hostinger. Use 'sqlite' for quick local testing (php -S localhost:8000).
        'driver'      => 'mysql',
        'host'        => 'localhost',
        'port'        => 3306,
        'name'        => 'u000000000_fluence',
        'user'        => 'u000000000_fluence',
        'pass'        => 'CHANGE_ME',
        'sqlite_path' => __DIR__ . '/data/fluence.sqlite',
    ],

    // Optional: keep the real token in config.local.php (Git-ignored).
    'apify' => ['token' => '', 'refresh_hours' => 24, 'max_run_cost_usd' => 0.05],

    // Super Admin account settings can store a private key and enable live access.
    'grok' => ['enabled'=>false, 'allow_remote'=>false, 'api_key'=>'', 'model'=>'grok-4.7'],

    // Optional. Store real bridge settings in the ignored config.local.php.
    'master_bridge' => ['token_sha256' => '', 'viewer_email' => ''],

    'app_name' => 'Fluence',
    'timezone' => 'Asia/Karachi',

    // Admins are view-only by default. Set true to let admins edit creator data too.
    'admin_can_edit' => false,
];
