<?php
// Prevent duplicate definitions
if (defined('ROOT')) {
    return;
}

// Project root: works on both XAMPP and Railway
$root = dirname(__DIR__) . DIRECTORY_SEPARATOR;

define('ROOT', $root);

// Detect application URL
$isLocal = in_array(
    $_SERVER['SERVER_NAME'] ?? '',
    ['localhost', '127.0.0.1'],
    true
);

$scheme = (
    !empty($_SERVER['HTTPS']) &&
    $_SERVER['HTTPS'] !== 'off'
) ? 'https' : 'http';

$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

$basePath = $isLocal ? '/job_portal_final/' : '/';

$hostUrl = $scheme . '://' . $host . $basePath;

define('HTTP', $hostUrl);

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Database and application configuration
$GLOBALS['configs'] = [
    'database' => [
        'host' => 'localhost',
        'username' => 'root',
        'password' => '',
        'name' => 'job_portal_final',
    ],

    'csrf' => [
        'name' => 'csrf_token',
    ],

    'ml' => [
        'url' => 'http://127.0.0.1:5000',
        'connect_timeout' => 2,
        'timeout' => 10,
    ],
];