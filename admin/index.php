<?php
// admin/index.php (admin entry point)
ob_start();

require_once __DIR__ . '/../configs/bootstrap.php';
require_once ROOT . 'library/Session.php';
Session::start('JOB_PORTAL_ADMIN_SESSION');

const ADMIN_TIMEOUT = 1800; // 30 minutes

$page = is_string($_GET['page'] ?? null) ? $_GET['page'] : 'admin_dashboard';

if ($page === 'logout') {
    Session::destroy();
    header('Location: index.php?page=admin_login');
    exit;
}

if ($page === 'admin_login') {
    require __DIR__ . '/admin_login.php';
    exit;
}

// Everything below needs a logged-in admin, including the "not found" page
if (($_SESSION['admin_logged_in'] ?? false) !== true) {
    header('Location: index.php?page=admin_login');
    exit;
}
if (Session::isIdle(ADMIN_TIMEOUT)) {
    Session::destroy();
    header('Location: index.php?page=admin_login&timeout=1');
    exit;
}

$pages = [
    'admin_dashboard' => 'admin_dashboard.php',
    'manage_users'    => 'manage_users.php',
    'add_user'        => 'add_user.php',
    'edit_user'       => 'edit_user.php',
    'view_user'       => 'view_user.php',
    'manage_jobs'     => 'manage_jobs.php',
];

require_once 'layout/header.php';
require_once 'layout/navigation.php';

if (isset($pages[$page]) && file_exists($pages[$page])) {
    require_once $pages[$page];
} else {
    echo '<div class="container-fluid p-4"><div class="alert alert-danger">Admin page not found.</div></div>';
}

require_once 'layout/footer.php';
ob_end_flush();