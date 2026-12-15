<?php
require_once __DIR__ . '/../configs/bootstrap.php';
require_once ROOT . 'library/Session.php';
Session::start('JOB_PORTAL_ADMIN_SESSION');
Session::destroy();
header('Location: index.php?page=admin_login');
exit;