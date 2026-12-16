<?php
/**
 * Loaded by every page: config, secure session, DB, helpers.
 */
define('ROOT', dirname(__DIR__));
$CONFIG = require ROOT . '/config.php';

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('FDSESSID');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']),
]);
session_start();

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

require_once ROOT . '/includes/db.php';
require_once ROOT . '/includes/helpers.php';
require_once ROOT . '/includes/auth.php';
require_once ROOT . '/includes/cart.php';
require_once ROOT . '/includes/orders.php';
