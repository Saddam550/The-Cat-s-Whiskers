<?php
declare(strict_types=1);
date_default_timezone_set('America/Los_Angeles');
if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params(['httponly'=>true, 'secure'=>$secure, 'samesite'=>'Lax']);
    session_start();
}
define('APP_NAME', "The Cat's Whiskers");
define('BASE_PATH', dirname(__DIR__));
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/commerce.php';
