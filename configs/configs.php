<?php
// configs.php - REMOVE session_start() from here!
// session_start(); // ← DELETE THIS LINE
// configs/configs.php - ADD THESE CHECKS AT THE TOP

// Prevent duplicate definitions
if (defined('ROOT')) {
    // Constants already defined, skip the rest
    return;
}

// Your existing config code here...
$hostname = $_SERVER['SERVER_NAME'];
if($hostname == 'localhost'){
     error_reporting(E_ALL);
     ini_set('display_errors', 1);

     $host = "http://localhost/job_portal_final/";
    $root = dirname(__DIR__) . '/';
     define('ROOT',$root);
     define('HTTP',$host);
}else{
    $host = "https://www.domainname.com/";
    $root = $hostname;
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    define('ROOT',$root);
    define('HTTP',$host); 
}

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
        'url'             => 'http://127.0.0.1:5000',
        'connect_timeout' => 2,
        'timeout'         => 10,
    ],
];
