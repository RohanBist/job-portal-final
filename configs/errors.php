<?php
// Hide errors from visitors and write them to logs/php-error.log
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');

$logDir = ROOT . 'logs';
if (!is_dir($logDir)) {
    mkdir($logDir, 0750, true);
}
if (!is_file($logDir . '/.htaccess')) {
    file_put_contents($logDir . '/.htaccess', "Require all denied\n");
}
ini_set('log_errors', '1');
ini_set('error_log', $logDir . '/php-error.log');

function showErrorPage() {
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<div style="font-family:sans-serif;text-align:center;padding:3rem">'
       . '<h2>Something went wrong</h2><p>Please try again in a moment.</p></div>';
    exit;
}

set_exception_handler(function ($e) {
    error_log((string) $e);
    showErrorPage();
});

register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        showErrorPage();
    }
});