<?php
// frontend/clear-notification.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Use ROOT constant (from configs.php/bootstrap.php)
require_once __DIR__ . '/../configs/configs.php';
require_once ROOT . 'autoload.php';
require_once ROOT . 'helpers/notification_helper.php';

// Only logged-in users allowed
if (!isset($_SESSION['user'])) {
    header("Location: main.php?page=login");
    exit();
}

$userId = $_SESSION['user']['id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Session::csrfValid($_POST['csrf'] ?? null)) {
    $_SESSION['error'] = 'The page expired. Please try again.';
    header("Location: main.php?page=notifications");
    exit();
}

if ($userId) {
    // Clear all notifications for this user
    $db = Database::instantiate();
    $deleted = $db->delete('notifications', 'user_id = ?', [$userId]);
    
    if ($deleted) {
        $_SESSION['success'] = "All notifications cleared successfully.";
    } else {
        $_SESSION['error'] = "No notifications to clear or failed to clear notifications.";
    }
} else {
    $_SESSION['error'] = "User authentication error.";
}

// Redirect back to notifications page
header("Location: main.php?page=notifications");
exit();