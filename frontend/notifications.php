<?php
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

// Fetch notifications
$notifications = [];
if ($userId) {
    $notifications = getUserNotifications($userId);
    if (!empty($notifications)) {
        markAllNotificationsAsRead($userId);
    }
}
?>


<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <!-- Success/Error Messages -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?= $_SESSION['success'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?= $_SESSION['error'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3>Your Notifications</h3>
                <?php if (!empty($notifications)): ?>
                    <form method="post" action="main.php?page=clear-notification" class="d-inline"
                          onsubmit="return confirm('Are you sure you want to clear all notifications?')">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars(Session::csrfToken()) ?>">
                        <button type="submit" class="btn btn-outline-danger btn-sm">
                            <i class="bi bi-trash"></i> Clear All
                        </button>
                    </form>
                <?php endif; ?>
            </div>
            
            <?php if (!empty($notifications)): ?>
                <div class="list-group">
                    <?php foreach ($notifications as $notification): ?>
                        <div class="list-group-item">
                            <div class="d-flex w-100 justify-content-between">
                                <h5 class="mb-1"><?= htmlspecialchars($notification->title) ?></h5>
                                <small class="text-muted"><?= date('M j, Y g:i a', strtotime($notification->created_at)) ?></small>
                            </div>
                            <p class="mb-1"><?= nl2br(htmlspecialchars($notification->message)) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <p class="mb-0">You don't have any notifications yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>