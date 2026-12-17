<?php
// configs/configs.php
if (defined('ROOT')) {
    return;
}

define('ROOT', dirname(__DIR__) . '/');
$root = ROOT;

$hostname = $_SERVER['SERVER_NAME'] ?? 'localhost';
define('HTTP', $hostname === 'localhost'
    ? 'http://localhost/job_portal_final/'
    : 'https://www.domainname.com/');

require_once __DIR__ . '/errors.php';

$localFile = __DIR__ . '/config.local.php';
if (!is_file($localFile)) {
    error_log('Missing configs/config.local.php (copy config.local.example.php)');
    showErrorPage();
}
$local = require $localFile;

$GLOBALS['configs'] = [
    'database' => $local['database'],
    'csrf'     => ['name' => 'csrf_token'],
    'ml'       => [
        'url'             => 'http://127.0.0.1:5000',
        'connect_timeout' => 2,
        'timeout'         => 10,
    ],
    'mail' => $local['mail'] ?? [],
];