<?php
// main.php (IN ROOT FOLDER - frontend entry point)
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

while (ob_get_level() > 0) {
    ob_end_clean();
}
ob_start();

require_once('configs/bootstrap.php');

if (session_status() === PHP_SESSION_NONE) {
    session_name('JOB_PORTAL_SESSION');
    @session_start();
}

// Only plain page names are allowed (blocks paths such as ../)
$page = $_GET['page'] ?? 'home';
if (!is_string($page) || !preg_match('/^[A-Za-z0-9_-]+$/', $page)) {
    $page = '404-not-found';
}
$pageFile = $page . '.php';
$fsRoot = __DIR__ . '/';

$seekerShellPages = ['dashboard', 'profile', 'edit_profile', 'notifications', 'my_applications', 'resume_classification'];
$employerShellPages = ['employer-dashboard', 'post_job', 'edit-job', 'manage-jobs', 'applicants',
                       'view-applicants', 'schedule-interview', 'edit-company', 'company', 'job_details', 'edit-profileee'];

$userType = $_SESSION['user']['user_type'] ?? null;

if (is_file($fsRoot . 'admin/' . $pageFile)) {
    require_once($fsRoot . 'admin/layout/header.php');
    require_once($fsRoot . 'admin/layout/navigation.php');
    require_once($fsRoot . 'admin/' . $pageFile);
    require_once($fsRoot . 'admin/layout/footer.php');

} elseif (is_file($fsRoot . 'frontend/' . $pageFile)) {
    if ($userType === 'employer' && in_array($page, $employerShellPages, true)) {
        $layout = ['employer-shell-header', 'employer-shell-footer'];
    } elseif ($userType === 'seeker' && in_array($page, $seekerShellPages, true)) {
        $layout = ['seeker-header', 'seeker-footer'];
    } else {
        $layout = ['header', 'footer'];   // guests and public pages
    }
    require_once($fsRoot . 'frontend/layout/' . $layout[0] . '.php');
    require_once($fsRoot . 'frontend/' . $pageFile);
    require_once($fsRoot . 'frontend/layout/' . $layout[1] . '.php');

} else {
    http_response_code(404);
    require_once($fsRoot . '404.php');
}

ob_end_flush();