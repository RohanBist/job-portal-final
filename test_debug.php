<?php
// test_debug.php - Standalone test script
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "<h2>Debug Test</h2>";
echo "<p>Testing basic PHP functionality...</p>";

// Test 1: Basic PHP
echo "<p>PHP Version: " . PHP_VERSION . "</p>";

// Test 2: Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
    echo "<p>Session started: " . session_id() . "</p>";
    $_SESSION['test'] = 'Working';
} else {
    echo "<p>Session already active: " . session_id() . "</p>";
}

// Test 3: Database connection
try {
    require('configs/configs.php');
    require_once('autoload.php');
    
    $db = Database::instantiate();
    echo "<p>Database connection: <span style='color:green'>SUCCESS</span></p>";
    
    // Test query
    $result = $db->select('users', 'COUNT(*) as count', '1=1');
    echo "<p>Users table accessible: " . $result[0]->count . " users</p>";
    
} catch (Exception $e) {
    echo "<p>Database connection: <span style='color:red'>FAILED - " . $e->getMessage() . "</span></p>";
}

// Test 4: Check if User class works
if (class_exists('User')) {
    echo "<p>User class: <span style='color:green'>LOADED</span></p>";
    
    // Test login method exists
    $user = new User();
    if (method_exists($user, 'login')) {
        echo "<p>User::login() method: <span style='color:green'>EXISTS</span></p>";
    } else {
        echo "<p>User::login() method: <span style='color:red'>MISSING</span></p>";
    }
} else {
    echo "<p>User class: <span style='color:red'>NOT LOADED</span></p>";
}

echo "<h3>POST Data:</h3>";
print_r($_POST);

echo "<h3>SESSION Data:</h3>";
print_r($_SESSION);

echo "<p>Test completed.</p>";