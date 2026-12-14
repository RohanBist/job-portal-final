<?php
// main.php (IN ROOT FOLDER - frontend entry point)
while (ob_get_level() > 0) {
    ob_end_clean();
}
ob_start();

require_once __DIR__ . '/configs/bootstrap.php';
require_once ROOT . 'library/Session.php';

const IDLE_TIMEOUT = 1800; // 30 minutes

// Only plain page names are allowed (blocks paths such as ../)
$page = $_GET['page'] ?? 'home';
if (!is_string($page) || !preg_match('/^[A-Za-z0-9_-]+$/', $page)) {
    $page = '404-not-found';
}
$pageFile = $page . '.php';
$fsRoot = __DIR__ . '/';

// The admin entry point and login have their own URL
if (in_array(strtolower($page), ['index', 'admin_login'], true) && is_file($fsRoot . 'admin/' . $pageFile)) {
    header('Location: admin/index.php');
    exit;
}

$isAdminPage = is_file($fsRoot . 'admin/' . $pageFile);
Session::start($isAdminPage ? 'JOB_PORTAL_ADMIN_SESSION' : 'JOB_PORTAL_SESSION');

if ($isAdminPage) {
    // Admin pages need a logged-in, active admin
    if (($_SESSION['admin_logged_in'] ?? false) !== true) {
        header('Location: admin/index.php?page=admin_login');
        exit;
    }
    if (Session::isIdle(IDLE_TIMEOUT)) {
        Session::destroy();
        header('Location: admin/index.php?page=admin_login&timeout=1');
        exit;
    }
} elseif (isset($_SESSION['user']) && Session::isIdle(IDLE_TIMEOUT)) {
    $_SESSION = [];
    Session::regenerate();
    $_SESSION['error'] = 'Your session expired. Please log in again.';
    header('Location: main.php?page=login');
    exit;
}

$seekerShellPages = ['dashboard', 'profile', 'edit_profile', 'notifications', 'my_applications', 'resume_classification'];
$employerShellPages = ['employer-dashboard', 'post_job', 'edit-job', 'manage-jobs', 'applicants',
                       'view-applicants', 'schedule-interview', 'edit-company', 'company', 'job_details', 'edit-profileee'];

$userType = $_SESSION['user']['user_type'] ?? null;

if ($isAdminPage) {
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