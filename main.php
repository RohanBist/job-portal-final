<?php
// main.php (IN ROOT FOLDER - frontend entry point)
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Clear any existing output buffers
while (ob_get_level() > 0) {
    ob_end_clean();
}

// Start output buffering
ob_start();

echo "<!-- DEBUG: Starting main.php -->\n";

// Use the bootstrap file from configs folder
require_once('configs/bootstrap.php');

echo "<!-- DEBUG: bootstrap.php loaded -->\n";

// Start frontend session
if (session_status() === PHP_SESSION_NONE) {
    session_name('JOB_PORTAL_SESSION');
    @session_start();
    echo "<!-- DEBUG: Frontend session started, ID: " . session_id() . " -->\n";
}

// Debug the page routing
$page = isset($_GET['page']) ? $_GET['page'] : 'home';
$pageFile = $page . '.php';
echo "<!-- DEBUG: Page requested: $page -->\n";
echo "<!-- DEBUG: Page file: $pageFile -->\n";

// Always get a real filesystem path for file checks
$fsRoot = __DIR__ . '/';
echo "<!-- DEBUG: Filesystem root: $fsRoot -->\n";

// Check each possible file location
echo "<!-- DEBUG: Checking admin path: " . $fsRoot . 'admin/' . $pageFile . " -->\n";
echo "<!-- DEBUG: File exists: " . (is_file($fsRoot . 'admin/' . $pageFile) ? 'YES' : 'NO') . " -->\n";

echo "<!-- DEBUG: Checking frontend path: " . $fsRoot . 'frontend/' . $pageFile . " -->\n";
echo "<!-- DEBUG: File exists: " . (is_file($fsRoot . 'frontend/' . $pageFile) ? 'YES' : 'NO') . " -->\n";
$seekerShellPages = ['dashboard', 'profile', 'edit_profile', 'notifications','my_applications','resume_classification'];
$employerShellPages = ['employer-dashboard', 'post_job', 'edit-job', 'manage-jobs',
                       'applicants', 'view-applicants', 'schedule-interview', 'edit-company'];

if (is_file($fsRoot . 'admin/' . $pageFile)) {
    echo "<!-- DEBUG: Loading admin page -->\n";
    require_once($fsRoot . 'admin/layout/header.php');
    require_once($fsRoot . 'admin/layout/navigation.php');
    require_once($fsRoot . 'admin/' . $pageFile);
    require_once($fsRoot . 'admin/layout/footer.php');

} elseif (is_file($fsRoot . 'frontend/' . $pageFile)) {
    echo "<!-- DEBUG: Loading frontend page -->\n";
    
    // Check if logged in and employer
        if (isset($_SESSION['user']) && $_SESSION['user']['user_type'] === 'employer' && in_array($page, $employerShellPages, true)) {
        require_once($fsRoot . 'frontend/layout/employer-shell-header.php');
        require_once($fsRoot . 'frontend/' . $pageFile);
        require_once($fsRoot . 'frontend/layout/employer-shell-footer.php');
    
        
    }
    elseif (isset($_SESSION['user']) && $_SESSION['user']['user_type'] === 'seeker' && in_array($page, $seekerShellPages, true)) {
        require_once($fsRoot . 'frontend/layout/seeker-header.php');
        require_once($fsRoot . 'frontend/' . $pageFile);
        require_once($fsRoot . 'frontend/layout/seeker-footer.php');
    } else {
        echo "<!-- DEBUG: Loading default frontend page -->\n";
        // Default (job seeker / guest)
        require_once($fsRoot . 'frontend/layout/header.php');
        require_once($fsRoot . 'frontend/' . $pageFile);
        require_once($fsRoot . 'frontend/layout/footer.php');
    }

} else {
    echo "<!-- DEBUG: Page not found, loading 404 -->\n";
    http_response_code(404);
    require_once($fsRoot . '404.php');
}

// Flush the output buffer
ob_end_flush();
?>