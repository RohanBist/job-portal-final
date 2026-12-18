<?php
require_once __DIR__ . '/../configs/bootstrap.php';
require_once ROOT . 'library/Session.php';

Session::start('JOB_PORTAL_ADMIN_SESSION');

const ADMIN_IDLE_TIMEOUT = 1800;

if (($_SESSION['admin_logged_in'] ?? false) !== true ||
    empty($_SESSION['admin_id']) ||
    (($_SESSION['admin_role'] ?? '') !== 'admin')) {
    header('Location: index.php?page=admin_login');
    exit;
}

if (Session::isIdle(ADMIN_IDLE_TIMEOUT)) {
    Session::destroy();
    header('Location: index.php?page=admin_login&timeout=1');
    exit;
}

try {
    $guardDb = Database::instantiate();
    $guardUser = $guardDb->select(
        'users',
        'id, user_type',
        'id = ?',
        [(int) $_SESSION['admin_id']]
    );
    if (!$guardUser || ($guardUser[0]->user_type ?? '') !== 'admin') {
        Session::destroy();
        header('Location: index.php?page=admin_login');
        exit;
    }
} catch (Throwable $e) {
    error_log('Admin guard failed: ' . $e->getMessage());
    Session::destroy();
    header('Location: index.php?page=admin_login');
    exit;
}
