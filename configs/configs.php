
<?php
// Prevent duplicate definitions
if (defined('ROOT')) {
    return;
}

// Project root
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

define('HTTP', $scheme . '://' . $host . $basePath);

// Load error handling
require_once __DIR__ . '/errors.php';

// Load private configuration
$localFile = __DIR__ . '/config.local.php';

if (!is_file($localFile)) {
    error_log('Missing configs/config.local.php');
    showErrorPage();
}

$local = require $localFile;

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Database and application configuration
$GLOBALS['configs'] = [
    'database' => $local['database'],

    'csrf' => [
        'name' => 'csrf_token',
    ],

    'ml' => [
        'url' => 'http://127.0.0.1:5000',
        'connect_timeout' => 2,
        'timeout' => 10,
    ],

    'mail' => $local['mail'] ?? [],
];
