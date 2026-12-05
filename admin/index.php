<?php
// admin/index.php (admin entry point)
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Clear any existing output buffers
while (ob_get_level() > 0) {
    ob_end_clean();
}

// Start output buffering
ob_start();

// Use the bootstrap file from configs folder
require_once('../configs/bootstrap.php');

// For admin, we need a different session name
if (session_status() === PHP_SESSION_NONE) {
    session_name('JOB_PORTAL_ADMIN_SESSION');
    @session_start();
}

// Determine the page to load
$page = isset($_GET['page']) ? $_GET['page'] : 'admin_dashboard';

// Handle logout
if ($page === 'logout') {
    unset($_SESSION['admin_logged_in']);
    unset($_SESSION['admin_id']);
    unset($_SESSION['admin_name']);
    unset($_SESSION['admin_email']);
    header('Location: index.php');
    exit;
}

// Define valid pages and their corresponding files
$pages = [
    'admin_dashboard' => 'admin_dashboard.php',
    'manage_users' => 'manage_users.php',
    'add_user' => 'add_user.php',
    'edit_user' => 'edit_user.php',
    'view_user' => 'view_user.php',
    'manage_jobs' => 'manage_jobs.php',
    'admin_login' => 'admin_login.php'
];

// Load the appropriate page
if (isset($pages[$page]) && file_exists($pages[$page])) {
    if ($page === 'admin_login' || (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true)) {
        // Load layout for authenticated pages (except admin_login)
        if ($page !== 'admin_login') {
            require_once('layout/header.php');
            require_once('layout/navigation.php');
        }
        require_once($pages[$page]);
        // Load footer for authenticated pages (except admin_login)
        if ($page !== 'admin_login') {
            require_once('layout/footer.php');
        }
    } else {
        header('Location: index.php?page=admin_login');
        exit;
    }
} else {
    // Display a 404-like error
    require_once('layout/header.php');
    require_once('layout/navigation.php');
    ?>
    <div class="container-fluid p-4">
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle me-2"></i>Admin page not found: <?= htmlspecialchars($page) ?>
        </div>
    </div>
    <?php
    require_once('layout/footer.php');
}

// Flush the output buffer
ob_end_flush();
?>