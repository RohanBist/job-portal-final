<?php
// configs/bootstrap.php - UPDATED VERSION

// Define root path first (only if not already defined)
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__) . '/');
}

// Make $root available for backward compatibility
if (!isset($root)) {
    $root = ROOT_PATH;
}

// Load configs (only once)
if (!defined('ROOT')) {
    require_once(ROOT_PATH . 'configs/configs.php');
}

// Load autoload (only once)
if (!class_exists('Config')) {
    require_once(ROOT_PATH . 'autoload.php');
}

// Don't start session here - let each entry point handle its own session
// Make sure $root is available in global scope
global $root;
?>