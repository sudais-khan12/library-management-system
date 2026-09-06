<?php
// Core site configuration

define('SITE_NAME', 'City Central Library');
define('BASE_URL', '/Library-Management-System');
define('UPLOAD_PATH', __DIR__ . '/../uploads/covers/');
define('UPLOAD_URL', BASE_URL . '/uploads/covers/');

define('DEFAULT_COVER', BASE_URL . '/assets/images/default-cover.svg');

date_default_timezone_set('Australia/Sydney');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

error_reporting(E_ALL);
ini_set('display_errors', 1);
