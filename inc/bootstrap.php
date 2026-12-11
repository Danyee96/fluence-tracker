<?php
declare(strict_types=1);
define('FL', true);
define('FL_VERSION', '3.42');

$cfgFile = __DIR__ . '/../config.php';
if (!file_exists($cfgFile)) {
    http_response_code(500);
    exit('Missing config.php — copy config.sample.php to config.php and add your database details.');
}
$CONFIG = require $cfgFile;
$localCfgFile = __DIR__ . '/../config.local.php';
if (file_exists($localCfgFile)) {
    $CONFIG = array_replace_recursive($CONFIG, require $localCfgFile);
}
require __DIR__.'/grok-settings.php';
$CONFIG['grok']=array_replace($CONFIG['grok']??[],grok_saved_settings());
date_default_timezone_set($CONFIG['timezone'] ?? 'UTC');

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
      || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_name('fluence_sess');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $https,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

require __DIR__ . '/db.php';
require __DIR__ . '/plans.php';
require __DIR__ . '/boards.php';
require __DIR__ . '/social.php';
require __DIR__ . '/meetings.php';
require __DIR__ . '/creator-details.php';
require __DIR__ . '/schema.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/progress.php';
require __DIR__ . '/overview-visuals.php';
require __DIR__ . '/creator-overview.php';
require __DIR__ . '/assistant.php';
require __DIR__ . '/layout.php';
require __DIR__ . '/social-layout.php';

if (!defined('FL_MASTER_READ')) ensure_schema();
