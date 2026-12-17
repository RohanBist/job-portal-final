<?php
// frontend/forgot-password.php
require_once $root . 'helpers/password_reset.php';

$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$sent = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    if (!Session::csrfValid($_POST['csrf'] ?? null)) {
        $error = 'The form expired. Please try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        password_reset_request(Database::instantiate(), $email);
        $sent = true;
    }
}
?>
<div class="container mt-5">
    <div class="row justify-content-center"><div class="col-md-5">
        <div class="card shadow-sm"><div class="card-body p-4">
        <?php if ($sent): ?>
            <div class="text-center">
                <i class="bi bi-envelope-check display-4 text-primary"></i>
                <h4 class="mt-3">Check your email</h4>
                <p class="text-muted">If that address has an account, we sent a link to reset the password. It expires in <?= RESET_LINK_MINUTES ?> minutes.</p>
                <a href="main.php?page=login" class="btn btn-outline-primary">Back to login</a>
            </div>
        <?php else: ?>
            <h4 class="mb-2">Forgot your password?</h4>
            <p class="text-muted small">Enter your email and we will send you a link to choose a new one.</p>
            <?php if ($error): ?><div class="alert alert-danger"><?= $e($error) ?></div><?php endif; ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= Session::csrfToken() ?>">
                <input type="email" name="email" class="form-control mb-3" placeholder="Email" required value="<?= $e($_POST['email'] ?? '') ?>">
                <button type="submit" class="btn btn-primary w-100">Send reset link</button>
            </form>
            <p class="text-center mt-3 mb-0"><a href="main.php?page=login">Back to login</a></p>
        <?php endif; ?>
        </div></div>
    </div></div>
</div>