<?php
// frontend/employer-pending.php - shown to employers who are not approved yet
if (($_SESSION['user']['user_type'] ?? '') !== 'employer') {
    header('Location: main.php?page=login');
    exit();
}
$db  = Database::instantiate();
$row = $db->select('users', 'employer_status, rejection_reason', 'id = ?', [(int) $_SESSION['user']['id']]);
$status = $row ? $row[0]->employer_status : 'Pending';
if ($status === 'Approved') {
    header('Location: main.php?page=employer-dashboard');
    exit();
}
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<div class="container py-5">
    <div class="row justify-content-center"><div class="col-md-7">
        <div class="card shadow-sm"><div class="card-body p-4 text-center">
        <?php if ($status === 'Rejected'): ?>
            <i class="bi bi-x-circle display-4 text-danger"></i>
            <h4 class="mt-3">Your employer account was not approved</h4>
            <?php if (!empty($row[0]->rejection_reason)): ?>
                <p class="text-muted">Reason: <?= $e($row[0]->rejection_reason) ?></p>
            <?php endif; ?>
            <p class="small text-muted">If you think this is a mistake, contact the site administrator.</p>
        <?php else: ?>
            <i class="bi bi-hourglass-split display-4 text-warning"></i>
            <h4 class="mt-3">Your account is awaiting approval</h4>
            <p class="text-muted">An administrator is reviewing your employer account. You will be able to post jobs once it is approved. Meanwhile you can complete your company profile.</p>
            <a href="main.php?page=edit-company" class="btn btn-primary">Company profile</a>
        <?php endif; ?>
        </div></div>
    </div></div>
</div>